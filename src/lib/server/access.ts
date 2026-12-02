import type { RequestEvent } from '@sveltejs/kit';
import { clientIp } from './auth/login';
import { activeAccountBan, activeIpBan } from './bans';
import { decideAccess, type AccessDecision } from './guards';
import { isTruthy, settings } from './settings';

/** Ban verdicts are kept a minute, as AtomCMS' BannedMiddleware does, so pages do not query bans every time. */
const VERDICT_MS = 60_000;
const verdicts = new Map<string, { at: number; banned: boolean }>();

const cachedVerdict = async (key: string, check: () => Promise<unknown>): Promise<boolean> => {
	const hit = verdicts.get(key);

	if (hit && Date.now() - hit.at < VERDICT_MS) return hit.banned;

	const banned = (await check()) !== null;
	verdicts.set(key, { at: Date.now(), banned });

	if (verdicts.size > 20_000) verdicts.clear();

	return banned;
};

/** Forget a cached verdict (after a ban or unban made on this site). */
export const forgetBanVerdicts = (): void => verdicts.clear();

export const accessFor = async (event: RequestEvent): Promise<AccessDecision> => {
	// The address as the router reads it (/m%61intenance is /maintenance), so the rules see the page that will run.
	let path: string;
	try {
		path = decodeURI(event.url.pathname.replace(/%25/g, '%2525'));
	} catch {
		return { kind: 'deny', status: 400, reason: 'Bad request' };
	}

	if (path.startsWith('/_app/') || path.startsWith('/assets/') || path.startsWith('/storage/')) {
		return { kind: 'allow' };
	}

	const values = await settings();
	const user = event.locals.user;
	const ip = clientIp(event);

	return decideAccess({
		path,
		method: event.request.method,
		user: user ? { rank: user.rank, twoFactorEnabled: user.twoFactorEnabled } : null,
		maintenance: {
			enabled: isTruthy(values.get('maintenance_enabled')),
			// A missing setting must not let every signed-in player through.
			minRank: Number(values.get('min_maintenance_login_rank')) || 5
		},
		banned: {
			ip: ip ? await cachedVerdict(`ip:${ip}`, () => activeIpBan(ip)) : false,
			account: user ? await cachedVerdict(`user:${user.id}`, () => activeAccountBan(user.id)) : false
		},
		staffTwoFactor: {
			required: isTruthy(values.get('force_staff_2fa')),
			minRank: Number(values.get('min_staff_rank')) || 4
		}
	});
};
