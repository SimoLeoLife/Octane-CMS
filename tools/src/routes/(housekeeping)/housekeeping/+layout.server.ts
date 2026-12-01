import { db } from '#lib/server/database.ts';
import { allowedSections } from '#lib/server/housekeeping/access.ts';
import type { LayoutServerLoad } from './$types';

/** The hook already checked access for this page; this only tells the menu which sections to show. */
export const load: LayoutServerLoad = async ({ locals, setHeaders }) => {
	setHeaders({ 'cache-control': 'no-store' });

	const [sections, rank] = await Promise.all([
		allowedSections(locals.user),
		locals.user ? db().selectFrom('permissions').select('rank_name').where('id', '=', locals.user.rank).executeTakeFirst() : Promise.resolve(undefined)
	]);

	return { sections, rankName: rank?.rank_name ?? null };
};
