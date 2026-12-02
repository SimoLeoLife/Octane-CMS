import { pageOf } from '#lib/server/housekeeping/moderation.ts';
import { ticketPage } from '#lib/server/housekeeping/tickets.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const requested = url.searchParams.get('status');
	const status = requested === 'closed' || requested === 'all' ? requested : 'open';
	const search = (url.searchParams.get('q') ?? '').trim().slice(0, 100);
	const page = pageOf(url.searchParams.get('page'));

	return { status, search, page, ...(await ticketPage(status, search, page)) };
};
