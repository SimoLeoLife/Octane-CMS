import { redirect } from '@sveltejs/kit';
import { openPositions } from '#lib/server/applications.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	return { kind: 'rank' as const, positions: await openPositions('rank', locals.user.id) };
};
