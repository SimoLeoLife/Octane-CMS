import { error, redirect } from '@sveltejs/kit';
import { canManage, ticketList } from '#lib/server/tickets.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	const viewer = { id: locals.user.id, rank: locals.user.rank };

	if (!(await canManage(viewer))) error(404, 'Not found');

	return { tickets: await ticketList(viewer, true, 200) };
};
