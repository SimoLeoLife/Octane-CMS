import type { RequestEvent } from '@sveltejs/kit';
import { clientIp } from './auth/login';
import { activeAccountBan, activeIpBan } from './bans';
import { decideAccess, type AccessDecision } from './guards';
import { isTruthy, settings } from './settings';
import { db } from './database';
import { playerHome } from './themeSettings';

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

/** Whether this account holds a claimed beta code (cached like the ban verdicts). */
const holdsBetaCode = (userId: number) =>
	cachedVerdict(`beta:${userId}`, () => db().selectFrom('website_beta_codes').select('id').where('user_id', '=', userId).executeTakeFirst().then((row) => row ?? null));

/** After a beta code was claimed or given: the account's next request sees it. */
export const forgetBetaVerdict = (userId: number): void => {
	verdicts.delete(`beta:${userId}`);
};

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
	const maintenanceOn = isTruthy(values.get('maintenance_enabled'));
	const maintenanceRank = Number(values.get('min_maintenance_login_rank')) || 5;
	// On unless the hotel turned it off (a database from before this setting lets testers in).
	const betaAllowed = values.get('maintenance_beta_access') !== '0';
	const ip = clientIp(event);

	return decideAccess({
		home: playerHome(),
		path,
		method: event.request.method,
		user: user
			? {
					rank: user.rank,
					twoFactorEnabled: user.twoFactorEnabled,
					// Only asked while maintenance is on and beta testers may pass (one cached lookup per minute).
					betaAccess: maintenanceOn && betaAllowed && user.rank < maintenanceRank ? await holdsBetaCode(user.id) : false
				}
			: null,
		maintenance: {
			enabled: maintenanceOn,
			betaAccess: betaAllowed,
			// A missing setting must not let every signed-in player through.
			minRank: maintenanceRank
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
