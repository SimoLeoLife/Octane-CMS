import { createHash } from 'node:crypto';
import { mkdir, readdir, readFile, rename, stat, unlink, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { env } from '../env';
import { FigureData, FigureMap } from './figureData';
import { FigureLibrary } from './library';
import type { AvatarQuery } from './params';
import { encodeApng, encodePng, type RgbaImage } from './png';
import { compose, librariesFor, placeSprites, type FigureParts } from './render';
import { double, halve, place } from './scale';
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
const IMAGER_VERSION = 2;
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
	version: string;
}

let gamedata: Gamedata | null = null;
let gamedataLoading: Promise<Gamedata> | null = null;
let gamedataCheckedAt = 0;

const loadGamedata = async (): Promise<Gamedata> => {
	const [figureDataBytes, figureMapBytes, actionsBytes] = await Promise.all([
		readSource(env.avatarFigureData, MAX_DATA_BYTES),
		readSource(env.avatarFigureMap, MAX_DATA_BYTES),
		env.avatarActions ? readSource(env.avatarActions, MAX_DATA_BYTES) : Promise.resolve(null)
	]);

	const hash = createHash('sha256').update(String(IMAGER_VERSION)).update(figureDataBytes).update(figureMapBytes);
	if (actionsBytes) hash.update(actionsBytes);
	const version = hash.digest('hex').slice(0, 16);
	if (gamedata?.version === version) return gamedata;

	const next: Gamedata = {
		structure: new AvatarStructure(actionsBytes ? JSON.parse(actionsBytes.toString('utf8')) : undefined),
		figureData: new FigureData(JSON.parse(figureDataBytes.toString('utf8'))),
		figureMap: new FigureMap(JSON.parse(figureMapBytes.toString('utf8'))),
		version
	};

	// New figure data can mean new clothes: libraries are read again.
	libraries.clear();
	librariesBytes = 0;
	missingLibraries.clear();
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

const librarySource = (name: string): string => {
	const clothes = env.avatarClothes;
	if (isUrl(clothes)) return clothes.includes('%libname%') ? clothes.replaceAll('%libname%', encodeURIComponent(name)) : `${clothes.replace(/\/+$/, '')}/${encodeURIComponent(name)}.hab`;
	return join(resolve(clothes), `${name}.hab`);
};

const getLibrary = async (name: string): Promise<FigureLibrary | null> => {
	const loaded = libraries.get(name);
	if (loaded) {
		libraries.delete(name);
		libraries.set(name, loaded);
		return loaded;
	}
	if ((missingLibraries.get(name) ?? 0) > Date.now()) return null;

	let loading = librariesLoading.get(name);
	if (!loading) {
		loading = readSource(librarySource(name), MAX_LIBRARY_BYTES)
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

/** The canvas Habbo uses for each picture, and where the avatar's feet go on it. */
const CANVAS = {
	full: { width: 64, height: 110, x: 33, y: 100 },
	lay: { width: 110, height: 64, x: 25, y: 52 },
	head: { width: 54, height: 62, x: 28, y: 93 }
};
/** Habbo's small pictures and where the halved normal picture sits on them. */
const SMALL = {
	full: { width: 33, height: 56, x: -1, y: 1 },
	lay: { width: 56, height: 33, x: -3, y: 1 },
	head: { width: 27, height: 30, x: -1, y: -1 }
};

/** How long each frame of an animation shows: the client's avatar animation speed. */
const FRAME_MS = 100;
/** The most frames looked at for an animation (a frame counter past this repeats in every action). */
const ANIMATION_FRAMES = 24;

const sameImage = (a: RgbaImage, b: RgbaImage) => a.width === b.width && a.height === b.height && Buffer.compare(Buffer.from(a.data.buffer, a.data.byteOffset, a.data.byteLength), Buffer.from(b.data.buffer, b.data.byteOffset, b.data.byteLength)) === 0;

/** The shortest repeating run of frames: [a, b, a, b, ...] gives [a, b]; a still picture gives one frame. */
const loopOf = (frames: RgbaImage[]): RgbaImage[] => {
	for (let period = 1; period < frames.length; period++) {
		if (frames.every((frame, index) => sameImage(frame, frames[index % period]))) return frames.slice(0, period);
	}
	return frames;
};

const draw = async (query: AvatarQuery, figure: FigureParts, data: Gamedata): Promise<Buffer> => {
	const refs = librariesFor(figure, query.actions, data);
	const loaded = (await Promise.all(refs.map((ref) => getLibrary(ref.name)))).filter((library): library is FigureLibrary => !!library);

	const frameAt = (frame: number): { image: RgbaImage; kind: keyof typeof CANVAS } => {
		const { sprites, geometryType } = placeSprites(
			{ figure, direction: query.direction, headDirection: query.headDirection, actions: query.actions, headOnly: query.headOnly, frame },
			{ ...data, libraries: loaded }
		);
		const kind = query.headOnly ? 'head' : geometryType === 'horizontal' ? 'lay' : 'full';
		const canvas = CANVAS[kind];
		return { image: compose(sprites, canvas.width, canvas.height, canvas.x, canvas.y), kind };
	};

	const sized = (image: RgbaImage, kind: keyof typeof CANVAS): RgbaImage => {
		if (query.size === 'l') return double(image);
		if (query.size === 's') {
			const small = SMALL[kind];
			return place(halve(image), small.width, small.height, small.x, small.y);
		}
		return image;
	};

	// A frame asked for, or nothing that moves: one picture.
	if (query.frame !== null || query.actions.length === 0) {
		const { image, kind } = frameAt(query.frame ?? 0);
		return encodePng(sized(image, kind));
	}

	// No frame asked for: every frame of the animation, looped, as Habbo's imager does (a wave waves).
	const first = frameAt(0);
	const frames = [first.image];
	for (let frame = 1; frame < ANIMATION_FRAMES; frame++) frames.push(frameAt(frame).image);
	const loop = loopOf(frames);
	return encodeApng(loop.map((image) => sized(image, first.kind)), FRAME_MS);
};

/** Drawn pictures in memory, least recently used first. */
const memory = new Map<string, Buffer>();
let memoryBytes = 0;
const drawing = new Map<string, Promise<Buffer>>();
let writesSincePrune = 0;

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
	const files: { path: string; time: number }[] = [];
	for (const folder of await readdir(root).catch(() => [] as string[])) {
		if (!/^[0-9a-f]{2}$/.test(folder)) continue;
		for (const name of await readdir(join(root, folder)).catch(() => [] as string[])) {
			const path = join(root, folder, name);
			const info = await stat(path).catch(() => null);
			if (info) files.push({ path, time: info.mtimeMs });
		}
	}
	const extra = files.length - env.avatarCacheFiles;
	if (extra <= 0) return;
	files.sort((a, b) => a.time - b.time);
	for (const file of files.slice(0, extra + Math.floor(env.avatarCacheFiles / 10))) await unlink(file.path).catch(() => undefined);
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
					if (++writesSincePrune >= 500) {
						writesSincePrune = 0;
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
