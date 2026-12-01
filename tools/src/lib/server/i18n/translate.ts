import { replace, type Replacements } from '#lib/i18n.ts';
import { messagesFor } from './messages';

/** `__()` on the server, in the visitor's language. */
export const translate = (locale: string, text: string, replacements?: Replacements): string =>
	replace(messagesFor(locale)[text] ?? text, replacements);
