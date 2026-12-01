import { createHmac, createPublicKey, generateKeyPairSync, verify } from 'node:crypto';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { authorizeUrl, enabledProviders, finishSignIn, newSignIn, SocialError } from './social';

const jwt = (claims: Record<string, unknown>) => `${Buffer.from('{"alg":"RS256"}').toString('base64url')}.${Buffer.from(JSON.stringify(claims)).toString('base64url')}.sig`;
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json' } });
const { privateKey } = generateKeyPairSync('ec', { namedCurve: 'P-256' });
const KEYS = ['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'FACEBOOK_APP_ID', 'FACEBOOK_APP_SECRET', 'APPLE_CLIENT_ID', 'APPLE_TEAM_ID', 'APPLE_KEY_ID', 'APPLE_PRIVATE_KEY', 'APPLE_PRIVATE_KEY_FILE', 'ORIGIN'];

beforeEach(() => {
	for (const key of KEYS) delete process.env[key];
	process.env.ORIGIN = 'https://hotel.test';
});
afterEach(() => vi.unstubAllGlobals());

const configureAll = () => {
	Object.assign(process.env, {
		GOOGLE_CLIENT_ID: 'g-id',
		GOOGLE_CLIENT_SECRET: 'g-secret',
		FACEBOOK_APP_ID: 'fb-id',
		FACEBOOK_APP_SECRET: 'fb-secret',
		APPLE_CLIENT_ID: 'com.hotel.web',
		APPLE_TEAM_ID: 'TEAM123',
		APPLE_KEY_ID: 'KEY123',
		APPLE_PRIVATE_KEY: privateKey.export({ type: 'pkcs8', format: 'pem' }).toString().replace(/\n/g, '\\n')
	});
};

describe('social sign-in', () => {
	it('offers only the providers with keys', () => {
		expect(enabledProviders()).toEqual([]);
		process.env.GOOGLE_CLIENT_ID = 'g-id';
		expect(enabledProviders()).toEqual([]);
		process.env.GOOGLE_CLIENT_SECRET = 'g-secret';
		expect(enabledProviders()).toEqual(['google']);
		configureAll();
		expect(enabledProviders()).toEqual(['google', 'facebook', 'apple']);
	});

	it('sends Google the state, nonce and a PKCE challenge, and Apple a form post', () => {
		configureAll();
		const signIn = newSignIn('google', 'login', null);
		const google = new URL(authorizeUrl(signIn));
		expect(google.origin).toBe('https://accounts.google.com');
		expect(google.searchParams.get('state')).toBe(signIn.state);
		expect(google.searchParams.get('nonce')).toBe(signIn.nonce);
		expect(google.searchParams.get('code_challenge_method')).toBe('S256');
		expect(google.searchParams.get('code_challenge')).not.toBe(signIn.verifier);
		expect(google.searchParams.get('redirect_uri')).toBe('https://hotel.test/auth/google/callback');

		const apple = new URL(authorizeUrl(newSignIn('apple', 'login', null)));
		expect(apple.searchParams.get('response_mode')).toBe('form_post');
	});

	it('reads Google\'s ID token and refuses one for another site or sign-in', async () => {
		configureAll();
		const signIn = newSignIn('google', 'login', null);
		const claims = { iss: 'https://accounts.google.com', aud: 'g-id', sub: '1077', email: 'a@b.test', email_verified: true, name: 'Anna', nonce: signIn.nonce, exp: Math.floor(Date.now() / 1000) + 600 };
		const fetchMock = vi.fn(async () => json({ id_token: jwt(claims) }));
		vi.stubGlobal('fetch', fetchMock);

		await expect(finishSignIn(signIn, 'code', null)).resolves.toEqual({ provider: 'google', subject: '1077', email: 'a@b.test', emailVerified: true, name: 'Anna' });
		const body = (fetchMock.mock.calls[0] as unknown as [string, RequestInit])[1].body as URLSearchParams;
		expect(body.get('code_verifier')).toBe(signIn.verifier);

		for (const wrong of [{ aud: 'other' }, { nonce: 'x' }, { iss: 'https://evil.test' }, { exp: 1 }]) {
			vi.stubGlobal('fetch', vi.fn(async () => json({ id_token: jwt({ ...claims, ...wrong }) })));
			await expect(finishSignIn(signIn, 'code', null)).rejects.toBeInstanceOf(SocialError);
		}
		vi.stubGlobal('fetch', vi.fn(async () => json({ error: 'invalid_grant' }, 400)));
		await expect(finishSignIn(signIn, 'code', null)).rejects.toBeInstanceOf(SocialError);
	});

	it('asks Facebook who signed in, with the app secret proof', async () => {
		configureAll();
		const urls: string[] = [];
		vi.stubGlobal('fetch', vi.fn(async (url: string) => {
			urls.push(url);
			return url.includes('/oauth/access_token') ? json({ access_token: 'tok' }) : json({ id: '42', name: 'Bob', email: 'bob@b.test' });
		}));

		await expect(finishSignIn(newSignIn('facebook', 'login', null), 'code', null)).resolves.toMatchObject({ provider: 'facebook', subject: '42', email: 'bob@b.test' });
		expect(new URL(urls[1]).searchParams.get('appsecret_proof')).toBe(createHmac('sha256', 'fb-secret').update('tok').digest('hex'));
	});

	it('signs Apple\'s client secret with the hotel key and reads the one-time name', async () => {
		configureAll();
		const signIn = newSignIn('apple', 'login', null);
		let secret = '';
		vi.stubGlobal('fetch', vi.fn(async (_url: string, init: RequestInit) => {
			secret = (init.body as URLSearchParams).get('client_secret') ?? '';
			return json({ id_token: jwt({ iss: 'https://appleid.apple.com', aud: 'com.hotel.web', sub: '001.abc', email: 'x@privaterelay.appleid.com', email_verified: 'true', nonce: signIn.nonce, exp: Math.floor(Date.now() / 1000) + 600 }) });
		}));

		const profile = await finishSignIn(signIn, 'code', JSON.stringify({ name: { firstName: 'Cas', lastName: 'Jansen' } }));
		expect(profile).toEqual({ provider: 'apple', subject: '001.abc', email: 'x@privaterelay.appleid.com', emailVerified: true, name: 'Cas Jansen' });

		const [header, payload, signature] = secret.split('.');
		expect(JSON.parse(Buffer.from(header, 'base64url').toString())).toEqual({ alg: 'ES256', kid: 'KEY123' });
		expect(JSON.parse(Buffer.from(payload, 'base64url').toString())).toMatchObject({ iss: 'TEAM123', sub: 'com.hotel.web', aud: 'https://appleid.apple.com' });
		expect(verify('sha256', Buffer.from(`${header}.${payload}`), { key: createPublicKey(privateKey), dsaEncoding: 'ieee-p1363' }, Buffer.from(signature, 'base64url'))).toBe(true);
	});
});
