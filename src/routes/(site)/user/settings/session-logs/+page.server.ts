import { error } from '@sveltejs/kit';
import { endOtherSessions } from '#lib/server/auth/session.ts';
import { db } from '#lib/server/database.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';

/** The player's signed-in devices (Octane CMS sessions), newest activity first. */
export const load: PageServerLoad = async ({ locals }) => {
	const rows = await db()
		.selectFrom('octane_cms_sessions')
		.select(['id', 'ip_address', 'user_agent', 'created_at', 'last_activity'])
		.where('user_id', '=', locals.user!.id)
		.orderBy('last_activity', 'desc')
		.limit(50)
		.execute();

	return {
		sessions: rows.map((row) => ({
			current: row.id === locals.sessionId,
			ip: row.ip_address,
			userAgent: row.user_agent,
			createdAt: row.created_at,
			lastActivity: row.last_activity
		}))
	};
};

export const actions: Actions = {
	endOthers: async (event) => {
		const user = event.locals.user ?? error(401);
		if (!hit(`end-sessions:${user.id}`, 5, 60_000)) error(429, translate(event.locals.locale, 'Too many attempts. Please wait a minute and try again.'));

		await endOtherSessions(user.id, event.locals.sessionId ?? undefined);

		return { success: translate(event.locals.locale, 'You have been signed out on every other device.') };
	}
};
