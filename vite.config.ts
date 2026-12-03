import adapter from '@sveltejs/adapter-node';
import { sveltekit } from '@sveltejs/kit/vite';
import tailwindcss from '@tailwindcss/vite';
import { dirname, posix, resolve } from 'node:path';
import { loadEnv, type Plugin } from 'vite';
import { defineConfig } from 'vitest/config';
import { activeTheme, themeResolver, themeStatic } from './tools/theme.ts';

/**
 * The avatar imager's worker thread as a file of its own in the server build (server/imager-worker.js), and its
 * address written into the pool (imagerPool.ts), relative to the chunk the pool ends up in. `vite dev` has no
 * worker file: the imager then draws on the main thread.
 */
const imagerWorker = (root: string): Plugin => {
	const pool = resolve(root, 'src/lib/server/imager/imagerPool.ts');
	const worker = resolve(root, 'src/lib/server/imager/imagerWorker.ts');
	const fileName = 'imager-worker.js';
	const placeholder = /(['"])__OCTANE_IMAGER_WORKER__\1/g;
	let emitted = false;

	return {
		name: 'octane-imager-worker',
		apply: 'build',
		buildStart() {
			emitted = false;
		},
		transform(code, id) {
			if (resolve(id.split('?')[0]) !== pool || emitted) return null;
			this.emitFile({ type: 'chunk', id: worker, fileName });
			emitted = true;
			return null;
		},
		renderChunk(code, chunk) {
			if (!emitted || !placeholder.test(code)) return null;
			placeholder.lastIndex = 0;
			let relative = posix.relative(dirname(chunk.fileName), fileName);
			if (!relative.startsWith('.')) relative = `./${relative}`;
			return { code: code.replace(placeholder, `new URL(${JSON.stringify(relative)}, import.meta.url).href`), map: null };
		}
	};
};

export default defineConfig(({ mode }) => {
	const root = process.cwd();
	// THEME may sit in .env too; the build picks the theme, so switching themes means building again.
	const theme = activeTheme(root, process.env.THEME ?? loadEnv(mode, root, '').THEME);

	return {
		plugins: [imagerWorker(root), themeStatic(root), themeResolver(root, theme), tailwindcss(), sveltekit({ adapter: adapter({ out: 'build' }), csrf: { trustedOrigins: ['https://appleid.apple.com'] } })],
		define: { __OCTANE_CMS_THEME__: JSON.stringify(theme) },
		test: {
			include: ['src/**/*.test.ts', 'tools/**/*.test.ts'],
			environment: 'node'
		}
	};
});
