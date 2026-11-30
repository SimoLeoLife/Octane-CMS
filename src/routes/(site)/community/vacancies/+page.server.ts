import { redirect } from '@sveltejs/kit';
import { openPositions } from '#lib/server/applications.ts';
import type { PageServerLoad } from './$types';

/** Every open staff and team position on one page; applying goes through the staff / team application forms. */
export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	const [rank, team] = await Promise.all([openPositions('rank', locals.user.id), openPositions('team', locals.user.id)]);

	return { positions: [...rank, ...team] };
};
