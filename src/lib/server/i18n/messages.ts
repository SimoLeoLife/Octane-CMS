import type { Messages } from '#lib/i18n.ts';

const files = import.meta.glob<Messages>('./lang/*.json', { eager: true, import: 'default' });
/** A theme's own texts (themes/<name>/lang/<locale>.json): only the themes whose folder is there are built in. */
const themeFiles = import.meta.glob<Messages>('/themes/*/lang/*.json', { eager: true, import: 'default' });

const localeOf = (path: string) => path.replace(/^.*\/([^/]+)\.json$/, '$1');

/** Entries equal to their key are dropped: the key is the English text already, so they would only add weight. */
const dictionaries = new Map<string, Messages>();
for (const [path, entries] of [...Object.entries(files), ...Object.entries(themeFiles)]) {
	const locale = localeOf(path);
	if (!/^[a-z]{2}$/.test(locale)) continue;
	const kept = Object.fromEntries(Object.entries(entries).filter(([key, value]) => typeof value === 'string' && value !== key));
	dictionaries.set(locale, { ...dictionaries.get(locale), ...kept });
}

/** Every language with a translation file, plus English (the keys themselves). */
export const locales = (): string[] => [...new Set(['en', ...dictionaries.keys()])].sort();

export const isLocale = (value: string | null | undefined): value is string =>
	typeof value === 'string' && /^[a-z]{2}$/.test(value) && locales().includes(value);

export const messagesFor = (locale: string): Messages => dictionaries.get(locale) ?? {};

export const LOCALE_COOKIE = 'octane_cms_locale';
