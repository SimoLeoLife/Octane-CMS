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

afterEach(() => {
	stored.clear();
	emulator.clear();
	switchesOn();
	vi.unstubAllGlobals();
});

describe('bot protection from the housekeeping', () => {
	it('is off without both keys or while its switch is off', async () => {
		expect(await captchaConfig()).toEqual({ turnstile: null, recaptcha: null });
		stored.set('cloudflare_turnstile_site_key', 'hk-site');
		expect((await captchaConfig()).turnstile).toBeNull();
		stored.set('cloudflare_turnstile_secret_key', 'hk-secret');
		expect((await captchaConfig()).turnstile).toBe('hk-site');

		stored.set('cloudflare_turnstile_enabled', '0');
		expect((await captchaConfig()).turnstile).toBeNull();
		expect(await verifyCaptchas(new FormData(), '1.2.3.4')).toBe(true);
	});

	it('never uses .env keys', async () => {
		process.env.TURNSTILE_SITE_KEY = 'env-site';
		process.env.TURNSTILE_SECRET_KEY = 'env-secret';
		expect(await captchaConfig()).toEqual({ turnstile: null, recaptcha: null });
		delete process.env.TURNSTILE_SITE_KEY;
		delete process.env.TURNSTILE_SECRET_KEY;
	});

	it("uses the emulator's Turnstile keys (login.turnstile.*) first: the game's login checks with those", async () => {
		stored.set('cloudflare_turnstile_site_key', 'hk-site');
		stored.set('cloudflare_turnstile_secret_key', 'hk-secret');
		emulator.set('cloudflare_turnstile_site_key', 'emu-site');
		emulator.set('cloudflare_turnstile_secret_key', 'emu-secret');
		expect((await captchaConfig()).turnstile).toBe('emu-site');
		emulator.set('cloudflare_turnstile_site_key', ' ');
		expect((await captchaConfig()).turnstile).toBe('hk-site');
	});

	it('checks the answer with the secret key, and refuses a form without one', async () => {
		stored.set('google_recaptcha_site_key', 'hk-site');
		stored.set('google_recaptcha_secret_key', 'hk-secret');
		const form = new FormData();
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(false);

		const sent: URLSearchParams[] = [];
		vi.stubGlobal('fetch', vi.fn(async (_url: string, init: RequestInit) => {
			sent.push(init.body as URLSearchParams);
			return new Response(JSON.stringify({ success: true }));
		}));
		form.set('g-recaptcha-response', 'token');
		expect(await captchaConfig()).toEqual({ turnstile: null, recaptcha: 'hk-site' });
		expect(await verifyCaptchas(form, '1.2.3.4')).toBe(true);
		expect(sent[0].get('secret')).toBe('hk-secret');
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
