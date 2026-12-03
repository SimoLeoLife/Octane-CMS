import { handleArticleForm } from '#lib/server/housekeeping/articleForm.ts';
import { allArticleTags } from '#lib/server/articleTags.ts';
import { articleCategoryOptions } from '#lib/server/articleCategories.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => {
	const [tags, categories] = await Promise.all([allArticleTags(), articleCategoryOptions()]);
	return { tags, categories };
};

export const actions: Actions = { default: (event) => handleArticleForm(event) };
