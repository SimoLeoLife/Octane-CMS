import type { Messages } from '#lib/i18n.ts';

const files = import.meta.glob<Messages>('./lang/*.json', { eager: true, import: 'default' });

/** Entries equal to their key are dropped: the key is the English text already, so they would only add weight. */
const dictionaries = new Map<string, Messages>(
	Object.entries(files).map(([path, entries]) => [
		path.replace(/^.*\/([^/]+)\.json$/, '$1'),
		Object.fromEntries(Object.entries(entries).filter(([key, value]) => typeof value === 'string' && value !== key))
	])
);

/** Every language with a translation file, plus English (the keys themselves). */
export const locales = (): string[] => [...new Set(['en', ...dictionaries.keys()])].sort();

export const isLocale = (value: string | null | undefined): value is string =>
	typeof value === 'string' && /^[a-z]{2}$/.test(value) && locales().includes(value);

export const messagesFor = (locale: string): Messages => dictionaries.get(locale) ?? {};

export const LOCALE_COOKIE = 'octane_cms_locale';
