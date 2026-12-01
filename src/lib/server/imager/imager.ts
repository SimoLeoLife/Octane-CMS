import { createHash } from 'node:crypto';
import { mkdir, readdir, readFile, rename, stat, unlink, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { env } from '../env';
import { FigureData, FigureMap } from './figureData';
import { FigureLibrary } from './library';
import type { AvatarQuery } from './params';
import { drawAvatar } from './draw';
import { EffectAnimation, EffectMap } from './effects';
import { encodeApng, encodePng } from './png';
import { librariesFor, type FigureParts } from './render';
import { AvatarStructure } from './structure';

/**
 * The avatar imager: Habbo's /habbo-imaging/avatarimage drawn by this site from the hotel's own figure data and
 * clothes (.hab), with the renderer's rules (see render.ts). A drawn avatar is kept in memory and on disk
 * (STORAGE_DIR/avatars), so a look is drawn once and then only read; the key holds the figure data's own version, so a
 * changed FigureData / FigureMap / library revision draws it again.
 *
 * Nothing in a request becomes a path or a URL: the files come from the configured places, library names from
 * FigureMap (plain names only). Downloads have a time and size limit and follow no redirects.
 */

/** Bumped when the drawing itself changes, so cached images are drawn again. */
const IMAGER_VERSION = 5;
const MAX_DATA_BYTES = 64 * 1024 * 1024;
const MAX_LIBRARY_BYTES = 48 * 1024 * 1024;
const FETCH_TIMEOUT_MS = 15_000;
const DATA_REFRESH_MS = 10 * 60_000;
const MISSING_LIBRARY_MS = 5 * 60_000;
const MEMORY_CACHE_BYTES = 48 * 1024 * 1024;
const RENDER_CONCURRENCY = 2;
const RENDER_QUEUE = 64;

export class ImagerUnavailable extends Error {}
export class ImagerBusy extends Error {}

export const imagerConfigured = (): boolean => !!(env.avatarFigureData && env.avatarFigureMap && env.avatarClothes);

const isUrl = (source: string) => /^https?:\/\//i.test(source);

/** A file on this machine or an http(s) download, at most `limit` bytes. */
const readSource = async (source: string, limit: number): Promise<Buffer> => {
	if (!isUrl(source)) {
		const path = resolve(source);
		if ((await stat(path)).size > limit) throw new Error(`${path} is too large`);
		return readFile(path);
	}

	const response = await fetch(source, { redirect: 'error', signal: AbortSignal.timeout(FETCH_TIMEOUT_MS) });
	if (!response.ok || !response.body) throw new Error(`${response.status} for ${source}`);
	if (Number(response.headers.get('content-length') ?? 0) > limit) throw new Error(`${source} is too large`);

	const chunks: Uint8Array[] = [];
	let total = 0;
	for await (const chunk of response.body as unknown as AsyncIterable<Uint8Array>) {
		total += chunk.length;
		if (total > limit) throw new Error(`${source} is too large`);
		chunks.push(chunk);
	}
	return Buffer.concat(chunks);
};

interface Gamedata {
	structure: AvatarStructure;
	figureData: FigureData;
	figureMap: FigureMap;
	/** The effect map, when AVATAR_EFFECTMAP is set and readable; without it effects are left out. */
	effectMap: EffectMap | null;
	version: string;
}

let gamedata: Gamedata | null = null;
let gamedataLoading: Promise<Gamedata> | null = null;
let gamedataCheckedAt = 0;

const loadGamedata = async (): Promise<Gamedata> => {
	const [figureDataBytes, figureMapBytes, actionsBytes, effectMapBytes] = await Promise.all([
		readSource(env.avatarFigureData, MAX_DATA_BYTES),
		readSource(env.avatarFigureMap, MAX_DATA_BYTES),
		env.avatarActions ? readSource(env.avatarActions, MAX_DATA_BYTES) : Promise.resolve(null),
		// A missing or broken effect map only leaves effects out.
		env.avatarEffectMap
			? readSource(env.avatarEffectMap, MAX_DATA_BYTES).catch((error) => {
					console.warn('[octane-cms] avatar imager: the effect map could not be read:', (error as Error).message);
					return null;
				})
			: Promise.resolve(null)
	]);

	const hash = createHash('sha256').update(String(IMAGER_VERSION)).update(figureDataBytes).update(figureMapBytes);
	if (actionsBytes) hash.update(actionsBytes);
	if (effectMapBytes) hash.update(effectMapBytes);
	const version = hash.digest('hex').slice(0, 16);
	if (gamedata?.version === version) return gamedata;

	const next: Gamedata = {
		structure: new AvatarStructure(actionsBytes ? JSON.parse(actionsBytes.toString('utf8')) : undefined),
		figureData: new FigureData(JSON.parse(figureDataBytes.toString('utf8'))),
		figureMap: new FigureMap(JSON.parse(figureMapBytes.toString('utf8'))),
		effectMap: null,
		version
	};
	if (effectMapBytes) {
		try {
			next.effectMap = new EffectMap(JSON.parse(effectMapBytes.toString('utf8')));
		} catch (error) {
			console.warn('[octane-cms] avatar imager: the effect map is not readable:', (error as Error).message);
		}
	}

	// New figure data can mean new clothes: libraries are read again.
	libraries.clear();
	librariesBytes = 0;
	missingLibraries.clear();
	animationsOf = new WeakMap();
	return next;
};

/** The figure data, read once and looked at again every ten minutes; a failed refresh keeps the last good one. */
const getGamedata = async (): Promise<Gamedata> => {
	if (gamedata && Date.now() - gamedataCheckedAt < DATA_REFRESH_MS) return gamedata;
	if (!gamedataLoading) {
		gamedataLoading = loadGamedata()
			.then((loaded) => {
				gamedata = loaded;
				return loaded;
			})
			.catch((error) => {
				console.error('[octane-cms] avatar imager: figure data could not be read:', (error as Error).message);
				if (gamedata) return gamedata;
				throw new ImagerUnavailable('figure data unavailable');
			})
			.finally(() => {
				gamedataCheckedAt = Date.now();
				gamedataLoading = null;
			});
	}
	return gamedataLoading;
};

/** Loaded libraries, least recently used first, within AVATAR_LIBRARY_CACHE_MB. */
const libraries = new Map<string, FigureLibrary>();
let librariesBytes = 0;
const librariesLoading = new Map<string, Promise<FigureLibrary | null>>();
const missingLibraries = new Map<string, number>();

type LibraryKind = 'clothes' | 'effect';

const librarySource = (name: string, kind: LibraryKind): string => {
	const clothes = kind === 'effect' ? env.avatarEffects : env.avatarClothes;
	if (isUrl(clothes)) return clothes.includes('%libname%') ? clothes.replaceAll('%libname%', encodeURIComponent(name)) : `${clothes.replace(/\/+$/, '')}/${encodeURIComponent(name)}.hab`;
	return join(resolve(clothes), `${name}.hab`);
};

const getLibrary = async (libraryName: string, kind: LibraryKind = 'clothes'): Promise<FigureLibrary | null> => {
	// Clothes and effects can come from different places: kept apart.
	const name = kind === 'effect' ? `fx:${libraryName}` : libraryName;
	const loaded = libraries.get(name);
	if (loaded) {
		libraries.delete(name);
		libraries.set(name, loaded);
		return loaded;
	}
	if ((missingLibraries.get(name) ?? 0) > Date.now()) return null;

	let loading = librariesLoading.get(name);
	if (!loading) {
		loading = readSource(librarySource(libraryName, kind), MAX_LIBRARY_BYTES)
			.then((bytes) => {
				const library = new FigureLibrary(bytes);
				libraries.set(name, library);
				librariesBytes += library.size;
				const budget = env.avatarLibraryCacheMb * 1024 * 1024;
				for (const [key, old] of libraries) {
					if (librariesBytes <= budget || key === name) break;
					libraries.delete(key);
					librariesBytes -= old.size;
				}
				return library;
			})
			.catch((error) => {
				// A part whose library is missing is left out of the picture, as the client does.
				if ((error as NodeJS.ErrnoException).code !== 'ENOENT') console.warn(`[octane-cms] avatar imager: library ${name}:`, (error as Error).message);
				missingLibraries.set(name, Date.now() + MISSING_LIBRARY_MS);
				return null;
			})
			.finally(() => librariesLoading.delete(name));
		librariesLoading.set(name, loading);
	}
	return loading;
};

/** At most RENDER_CONCURRENCY drawings at once; a long queue turns new ones away instead of piling up. */
let running = 0;
const waiting: (() => void)[] = [];

const withSlot = async <T>(work: () => Promise<T>): Promise<T> => {
	if (running >= RENDER_CONCURRENCY) {
		if (waiting.length >= RENDER_QUEUE) throw new ImagerBusy('too many avatars are being drawn');
		await new Promise<void>((resolve) => waiting.push(resolve));
	}
	running++;
	try {
		return await work();
	} finally {
		running--;
		waiting.shift()?.();
	}
};

/** How long each frame of an animation shows: the client's avatar animation speed. */
const FRAME_MS = 100;

/** An effect library's animations, read once per library (and figure data). */
let animationsOf = new WeakMap<FigureLibrary, EffectAnimation[]>();

const animationsIn = (library: FigureLibrary, structure: AvatarStructure): EffectAnimation[] => {
	let list = animationsOf.get(library);
	if (!list) {
		list = [];
		for (const [key, raw] of Object.entries(library.animations ?? {})) {
			const animation = new EffectAnimation(raw, (id) => structure.actionById(id), (state) => structure.actionByState(state));
			// The animation's own name (fx.4, dance.1); the manifest's key when it has none.
			list.push(animation.name ? animation : new EffectAnimation({ ...(raw as object), name: key }, (id) => structure.actionById(id), (state) => structure.actionByState(state)));
		}
		animationsOf.set(library, list);
	}
	return list;
};

const draw = async (query: AvatarQuery, figure: FigureParts, data: Gamedata): Promise<Buffer> => {
	const refs = librariesFor(figure, query.actions, data);
	const loaded = (await Promise.all(refs.map((ref) => getLibrary(ref.name)))).filter((library): library is FigureLibrary => !!library);

	// Effects and dances: their libraries from the effect map; their animations by name, their art searched with the clothes.
	const animations = new Map<string, EffectAnimation>();
	if (data.effectMap) {
		for (const action of query.actions) {
			if (action.state !== 'fx' && action.state !== 'dance') continue;
			const key = `${action.state}.${action.parameter || '1'}`;
			const effectLibraries = (await Promise.all(data.effectMap.librariesOf(key).map((name) => getLibrary(name, 'effect')))).filter((library): library is FigureLibrary => !!library);
			for (const library of effectLibraries) {
				loaded.push(library);
				for (const animation of animationsIn(library, data.structure)) if (!animations.has(animation.name)) animations.set(animation.name, animation);
			}
		}
	}

	const frames = drawAvatar(
		{ figure, direction: query.direction, headDirection: query.headDirection, actions: query.actions, headOnly: query.headOnly, frame: query.frame, size: query.size },
		{ ...data, libraries: loaded, animations }
	);
	return frames.length > 1 ? encodeApng(frames, FRAME_MS) : encodePng(frames[0]);
};

/** Drawn pictures in memory, least recently used first. */
const memory = new Map<string, Buffer>();
let memoryBytes = 0;
const drawing = new Map<string, Promise<Buffer>>();
let writesSincePrune = 0;
let bytesSincePrune = 0;

const remember = (key: string, png: Buffer) => {
	memory.delete(key);
	memory.set(key, png);
	memoryBytes += png.length;
	for (const [old, bytes] of memory) {
		if (memoryBytes <= MEMORY_CACHE_BYTES) break;
		memory.delete(old);
		memoryBytes -= bytes.length;
	}
};

const cacheDir = () => join(resolve(env.storageDir), 'avatars');

/** Keeps the disk cache under AVATAR_CACHE_FILES pictures, removing the least recently written first. */
const pruneDisk = async () => {
	const root = cacheDir();
	const files: { path: string; time: number; size: number }[] = [];
	for (const folder of await readdir(root).catch(() => [] as string[])) {
		if (!/^[0-9a-f]{2}$/.test(folder)) continue;
		for (const name of await readdir(join(root, folder)).catch(() => [] as string[])) {
			const path = join(root, folder, name);
			const info = await stat(path).catch(() => null);
			if (info) files.push({ path, time: info.mtimeMs, size: info.size });
		}
	}
	// At most AVATAR_CACHE_FILES pictures and AVATAR_CACHE_MB: the oldest go first, down to 90% of both.
	const maxBytes = env.avatarCacheMegabytes * 1024 * 1024;
	let bytes = files.reduce((sum, file) => sum + file.size, 0);
	let count = files.length;
	if (count <= env.avatarCacheFiles && bytes <= maxBytes) return;
	files.sort((a, b) => a.time - b.time);
	for (const file of files) {
		if (count <= env.avatarCacheFiles * 0.9 && bytes <= maxBytes * 0.9) break;
		await unlink(file.path).catch(() => undefined);
		count--;
		bytes -= file.size;
	}
};

export interface AvatarImage {
	png: Buffer;
	etag: string;
	/** True when the picture was drawn for this request (not read from a cache). */
	drawn: boolean;
}

/**
 * The picture for this (already checked) request. `mayDraw` is asked before anything is drawn, so a visitor's limit
 * only counts new pictures; cached ones are always served.
 */
export const avatarImage = async (query: AvatarQuery, figure: FigureParts, key: string, mayDraw: () => boolean): Promise<AvatarImage | null> => {
	const data = await getGamedata();
	const hash = createHash('sha256').update(`${data.version}|${key}`).digest('hex');
	const etag = `"${hash.slice(0, 32)}"`;

	const cached = memory.get(hash);
	if (cached) {
		memory.delete(hash);
		memory.set(hash, cached);
		return { png: cached, etag, drawn: false };
	}

	const path = join(cacheDir(), hash.slice(0, 2), `${hash}.png`);
	const stored = await readFile(path).catch(() => null);
	if (stored) {
		remember(hash, stored);
		return { png: stored, etag, drawn: false };
	}

	let pending = drawing.get(hash);
	if (!pending) {
		if (!mayDraw()) return null;
		pending = withSlot(() => draw(query, figure, data))
			.then(async (png) => {
				remember(hash, png);
				try {
					await mkdir(join(cacheDir(), hash.slice(0, 2)), { recursive: true });
					const temporary = `${path}.${process.pid}.tmp`;
					await writeFile(temporary, png);
					await rename(temporary, path);
					bytesSincePrune += png.length;
					if (++writesSincePrune >= 500 || bytesSincePrune >= 64 * 1024 * 1024) {
						writesSincePrune = 0;
						bytesSincePrune = 0;
						void pruneDisk();
					}
				} catch (error) {
					console.warn('[octane-cms] avatar imager: could not cache a picture on disk:', (error as Error).message);
				}
				return png;
			})
			.finally(() => drawing.delete(hash));
		drawing.set(hash, pending);
	}

	return { png: await pending, etag, drawn: true };
};
