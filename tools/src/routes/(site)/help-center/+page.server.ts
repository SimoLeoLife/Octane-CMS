import { redirect } from '@sveltejs/kit';
import { rules } from '#lib/server/community.ts';
import { canManage, categories, ticketList } from '#lib/server/tickets.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/help-center/rules');

	const viewer = { id: locals.user.id, rank: locals.user.rank };
	const [boxes, ruleCategories, mine, manage] = await Promise.all([categories(), rules(), ticketList(viewer, false, 5), canManage(viewer)]);

	return { boxes, ruleCategories, mine, manage };
};
