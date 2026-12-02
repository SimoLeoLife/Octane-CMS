import { db } from '#lib/server/database.ts';
import type { PageServerLoad } from './$types';

const STATUSES = ['completed', 'refunded', 'failed', 'review'] as const;

/** The pay-a-player log (website_player_payments), newest first; "review" rows need a staff member's look. */
export const load: PageServerLoad = async ({ url }) => {
	const status = url.searchParams.get('status') ?? '';
	const player = (url.searchParams.get('player') ?? '').trim().slice(0, 50);
	const page = Math.max(1, Number(url.searchParams.get('page')) || 1);
	let query = db().selectFrom('website_player_payments').selectAll();

	if ((STATUSES as readonly string[]).includes(status)) query = query.where('status', '=', status as (typeof STATUSES)[number]);
	if (player) query = query.where((eb) => eb.or([eb('sender_username', '=', player), eb('recipient_username', '=', player)]));

	const rows = await query.orderBy('id', 'desc').limit(50).offset((page - 1) * 50).execute();

	return { status, player, page, statuses: STATUSES, payments: rows.map((row) => ({ ...row, created_at: new Date(row.created_at).toISOString() })) };
};
