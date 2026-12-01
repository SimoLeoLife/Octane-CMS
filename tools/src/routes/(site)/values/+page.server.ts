import { allRareCategories, rareCategories } from '#lib/server/rareValues.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const search = (url.searchParams.get('search') ?? '').trim().slice(0, 100);

	return { categories: await rareCategories({ search: search || undefined }), nav: await allRareCategories(), search, title: null };
};
