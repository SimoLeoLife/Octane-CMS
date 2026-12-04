import { afterEach, describe, expect, it, vi } from 'vitest';
import { recaptchaScript } from '../captcha';
import { captchaConfig, verifyCaptchas } from './captcha';

/** The website settings the captcha reads (housekeeping); both switches on unless a test says otherwise. */
const stored = new Map<string, string>();
vi.mock('./settings', () => ({ settings: async () => stored }));
const emulator = new Map<string, string>();
vi.mock('./sharedSettings', () => ({ emulatorShared: async () => emulator }));
const switchesOn = () => {
	stored.set('cloudflare_turnstile_enabled', '1');
	stored.set('google_recaptcha_enabled', '1');
};
switchesOn();

const KEYS = ['TURNSTILE_SITE_KEY', 'TURNSTILE_SECRET_KEY', 'GOOGLE_RECAPTCHA_SITE_KEY', 'GOOGLE_RECAPTCHA_SECRET_KEY'];
afterEach(() => {
	for (const key of KEYS) delete process.env[key];
	stored.clear();
	emulator.clear();
	switchesOn();
	vi.unstubAllGlobals();
});

describe('bot protection from the housekeeping', () => {
	it('uses the keys saved there before the .env ones, and only while its switch is on', async () => {
		process.env.TURNSTILE_SITE_KEY = 'env-site';
		process.env.TURNSTILE_SECRET_KEY = 'env-secret';
		expect((await captchaConfig()).turnstile).toBe('env-site');

		stored.set('cloudflare_turnstile_site_key', 'hk-site');
		expect((await captchaConfig()).turnstile).toBe('hk-site');

		stored.set('cloudflare_turnstile_enabled', '0');
		expect((await captchaConfig()).turnstile).toBeNull();
		expect(await verifyCaptchas(new FormData(), '1.2.3.4')).toBe(true);
	});

	it("shares Turnstile's keys with the emulator (login.turnstile.*) when it has them", async () => {
		process.env.TURNSTILE_SITE_KEY = 'env-site';
		process.env.TURNSTILE_SECRET_KEY = 'env-secret';
		emulator.set('cloudflare_turnstile_site_key', 'emu-site');
		emulator.set('cloudflare_turnstile_secret_key', 'emu-secret');
		expect((await captchaConfig()).turnstile).toBe('emu-site');
		stored.set('cloudflare_turnstile_site_key', 'hk-site');
		expect((await captchaConfig()).turnstile).toBe('hk-site');
	});

	it('checks the answer with the secret key from the housekeeping', async () => {
		stored.set('google_recaptcha_site_key', 'hk-site');
		stored.set('google_recaptcha_secret_key', 'hk-secret');
		const sent: URLSearchParams[] = [];
		vi.stubGlobal('fetch', vi.fn(async (_url: string, init: RequestInit) => {
			sent.push(init.body as URLSearchParams);
			return new Response(JSON.stringify({ success: true }));
		}));
		const form = new FormData();
		form.set('g-recaptcha-response', 'token');
		expect(await captchaConfig()).toEqual({ turnstile: null, recaptcha: 'hk-site' });
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(true);
		expect(sent[0].get('secret')).toBe('hk-secret');
	});
});

describe('bot protection from .env', () => {
	it('is off without keys, and needs both keys of a provider', async () => {
		expect(await captchaConfig()).toEqual({ turnstile: null, recaptcha: null });
		process.env.TURNSTILE_SITE_KEY = 'site-t';
		expect((await captchaConfig()).turnstile).toBeNull();
		process.env.TURNSTILE_SECRET_KEY = 'secret-t';
		process.env.GOOGLE_RECAPTCHA_SITE_KEY = 'site-g';
		process.env.GOOGLE_RECAPTCHA_SECRET_KEY = 'secret-g';
		expect(await captchaConfig()).toEqual({ turnstile: 'site-t', recaptcha: 'site-g' });
	});

	it('lets a form through without keys, and checks the answer with the secret when on', async () => {
		const form = new FormData();
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(true);

		process.env.TURNSTILE_SITE_KEY = 'site-t';
		process.env.TURNSTILE_SECRET_KEY = 'secret-t';
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(false);

		const sent: URLSearchParams[] = [];
		vi.stubGlobal('fetch', vi.fn(async (_url: string, init: RequestInit) => {
			sent.push(init.body as URLSearchParams);
			return new Response(JSON.stringify({ success: true }));
		}));
		form.set('cf-turnstile-response', 'token');
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(true);
		expect(sent[0].get('secret')).toBe('secret-t');
		expect(sent[0].get('response')).toBe('token');

		vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify({ success: false }))));
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(false);
	});

	it('asks Google for the box in the page language', () => {
		expect(recaptchaScript('nl')).toBe('https://www.google.com/recaptcha/api.js?hl=nl');
		expect(recaptchaScript('br')).toBe('https://www.google.com/recaptcha/api.js?hl=pt-BR');
		expect(recaptchaScript('se')).toBe('https://www.google.com/recaptcha/api.js?hl=sv');
	});
});
