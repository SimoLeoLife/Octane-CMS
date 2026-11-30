import adapter from '@sveltejs/adapter-node';
import { sveltekit } from '@sveltejs/kit/vite';
import tailwindcss from '@tailwindcss/vite';
import { loadEnv } from 'vite';
import { defineConfig } from 'vitest/config';
import { activeTheme, themeResolver } from './tools/theme.ts';

export default defineConfig(({ mode }) => {
	const root = process.cwd();
	// THEME may sit in .env too; the build picks the theme, so switching themes means building again.
	const theme = activeTheme(root, process.env.THEME ?? loadEnv(mode, root, '').THEME);

	return {
		plugins: [themeResolver(root, theme), tailwindcss(), sveltekit({ adapter: adapter({ out: 'build' }), csrf: { trustedOrigins: ['https://appleid.apple.com'] } })],
		define: { __OCTANE_CMS_THEME__: JSON.stringify(theme) },
		test: {
			include: ['src/**/*.test.ts', 'tools/**/*.test.ts'],
			environment: 'node'
		}
	};
});
