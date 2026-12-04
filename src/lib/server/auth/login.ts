import type { Cookies, RequestEvent } from '@sveltejs/kit';
import { translate } from '../i18n/translate';
import { db, now } from '../database';
import { hit, hitsOf, ipBucket } from '../ratelimit';
import { sign, unsign } from '../signed';
import { checkPassword, hashPassword } from './password';
import { startSession } from './session';
import { playerHome } from '../themeSettings';

export const TWO_FACTOR_COOKIE = 'octane_cms_two_factor';
/** How long a password-checked login may wait for its two-factor code. */
const TWO_FACTOR_SECONDS = 5 * 60;

/** Wrong passwords per account (from any address) before its logins wait. */
const LOGIN_FAILURES_PER_ACCOUNT = 30;
const LOGIN_FAILURE_WINDOW_MS = 15 * 60_000;

export type LoginResult = { ok: true; redirect: string } | { ok: false; status: number; message: string };

interface PendingTwoFactor {
	uid: number;
	exp: number;
}

export const clientIp = (event: RequestEvent): string => {
	try {
		return event.getClientAddress();
	} catch {
		return '';
	}
};

export const isSecure = (event: RequestEvent): boolean => event.url.protocol === 'https:';

/** Starts the signed-in session and records the login on the player (last_login, ip_current). */
export const completeLogin = async (event: RequestEvent, userId: number, twoFactorPassed: boolean): Promise<void> => {
	const ip = clientIp(event);

	await startSession(event.cookies, userId, {
		ip,
		userAgent: event.request.headers.get('user-agent') ?? '',
		secure: isSecure(event),
		twoFactorPassed
	});

	await db()
		.updateTable('users')
		.set({ last_login: now(), ...(ip ? { ip_current: ip.slice(0, 45) } : {}) })
		.where('id', '=', userId)
		.execute();
};

/**
 * Username + password, as AtomCMS (Fortify) checks them: five attempts a minute per username and address, the
 * same answer for an unknown name and a wrong password, and a two-factor step for players who turned it on.
 */
export const login = async (event: RequestEvent, username: string, password: string): Promise<LoginResult> => {
	const t = (text: string, replacements?: Record<string, string | number>) => translate(event.locals.locale, text, replacements);
	const ip = clientIp(event);

	if (!username || !password || username.length > 50 || password.length > 200) {
		return { ok: false, status: 400, message: t('These credentials do not match our records.') };
	}

	// Per address too, so one machine cannot try a password against many names (credential stuffing).
	if (!hit(`login-ip:${ipBucket(ip)}`, 20, 60_000)) {
		return { ok: false, status: 429, message: t('Too many login attempts. Please try again in :seconds seconds.', { seconds: 60 }) };
	}

	if (!hit(`login:${username.toLowerCase()}|${ipBucket(ip)}`, 5, 60_000)) {
		return { ok: false, status: 429, message: t('Too many login attempts. Please try again in :seconds seconds.', { seconds: 60 }) };
	}

	// Per account over every address: a botnet guessing one player's password gets at most this many wrong tries.
	const failuresKey = `login-fail:${username.toLowerCase()}`;
	if (hitsOf(failuresKey, LOGIN_FAILURE_WINDOW_MS) >= LOGIN_FAILURES_PER_ACCOUNT) {
		return { ok: false, status: 429, message: t('Too many login attempts. Please try again in :seconds seconds.', { seconds: LOGIN_FAILURE_WINDOW_MS / 1000 }) };
	}

	const user = await db()
		.selectFrom('users')
		.select(['id', 'password', 'two_factor_secret', 'two_factor_confirmed_at'])
		.where('username', '=', username)
		.executeTakeFirst();
	const check = await checkPassword(password, user?.password);

	if (!user || !check.valid) {
		hit(failuresKey, LOGIN_FAILURES_PER_ACCOUNT, LOGIN_FAILURE_WINDOW_MS);
		return { ok: false, status: 400, message: t('These credentials do not match our records.') };
	}

	if (check.rehash) {
		await db().updateTable('users').set({ password: await hashPassword(password) }).where('id', '=', user.id).execute();
	}

	if (user.two_factor_secret && user.two_factor_confirmed_at) {
		setPendingTwoFactor(event.cookies, user.id, isSecure(event));

		return { ok: true, redirect: '/two-factor-challenge' };
	}

	await completeLogin(event, user.id, false);

	return { ok: true, redirect: playerHome() };
};

/** A page of this site to go back to after logging in ("/shop"), or null for anything else (other sites, "//host"). */
export const safeNext = (value: unknown): string | null =>
	typeof value === 'string' && /^\/(?![\/\\])[^\s\\]{0,200}$/.test(value) && !value.startsWith('/login') ? value : null;

export const setPendingTwoFactor = (cookies: Cookies, userId: number, secure: boolean): void => {
	cookies.set(TWO_FACTOR_COOKIE, sign({ uid: userId, exp: now() + TWO_FACTOR_SECONDS } satisfies PendingTwoFactor), {
		path: '/',
		httpOnly: true,
		sameSite: 'lax',
		secure,
		maxAge: TWO_FACTOR_SECONDS
	});
};

/** The player whose password was checked and who still owes the two-factor code, or null. */
export const pendingTwoFactor = (cookies: Cookies): number | null => {
	const pending = unsign<PendingTwoFactor>(cookies.get(TWO_FACTOR_COOKIE));

	return pending && Number.isInteger(pending.uid) && pending.exp > now() ? pending.uid : null;
};

export const clearPendingTwoFactor = (cookies: Cookies): void => {
	cookies.delete(TWO_FACTOR_COOKIE, { path: '/' });
};
