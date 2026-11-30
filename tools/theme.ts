import { existsSync, readdirSync } from 'node:fs';
import { join, resolve } from 'node:path';
import type { Plugin } from 'vite';

/** The theme every other theme builds on: whatever a theme leaves out comes from here. */
export const BASE_THEME = 'Atom-Theme';

/** The theme a build uses when THEME is not set. */
export const DEFAULT_THEME = 'habbo-template';

const THEME_NAME = /^[A-Za-z0-9][A-Za-z0-9_-]*$/;

export const themesDir = (root: string): string => resolve(root, 'themes');

export const availableThemes = (root: string): string[] =>
	existsSync(themesDir(root))
		? readdirSync(themesDir(root), { withFileTypes: true })
				.filter((entry) => entry.isDirectory() && THEME_NAME.test(entry.name))
				.map((entry) => entry.name)
		: [];

/** The theme to build with: THEME from the environment (or .env), else the default theme (habbo-template). */
export const activeTheme = (root: string, requested = process.env.THEME): string => {
	const name = (requested ?? '').trim() || (existsSync(join(themesDir(root), DEFAULT_THEME)) ? DEFAULT_THEME : BASE_THEME);

	if (!THEME_NAME.test(name) || !existsSync(join(themesDir(root), name))) {
		throw new Error(`Theme "${name}" not found in themes/ (available: ${availableThemes(root).join(', ') || 'none'}).`);
	}

	return name;
};

/**
 * Resolves `#theme/<file>` to themes/<THEME>/<file> when the active theme has that file, otherwise to
 * themes/Atom-Theme/<file>. So a theme only contains the files it changes.
 */
export const themeResolver = (root: string, theme: string): Plugin => {
	const base = join(themesDir(root), BASE_THEME);
	const active = join(themesDir(root), theme);

	return {
		name: 'octane-cms-theme',
		enforce: 'pre',
		resolveId(source) {
			if (!source.startsWith('#theme/')) return null;

			const relative = source.slice('#theme/'.length);

			if (relative.split('/').some((part) => part === '..' || part === '')) {
				this.error(`Invalid theme import "${source}"`);
			}

			const own = join(active, relative);

			return existsSync(own) ? own : join(base, relative);
		}
	};
};
