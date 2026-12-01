import { redirect } from '@sveltejs/kit';
import { leaderboards } from '#lib/server/community.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	return { boards: await leaderboards() };
};
