import { error } from '@sveltejs/kit';
import { allRareCategories, rareCategories } from '#lib/server/rareValues.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ params }) => {
	const categories = await rareCategories({ categoryId: Number(params.category) || 0 });

	if (categories.length === 0) error(404, 'Category not found');

	return { categories, nav: await allRareCategories(), search: '', title: categories[0].name };
};
