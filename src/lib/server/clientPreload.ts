import { createHash } from 'node:crypto';
import { readFile, stat } from 'node:fs/promises';
import { join } from 'node:path';
import { assetPath } from './assets';
import { clientPathAllowed } from './client';
import { env } from './env';
import { settings } from './settings';

/**
 * What the site can fetch ahead for the Octane client while a player is still on the website, so entering the hotel
 * takes the heavy code from the browser's cache instead of the network.
 *
 * The client's build lists its code in a Vite manifest (manifest.json next to index.html). The hashed chunks it names
 * (the renderer, pixi, react, the views: megabytes together) are loaded as plain modules and cached by the browser,
 * so they are worth fetching early. The entry (assets/app.js), the CSS and the gamedata are not: the client loads
 * them with a fresh ?v= / ?t= on every start, so a copy fetched earlier would never be used.
 */

export interface ClientPreload {
	/** Changes when the client is built again (the players' browsers then fetch the new chunks once). */
	version: string;
	/** The client's origin when it is not this site's: connected to early. */
	origin: string | null;
	/** The chunks to fetch, as full URLs. */
	files: string[];
}

const REFRESH_MS = 10 * 60_000;
const MAX_MANIFEST_BYTES = 2 * 1024 * 1024;
const MAX_FILES = 80;

interface ManifestChunk {
	file?: unknown;
	isEntry?: unknown;
	imports?: unknown;
	dynamicImports?: unknown;
}

let cached: { at: number; value: ClientPreload | null } | null = null;
let loading: Promise<void> | null = null;

/** The client's folder (nitro_path) as a URL ending in "/", or null when it is not set or not allowed. */
const clientBase = async (): Promise<URL | null> => {
	const path = (await settings()).get('nitro_path') ?? '/client/nitro';
	if (!clientPathAllowed(path)) return null;
	try {
		return new URL(`${path.replace(/\/+$/, '').replace(/\/index\.html$/, '')}/`, env.origin);
	} catch {
		return null;
	}
};

/** The manifest from PUBLIC_DIR when the site serves the client itself, else over http(s) from the client's folder. */
const readManifest = async (base: URL): Promise<Record<string, ManifestChunk> | null> => {
	const parse = (text: string) => {
		const json = JSON.parse(text) as unknown;
		return json && typeof json === 'object' && !Array.isArray(json) ? (json as Record<string, ManifestChunk>) : null;
	};

	if (env.publicDir && base.origin === new URL(env.origin).origin) {
		// assetPath keeps it inside PUBLIC_DIR (no "..", no hidden folders); .vite/ is added after that check.
		const folder = assetPath(env.publicDir, `/assets${decodeURIComponent(base.pathname)}x`);
		if (folder) {
			for (const file of [folder.slice(0, -1) + 'manifest.json', join(folder.slice(0, -1), '.vite', 'manifest.json')]) {
				const info = await stat(file).catch(() => null);
				if (info?.isFile() && info.size <= MAX_MANIFEST_BYTES) return parse(await readFile(file, 'utf8'));
			}
		}
	}

	for (const name of ['manifest.json', '.vite/manifest.json']) {
		try {
			const response = await fetch(new URL(name, base), { redirect: 'error', signal: AbortSignal.timeout(5_000) });
			if (!response.ok || Number(response.headers.get('content-length') ?? 0) > MAX_MANIFEST_BYTES) continue;
			const text = await response.text();
			if (text.length <= MAX_MANIFEST_BYTES) return parse(text);
		} catch {
			// The next place, or nothing to preload.
		}
	}
	return null;
};

/** The hashed chunks of the manifest: the entry's own imports first (needed at start), then the rest. */
export const chunksOf = (manifest: Record<string, ManifestChunk>): string[] => {
	const files: string[] = [];
	const seen = new Set<string>();
	const fileOf = (key: string) => {
		const file = manifest[key]?.file;
		return typeof file === 'string' ? file : null;
	};
	const add = (key: string, follow: boolean) => {
		if (seen.has(key)) return;
		seen.add(key);
		const chunk = manifest[key];
		const file = fileOf(key);
		// Only plain, hashed JavaScript files in the build: the entry (app.js) is loaded with a fresh ?v= anyway.
		if (file && chunk?.isEntry !== true && /^[\w./-]+-[\w-]{6,}\.js$/.test(file) && !file.includes('..') && !files.includes(file)) files.push(file);
		if (follow && Array.isArray(chunk?.imports)) for (const next of chunk.imports) if (typeof next === 'string') add(next, true);
	};

	const entries = Object.keys(manifest).filter((key) => manifest[key]?.isEntry === true);
	for (const key of entries) {
		seen.add(key);
		const imports = manifest[key]?.imports;
		if (Array.isArray(imports)) for (const next of imports) if (typeof next === 'string') add(next, true);
	}
	for (const key of Object.keys(manifest)) add(key, false);
	return files.slice(0, MAX_FILES);
};

const load = async (): Promise<ClientPreload | null> => {
	const base = await clientBase();
	if (!base) return null;
	const manifest = await readManifest(base).catch(() => null);
	if (!manifest) return null;

	const files = chunksOf(manifest).map((file) => new URL(file, base).href);
	if (files.length === 0) return null;

	const version = createHash('sha256').update(files.join('\n')).digest('hex').slice(0, 16);
	return { version, origin: base.origin === new URL(env.origin).origin ? null : base.origin, files };
};

/**
 * The client's chunks to fetch ahead, or null (not known yet, no manifest, turned off with CLIENT_PRELOAD=0). Never
 * waits for the client: the first request after a start or a refresh starts reading it and gets the older answer.
 */
export const clientPreload = (): ClientPreload | null => {
	if (process.env.CLIENT_PRELOAD === '0') return null;
	if ((!cached || Date.now() - cached.at > REFRESH_MS) && !loading) {
		loading = load()
			.catch(() => null)
			.then((value) => {
				cached = { at: Date.now(), value };
			})
			.finally(() => {
				loading = null;
			});
	}
	return cached?.value ?? null;
};
