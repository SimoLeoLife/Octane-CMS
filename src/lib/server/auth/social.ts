import { createHash, createHmac, createPrivateKey, randomBytes, sign as signData } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { db } from '../database';
import { env } from '../env';

/**
 * Logging in with Google, Facebook or Apple. Each provider is on when its keys are set in .env. A sign-in carries a
 * random state (and, for Google, PKCE; for Google and Apple, a nonce checked in the ID token), kept in a signed
 * cookie, so a callback another site starts is refused. The ID token comes straight from the provider's token
 * endpoint over TLS, which is how OpenID Connect allows it to be read without checking its signature again.
 * An account is linked to a provider only on purpose (signed in, from the settings), never because the mails match.
 */
export const PROVIDERS = ['google', 'facebook', 'apple'] as const;
export type Provider = (typeof PROVIDERS)[number];

export const isProvider = (value: string): value is Provider => (PROVIDERS as readonly string[]).includes(value);

const read = (name: string) => (process.env[name] ?? '').trim();

const applePrivateKey = (): string => {
	const inline = read('APPLE_PRIVATE_KEY').replace(/\\n/g, '\n');
	if (inline) return inline;
	const file = read('APPLE_PRIVATE_KEY_FILE');
	if (!file) return '';
	try {
		return readFileSync(file, 'utf8');
	} catch {
		console.error(`[octane-cms] APPLE_PRIVATE_KEY_FILE (${file}) cannot be read; Sign in with Apple is off.`);
		return '';
	}
};

const configured: Record<Provider, () => boolean> = {
	google: () => !!(read('GOOGLE_CLIENT_ID') && read('GOOGLE_CLIENT_SECRET')),
	facebook: () => !!(read('FACEBOOK_APP_ID') && read('FACEBOOK_APP_SECRET')),
	apple: () => !!(read('APPLE_CLIENT_ID') && read('APPLE_TEAM_ID') && read('APPLE_KEY_ID') && applePrivateKey())
};

/** The providers this hotel has keys for, in button order. */
export const enabledProviders = (): Provider[] => PROVIDERS.filter((provider) => configured[provider]());

export const callbackUrl = (provider: Provider) => `${env.origin}/auth/${provider}/callback`;

export interface SignInState {
	provider: Provider;
	state: string;
	verifier: string;
	nonce: string;
	/** "link": connect the provider to the signed-in account (its id); "login": sign in or register. */
	mode: 'login' | 'link';
	uid: number | null;
	exp: number;
}

const random = () => randomBytes(32).toString('base64url');
const challenge = (verifier: string) => createHash('sha256').update(verifier).digest('base64url');

export const newSignIn = (provider: Provider, mode: 'login' | 'link', uid: number | null): SignInState => ({
	provider,
	state: random(),
	verifier: random(),
	nonce: random(),
	mode,
	uid,
	exp: Math.floor(Date.now() / 1000) + 10 * 60
});

/** Where the browser goes to sign in at the provider. */
export const authorizeUrl = (signIn: SignInState): string => {
	const redirect = callbackUrl(signIn.provider);

	if (signIn.provider === 'google') {
		return `https://accounts.google.com/o/oauth2/v2/auth?${new URLSearchParams({
			client_id: read('GOOGLE_CLIENT_ID'),
			redirect_uri: redirect,
			response_type: 'code',
			scope: 'openid email profile',
			state: signIn.state,
			nonce: signIn.nonce,
			code_challenge: challenge(signIn.verifier),
			code_challenge_method: 'S256',
			prompt: 'select_account'
		})}`;
	}

	if (signIn.provider === 'facebook') {
		return `https://www.facebook.com/v19.0/dialog/oauth?${new URLSearchParams({
			client_id: read('FACEBOOK_APP_ID'),
			redirect_uri: redirect,
			response_type: 'code',
			scope: 'email,public_profile',
			state: signIn.state
		})}`;
	}

	// Apple sends the answer as a form post when the name or mail is asked for.
	return `https://appleid.apple.com/auth/authorize?${new URLSearchParams({
		client_id: read('APPLE_CLIENT_ID'),
		redirect_uri: redirect,
		response_type: 'code',
		response_mode: 'form_post',
		scope: 'name email',
		state: signIn.state,
		nonce: signIn.nonce
	})}`;
};

export interface SocialProfile {
	provider: Provider;
	/** The provider's stable id of the person. */
	subject: string;
	email: string | null;
	emailVerified: boolean;
	name: string | null;
}

export class SocialError extends Error {}

const payloadOf = (jwt: unknown): Record<string, unknown> => {
	if (typeof jwt !== 'string' || jwt.split('.').length !== 3) throw new SocialError('The provider sent no identity token.');
	try {
		return JSON.parse(Buffer.from(jwt.split('.')[1], 'base64url').toString('utf8'));
	} catch {
		throw new SocialError('The provider sent an unreadable identity token.');
	}
};

const checkIdToken = (claims: Record<string, unknown>, issuers: string[], audience: string, nonce: string) => {
	const now = Math.floor(Date.now() / 1000);
	const aud = Array.isArray(claims.aud) ? claims.aud : [claims.aud];

	if (!issuers.includes(String(claims.iss))) throw new SocialError('The identity token comes from another issuer.');
	if (!aud.includes(audience)) throw new SocialError('The identity token is for another site.');
	if (typeof claims.exp !== 'number' || claims.exp < now - 60) throw new SocialError('The identity token has expired.');
	if (claims.nonce !== nonce) throw new SocialError('The sign-in does not match (nonce).');
	if (typeof claims.sub !== 'string' || !claims.sub) throw new SocialError('The identity token has no subject.');
};

const postForm = async (url: string, fields: Record<string, string>) => {
	const response = await fetch(url, { method: 'POST', headers: { 'content-type': 'application/x-www-form-urlencoded', accept: 'application/json' }, body: new URLSearchParams(fields), signal: AbortSignal.timeout(10_000) });
	const body = (await response.json().catch(() => null)) as Record<string, unknown> | null;
	if (!response.ok || !body) throw new SocialError(`The provider refused the sign-in (${response.status}).`);
	return body;
};

/** Apple's client secret: a short ES256 token signed with the hotel's Apple key. */
const appleClientSecret = (): string => {
	const now = Math.floor(Date.now() / 1000);
	const header = Buffer.from(JSON.stringify({ alg: 'ES256', kid: read('APPLE_KEY_ID') })).toString('base64url');
	const payload = Buffer.from(JSON.stringify({ iss: read('APPLE_TEAM_ID'), iat: now, exp: now + 300, aud: 'https://appleid.apple.com', sub: read('APPLE_CLIENT_ID') })).toString('base64url');
	const signature = signData('sha256', Buffer.from(`${header}.${payload}`), { key: createPrivateKey(applePrivateKey()), dsaEncoding: 'ieee-p1363' }).toString('base64url');
	return `${header}.${payload}.${signature}`;
};

/** Trades the code for who signed in. `appleUser` is Apple's one-time "user" form field (the name, first sign-in only). */
export const finishSignIn = async (signIn: SignInState, code: string, appleUser: string | null): Promise<SocialProfile> => {
	const redirect = callbackUrl(signIn.provider);

	if (signIn.provider === 'google') {
		const tokens = await postForm('https://oauth2.googleapis.com/token', {
			client_id: read('GOOGLE_CLIENT_ID'),
			client_secret: read('GOOGLE_CLIENT_SECRET'),
			code,
			code_verifier: signIn.verifier,
			grant_type: 'authorization_code',
			redirect_uri: redirect
		});
		const claims = payloadOf(tokens.id_token);
		checkIdToken(claims, ['https://accounts.google.com', 'accounts.google.com'], read('GOOGLE_CLIENT_ID'), signIn.nonce);
		return { provider: 'google', subject: String(claims.sub), email: typeof claims.email === 'string' ? claims.email : null, emailVerified: claims.email_verified === true, name: typeof claims.name === 'string' ? claims.name : null };
	}

	if (signIn.provider === 'facebook') {
		const tokens = await (
			await fetch(`https://graph.facebook.com/v19.0/oauth/access_token?${new URLSearchParams({ client_id: read('FACEBOOK_APP_ID'), client_secret: read('FACEBOOK_APP_SECRET'), redirect_uri: redirect, code })}`, { signal: AbortSignal.timeout(10_000) })
		).json().catch(() => null) as { access_token?: unknown } | null;
		if (typeof tokens?.access_token !== 'string') throw new SocialError('Facebook refused the sign-in.');
		const proof = createHmac('sha256', read('FACEBOOK_APP_SECRET')).update(tokens.access_token).digest('hex');
		const me = await (
			await fetch(`https://graph.facebook.com/v19.0/me?${new URLSearchParams({ fields: 'id,name,email', access_token: tokens.access_token, appsecret_proof: proof })}`, { signal: AbortSignal.timeout(10_000) })
		).json().catch(() => null) as { id?: unknown; name?: unknown; email?: unknown } | null;
		if (typeof me?.id !== 'string') throw new SocialError('Facebook did not say who signed in.');
		// Facebook only hands out mail addresses it has confirmed.
		return { provider: 'facebook', subject: me.id, email: typeof me.email === 'string' ? me.email : null, emailVerified: typeof me.email === 'string', name: typeof me.name === 'string' ? me.name : null };
	}

	const tokens = await postForm('https://appleid.apple.com/auth/token', { client_id: read('APPLE_CLIENT_ID'), client_secret: appleClientSecret(), code, grant_type: 'authorization_code', redirect_uri: redirect });
	const claims = payloadOf(tokens.id_token);
	checkIdToken(claims, ['https://appleid.apple.com'], read('APPLE_CLIENT_ID'), signIn.nonce);
	let name: string | null = null;
	try {
		const user = appleUser ? (JSON.parse(appleUser) as { name?: { firstName?: string; lastName?: string } }) : null;
		name = [user?.name?.firstName, user?.name?.lastName].filter(Boolean).join(' ') || null;
	} catch {
		name = null;
	}
	return { provider: 'apple', subject: String(claims.sub), email: typeof claims.email === 'string' ? claims.email : null, emailVerified: claims.email_verified === true || claims.email_verified === 'true', name };
};

// ---------------------------------------------------------------- linked accounts

export const linkedUser = async (provider: Provider, subject: string) =>
	(await db().selectFrom('website_social_logins').select('user_id').where('provider', '=', provider).where('subject', '=', subject).executeTakeFirst())?.user_id ?? null;

export const linksOf = (userId: number) => db().selectFrom('website_social_logins').select(['provider', 'email', 'created_at']).where('user_id', '=', userId).execute();

export const link = async (userId: number, profile: SocialProfile): Promise<'linked' | 'taken' | 'already'> => {
	const owner = await linkedUser(profile.provider, profile.subject);
	if (owner === userId) return 'already';
	if (owner !== null) return 'taken';

	const existing = await db().selectFrom('website_social_logins').select('id').where('user_id', '=', userId).where('provider', '=', profile.provider).executeTakeFirst();
	if (existing) await db().deleteFrom('website_social_logins').where('id', '=', existing.id).execute();

	await db().insertInto('website_social_logins').values({ user_id: userId, provider: profile.provider, subject: profile.subject.slice(0, 255), email: profile.email?.slice(0, 255) ?? null, created_at: new Date() }).execute();
	return 'linked';
};

export const unlink = (userId: number, provider: Provider) => db().deleteFrom('website_social_logins').where('user_id', '=', userId).where('provider', '=', provider).execute();

export const touchLink = (provider: Provider, subject: string) => db().updateTable('website_social_logins').set({ last_used_at: new Date() }).where('provider', '=', provider).where('subject', '=', subject).execute();
