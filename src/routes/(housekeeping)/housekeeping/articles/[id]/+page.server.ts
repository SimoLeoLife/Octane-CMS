import { error } from '@sveltejs/kit';
import { articleCategoryOptions } from '#lib/server/articleCategories.ts';
import { allArticleTags, tagsForArticles } from '#lib/server/articleTags.ts';
import { articleForEdit } from '#lib/server/housekeeping/articles.ts';
import { handleArticleForm } from '#lib/server/housekeeping/articleForm.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ params, url }) => {
	const article = await articleForEdit(Number(params.id) || 0);

	if (!article) error(404, 'Article not found');

	const [tags, chosen, categories] = await Promise.all([allArticleTags(), tagsForArticles([article.id]), articleCategoryOptions()]);

	return {
		article: { ...article, can_comment: article.can_comment === 1, deleted: article.deleted_at !== null, deleted_at: undefined, tags: (chosen.get(article.id) ?? []).map((tag) => tag.id) },
		tags,
		categories,
		saved: url.searchParams.has('saved')
	};
};

export const actions: Actions = { default: (event) => handleArticleForm(event, Number(event.params.id) || 0) };
