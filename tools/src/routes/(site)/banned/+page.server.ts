import { clientIp } from '#lib/server/auth/login.ts';
import { activeAccountBan, activeIpBan } from '#lib/server/bans.ts';
import type { PageServerLoad } from './$types';

/** Only reached while a ban runs (the access rules send everyone else away). */
export const load: PageServerLoad = async (event) => {
	const ban = (event.locals.user ? await activeAccountBan(event.locals.user.id) : null) ?? (await activeIpBan(clientIp(event)));

	return { ban };
};
