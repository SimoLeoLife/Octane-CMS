import { env } from './env';

export interface CaptchaConfig {
	turnstile: string | null;
	recaptcha: string | null;
}

/**
 * The bot checks the forms show (registration, applications): Cloudflare Turnstile and/or Google reCAPTCHA, each on as
 * soon as both its keys are in .env (TURNSTILE_SITE_KEY + TURNSTILE_SECRET_KEY, GOOGLE_RECAPTCHA_SITE_KEY +
 * GOOGLE_RECAPTCHA_SECRET_KEY); without them there is none. A site key alone is not enough: the answer could not be checked.
 */
export const captchaConfig = async (): Promise<CaptchaConfig> => ({
	turnstile: env.turnstileSiteKey && env.turnstileSecretKey ? env.turnstileSiteKey : null,
	recaptcha: env.recaptchaSiteKey && env.recaptchaSecretKey ? env.recaptchaSiteKey : null
});

const verify = async (url: string, secret: string, response: string, ip: string): Promise<boolean> => {
	if (!response || response.length > 4096) return false;

	try {
		const result = await fetch(url, {
			method: 'POST',
			body: new URLSearchParams({ secret, response, ...(ip ? { remoteip: ip } : {}) }),
			signal: AbortSignal.timeout(5000)
		});
		const body = (await result.json()) as { success?: boolean };

		return body.success === true;
	} catch {
		return false;
	}
};

/** Checks every captcha that is on; any one that fails (or cannot be reached) refuses the form. */
export const verifyCaptchas = async (form: FormData, ip: string): Promise<boolean> => {
	const config = await captchaConfig();

	if (config.turnstile) {
		if (!env.turnstileSecretKey) return false;
		if (!(await verify('https://challenges.cloudflare.com/turnstile/v0/siteverify', env.turnstileSecretKey, String(form.get('cf-turnstile-response') ?? ''), ip))) return false;
	}

	if (config.recaptcha) {
		if (!env.recaptchaSecretKey) return false;
		if (!(await verify('https://www.google.com/recaptcha/api/siteverify', env.recaptchaSecretKey, String(form.get('g-recaptcha-response') ?? ''), ip))) return false;
	}

	return true;
};
