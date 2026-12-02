import { db } from '../database';

/** Help tickets for the housekeeping list: open, closed or all, with the number of replies and who answered last. */
export const ticketPage = async (status: 'open' | 'closed' | 'all', search: string, page: number, perPage = 30) => {
	let query = db().selectFrom('website_help_center_tickets as t').leftJoin('users as u', 'u.id', 't.user_id').leftJoin('website_help_center_categories as c', 'c.id', 't.category_id');

	if (status === 'open') query = query.where('t.open', '=', 1);
	if (status === 'closed') query = query.where('t.open', '=', 0);
	if (search) {
		const like = `%${search.replace(/[\\%_]/g, (char) => `\\${char}`)}%`;
		query = query.where((eb) => eb.or([eb('t.title', 'like', like), eb('u.username', 'like', like)]));
	}

	const rows = await query
		.select((eb) => [
			't.id',
			't.title',
			't.open',
			't.created_at',
			't.user_id',
			'u.username',
			'c.name as category',
			eb.selectFrom('website_help_center_ticket_replies as r').select((inner) => inner.fn.countAll<number>().as('n')).whereRef('r.ticket_id', '=', 't.id').as('replies'),
			eb.selectFrom('website_help_center_ticket_replies as r').select('r.user_id').whereRef('r.ticket_id', '=', 't.id').orderBy('r.id', 'desc').limit(1).as('last_reply_by')
		])
		.orderBy('t.open', 'desc')
		.orderBy('t.id', 'desc')
		.limit(perPage + 1)
		.offset((page - 1) * perPage)
		.execute();

	return {
		rows: rows.slice(0, perPage).map((row) => ({
			id: row.id,
			title: row.title,
			open: row.open === 1,
			createdAt: row.created_at?.toISOString() ?? null,
			username: row.username,
			category: row.category,
			replies: Number(row.replies ?? 0),
			// Waiting for staff: nobody answered yet, or the player wrote last.
			waiting: row.open === 1 && (row.last_reply_by === null || row.last_reply_by === row.user_id)
		})),
		more: rows.length > perPage
	};
};
