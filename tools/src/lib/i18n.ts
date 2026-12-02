import { getContext, setContext } from 'svelte';

/**
 * Translations as AtomCMS has them: lang/<code>.json keyed by the English text, `:name` placeholders. The server
 * loads the visitor's dictionary (#lib/server/i18n) and hands it to the pages; a missing text stays English.
 */
export type Replacements = Record<string, string | number>;
export type Messages = Record<string, string>;

/** Laravel's placeholder rules: `:name`, `:Name` (first letter upper case) and `:NAME`. */
export const replace = (text: string, replacements: Replacements = {}): string => {
	let result = text;

	for (const key of Object.keys(replacements).sort((a, b) => b.length - a.length)) {
		const value = String(replacements[key]);

		result = result
			.replaceAll(`:${key.toUpperCase()}`, value.toUpperCase())
			.replaceAll(`:${key.charAt(0).toUpperCase()}${key.slice(1)}`, value.charAt(0).toUpperCase() + value.slice(1))
			.replaceAll(`:${key}`, value);
	}

	return result;
};

export const translator =
	(messages: Messages) =>
	(text: string, replacements?: Replacements): string =>
		replace(messages[text] ?? text, replacements);

export type Translate = ReturnType<typeof translator>;

const KEY = Symbol('octane-cms-translate');

/** Called once by the root layout. */
export const provideTranslator = (get: () => Translate): void => {
	setContext(KEY, get);
};

/** `const t = useTranslator();` then `{t()('Home')}` in markup reacts to a language change. */
export const useTranslator = (): (() => Translate) => getContext<() => Translate>(KEY) ?? (() => translator({}));
