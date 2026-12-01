import type { RequestEvent } from '@sveltejs/kit';
import { clientIp } from '../auth/login';
import { db } from '../database';

/** Records a housekeeping change: who, what, on what, from where. Never throws (the change itself already happened). */
export const audit = async (event: RequestEvent, action: string, target: string | number | null, details: Record<string, unknown> | string | null = null): Promise<void> => {
	const user = event.locals.user;

	if (!user) return;

	try {
		await db()
			.insertInto('octane_cms_audit')
			.values({
				user_id: user.id,
				username: user.username,
				action,
				target: target === null ? null : String(target).slice(0, 255),
				details: details === null ? null : (typeof details === 'string' ? details : JSON.stringify(details)).slice(0, 4000),
				ip_address: clientIp(event).slice(0, 45) || null
			})
			.execute();
	} catch (error) {
		console.error('[octane-cms] audit log write failed', (error as Error).message);
	}
};
