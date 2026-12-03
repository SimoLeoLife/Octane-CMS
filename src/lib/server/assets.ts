import { createHash } from 'node:crypto';
import { createReadStream, createWriteStream } from 'node:fs';
import { mkdir, rename, rm, stat } from 'node:fs/promises';
import { extname, join, resolve, sep } from 'node:path';
import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';
import { constants as zlib, createBrotliCompress, createGzip } from 'node:zlib';

const TYPES: Record<string, string> = {
	'.png': 'image/png',
	'.gif': 'image/gif',
	'.jpg': 'image/jpeg',
	'.jpeg': 'image/jpeg',
	'.webp': 'image/webp',
	'.svg': 'image/svg+xml',
	'.ico': 'image/x-icon',
	'.css': 'text/css; charset=utf-8',
	'.js': 'text/javascript; charset=utf-8',
	'.json': 'application/json',
	// The Octane client: JSONC configuration and texts, .hab clothes / furni bundles, .dat obfuscated app files.
	'.jsonc': 'application/jsonc',
	'.hab': 'application/octet-stream',
	'.dat': 'application/octet-stream',
	'.woff': 'font/woff',
	'.woff2': 'font/woff2',
	'.ttf': 'font/ttf',
	'.mp3': 'audio/mpeg',
	'.ogg': 'audio/ogg',
	'.html': 'text/html; charset=utf-8',
	'.txt': 'text/plain; charset=utf-8',
	'.xml': 'application/xml',
	'.wasm': 'application/wasm',
	'.swf': 'application/x-shockwave-flash',
	'.map': 'application/json',
	'.nitro': 'application/octet-stream',
	'.webmanifest': 'application/manifest+json'
};

/**
 * The file under `root` that a /assets/... path names, or null when the path leaves the folder, is hidden, or has a
 * type this server does not hand out.
 */
export const assetPath = (root: string, pathname: string, prefix = '/assets/'): string | null => {
	let relative: string;

	if (!pathname.startsWith(prefix)) {
		return null;
	}

	try {
		relative = decodeURIComponent(pathname.slice(prefix.length));
	} catch {
		return null;
	}

	if (relative.includes('\0') || relative.split(/[\\/]/).some((part) => part.startsWith('.'))) {
		return null;
	}

	const base = resolve(root);
	const file = resolve(base, relative);

	if (!file.startsWith(base + sep) || !(extname(file).toLowerCase() in TYPES)) {
		return null;
	}

	return file;
};

/** Whether the browser's copy is still the file: If-None-Match decides when sent, else If-Modified-Since. */
export const notModified = (request: Request, etag: string, mtimeMs: number): boolean => {
	if (request.method !== 'GET' && request.method !== 'HEAD') return false;
	const match = request.headers.get('if-none-match');
	if (match !== null) return match.split(',').some((tag) => tag.trim() === etag || tag.trim() === '*' || tag.trim().replace(/^W\//, '') === etag.replace(/^W\//, ''));
	const since = Date.parse(request.headers.get('if-modified-since') ?? '');
	return Number.isFinite(since) && Math.floor(mtimeMs / 1000) * 1000 <= since;
};

/** Text files shrink a lot (the game client's code and gamedata to a fifth or less); pictures, sounds and fonts do not. */
const COMPRESSIBLE = new Set(['.css', '.js', '.json', '.jsonc', '.svg', '.html', '.txt', '.xml', '.map', '.webmanifest', '.wasm', '.ttf']);
const COMPRESS_MIN = 1024;
const COMPRESS_MAX = 128 * 1024 * 1024;

export type Encoding = 'br' | 'gzip';

/** The best encoding the browser takes (Accept-Encoding; "br;q=0" means not that one), or null. */
export const encodingFor = (accept: string | null): Encoding | null => {
	const offered = new Map(
		(accept ?? '')
			.toLowerCase()
			.split(',')
			.map((part) => part.trim().split(';'))
			.map(([name, ...params]): [string, boolean] => [name.trim(), !params.some((param) => /^\s*q=0(\.0*)?\s*$/.test(param))])
	);
	return offered.get('br') ? 'br' : offered.get('gzip') ? 'gzip' : null;
};

/** Compressed copies are kept here (made once per file and change): OCTANE_CACHE_DIR, else .octane-cache in the site's folder. */
const cacheDir = () => resolve(process.env.OCTANE_CACHE_DIR || '.octane-cache', 'compressed');
const making = new Map<string, Promise<string | null>>();
let cacheBroken = false;

/**
 * The compressed copy of a file (its path), made the first time it is asked for and reused until the file changes.
 * Many requests for the same file wait for one compression, so a flood costs the work once. Null when it cannot be
 * made (a folder that cannot be written): the file is then sent as it is.
 */
const compressedCopy = (file: string, info: { size: number; mtimeMs: number }, encoding: Encoding): Promise<string | null> => {
	if (cacheBroken) return Promise.resolve(null);
	const name = `${createHash('sha1').update(file).digest('hex')}-${info.size.toString(36)}-${Math.floor(info.mtimeMs).toString(36)}.${encoding}`;
	const target = join(cacheDir(), name);
	const running = making.get(target);
	if (running) return running;

	const job = (async () => {
		try {
			if ((await stat(target)).isFile()) return target;
		} catch {
			// Not made yet.
		}
		const partial = `${target}.${process.pid}.part`;
		try {
			await mkdir(cacheDir(), { recursive: true });
			const compress =
				encoding === 'br'
					? createBrotliCompress({ params: { [zlib.BROTLI_PARAM_QUALITY]: 6, [zlib.BROTLI_PARAM_SIZE_HINT]: info.size } })
					: createGzip({ level: 6 });
			await pipeline(createReadStream(file), compress, createWriteStream(partial, { mode: 0o600 }));
			await rename(partial, target);
			return target;
		} catch (error) {
			await rm(partial, { force: true }).catch(() => undefined);
			if ((error as NodeJS.ErrnoException).code === 'EACCES' || (error as NodeJS.ErrnoException).code === 'EROFS' || (error as NodeJS.ErrnoException).code === 'EPERM') {
				cacheBroken = true;
				console.warn(`[octane-cms] Cannot write ${cacheDir()}: files are sent uncompressed. Make the folder writable or set OCTANE_CACHE_DIR.`);
			}
			return null;
		}
	})().finally(() => making.delete(target));

	making.set(target, job);
	return job;
};

/**
 * Serves /assets from AtomCMS' public/assets (ASSETS_DIR) and /storage from its uploads (STORAGE_DIR), uncopied.
 * Every file carries an ETag and Last-Modified, and a request that already has the file (If-None-Match /
 * If-Modified-Since) gets 304 without it: the game client asks for its files and gamedata with "no-cache", and
 * without these it would download them in full on every start.
 */
export const serveAsset = async (root: string, pathname: string, prefix = '/assets/', request?: Request): Promise<Response | null> => {
	const file = assetPath(root, pathname, prefix);

	if (!file) {
		return null;
	}

	try {
		const info = await stat(file);

		if (!info.isFile()) {
			return null;
		}

		const extension = extname(file).toLowerCase();
		const type = TYPES[extension];
		const compressible = COMPRESSIBLE.has(extension) && info.size >= COMPRESS_MIN && info.size <= COMPRESS_MAX;
		const etag = `W/"${info.size.toString(36)}-${Math.floor(info.mtimeMs).toString(36)}"`;
		const lastModified = new Date(Math.floor(info.mtimeMs / 1000) * 1000).toUTCString();
		const headers = {
			'content-type': type,
			// HTML (a game client's index.html) must not be cached: it changes with each client update.
			'cache-control': type.startsWith('text/html') ? 'no-cache' : 'public, max-age=86400',
			etag,
			'last-modified': lastModified,
			'x-content-type-options': 'nosniff',
			// The same address answers compressed or not, by what the browser takes.
			...(compressible ? { vary: 'accept-encoding' } : {})
		};

		if (request && notModified(request, etag, info.mtimeMs)) return new Response(null, { status: 304, headers });

		const encoding = compressible && request && request.method === 'GET' && !request.headers.has('range') ? encodingFor(request.headers.get('accept-encoding')) : null;
		const copy = encoding ? await compressedCopy(file, info, encoding) : null;
		if (copy && encoding) {
			const size = (await stat(copy)).size;
			return new Response(Readable.toWeb(createReadStream(copy)) as ReadableStream, { headers: { ...headers, 'content-encoding': encoding, 'content-length': String(size) } });
		}

		return new Response(Readable.toWeb(createReadStream(file)) as ReadableStream, { headers: { ...headers, 'content-length': String(info.size) } });
	} catch {
		return null;
	}
};
