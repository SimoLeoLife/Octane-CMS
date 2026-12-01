/** The reCAPTCHA script in the page's language (br, se are this site's own codes for Google's pt-BR and sv). */
export const recaptchaScript = (locale: string): string =>
	`https://www.google.com/recaptcha/api.js?hl=${encodeURIComponent(({ br: 'pt-BR', se: 'sv' } as Record<string, string>)[locale] ?? locale)}`;
