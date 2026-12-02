import { createHash } from 'node:crypto';
import { mkdir, readdir, readFile, rename, stat, unlink, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { env } from '../env';
import type { AvatarQuery } from './params';
import type { FigureParts } from './render';
import { drawPng, getGamedata, type Gamedata } from './renderer';
import { imagerPool } from './imagerPool';

/**
 * The avatar imager: Habbo's /habbo-imaging/avatarimage drawn by this site from the hotel's own figure data and
 * clothes (.hab), with the renderer's rules (see render.ts). A drawn avatar is kept in memory and on disk
 * (STORAGE_DIR/avatars), so a look is drawn once and then only read; the key holds the figure data's own version, so a
 * changed FigureData / FigureMap / library revision draws it again.
 *
 * Nothing in a request becomes a path or a URL: the files come from the configured places, library names from
 * FigureMap (plain names only). Downloads have a time and size limit and follow no redirects.
 */

const MEMORY_CACHE_BYTES = 48 * 1024 * 1024;
const RENDER_QUEUE = 64;

export { ImagerUnavailable } from './renderer';
export class ImagerBusy extends Error {}

/** Without worker threads (vite dev, tests, AVATAR_WORKERS=0): at most two drawings at once on the main thread. */
const RENDER_CONCURRENCY = 2;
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

/** A new picture: drawn in a worker thread, or here when there are none. */
const render = (query: AvatarQuery, figure: FigureParts, data: Gamedata): Promise<Buffer> => {
	const pool = imagerPool(RENDER_QUEUE, () => new ImagerBusy('too many avatars are being drawn'));
	return pool ? pool.draw(query, figure) : withSlot(() => drawPng(query, figure, data));
};

export const imagerConfigured = (): boolean => !!(env.avatarFigureData && env.avatarFigureMap && env.avatarClothes);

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
		pending = render(query, figure, data)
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
