import { createReadStream } from 'node:fs';
import { stat } from 'node:fs/promises';
import { extname, resolve, sep } from 'node:path';
import { Readable } from 'node:stream';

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

/** Serves /assets from AtomCMS' public/assets (ASSETS_DIR) and /storage from its uploads (STORAGE_DIR), uncopied. */
export const serveAsset = async (root: string, pathname: string, prefix = '/assets/'): Promise<Response | null> => {
	const file = assetPath(root, pathname, prefix);

	if (!file) {
		return null;
	}

	try {
		const info = await stat(file);

		if (!info.isFile()) {
			return null;
		}

		const type = TYPES[extname(file).toLowerCase()];

		return new Response(Readable.toWeb(createReadStream(file)) as ReadableStream, {
			headers: {
				'content-type': type,
				'content-length': String(info.size),
				// HTML (a game client's index.html) must not be cached: it changes with each client update.
				'cache-control': type.startsWith('text/html') ? 'no-cache' : 'public, max-age=86400',
				'x-content-type-options': 'nosniff'
			}
		});
	} catch {
		return null;
	}
};
