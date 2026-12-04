import { env } from './env';
import { settings } from './settings';
import { emulatorShared } from './sharedSettings';

export interface CaptchaConfig {
	turnstile: string | null;
	recaptcha: string | null;
}

interface CaptchaKeys {
	turnstile: { site: string; secret: string } | null;
	recaptcha: { site: string; secret: string } | null;
}

/**
 * The bot checks the forms show (login, registration, applications): Cloudflare Turnstile and/or Google reCAPTCHA,
 * each on when its switch is on (housekeeping: cloudflare_turnstile_enabled, google_recaptcha_enabled) and both its
 * keys are there: from the housekeeping (Turnstile's are the emulator's login.turnstile.* when it has them, so the
 * website and the game's login use one pair), else from .env. A site key alone is not enough: the answer could not be
 * checked.
 */
const captchaKeys = async (): Promise<CaptchaKeys> => {
	const [values, shared] = await Promise.all([settings(), emulatorShared()]);
	const pick = (setting: string, fallback: string) => (values.get(setting) ?? '').trim() || (shared.get(setting) ?? '').trim() || fallback;
	const pair = (enabled: string, site: string, secret: string) => (values.get(enabled) === '1' && site && secret ? { site, secret } : null);
	return {
		turnstile: pair('cloudflare_turnstile_enabled', pick('cloudflare_turnstile_site_key', env.turnstileSiteKey), pick('cloudflare_turnstile_secret_key', env.turnstileSecretKey)),
		recaptcha: pair('google_recaptcha_enabled', pick('google_recaptcha_site_key', env.recaptchaSiteKey), pick('google_recaptcha_secret_key', env.recaptchaSecretKey))
	};
};

/** What the pages get: the site keys only (the secret keys never leave the server). */
export const captchaConfig = async (): Promise<CaptchaConfig> => {
	const keys = await captchaKeys();
	return { turnstile: keys.turnstile?.site ?? null, recaptcha: keys.recaptcha?.site ?? null };
};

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
	const keys = await captchaKeys();

	if (keys.turnstile && !(await verify('https://challenges.cloudflare.com/turnstile/v0/siteverify', keys.turnstile.secret, String(form.get('cf-turnstile-response') ?? ''), ip))) return false;
	if (keys.recaptcha && !(await verify('https://www.google.com/recaptcha/api/siteverify', keys.recaptcha.secret, String(form.get('g-recaptcha-response') ?? ''), ip))) return false;

	return true;
};
