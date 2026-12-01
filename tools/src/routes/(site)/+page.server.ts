import { redirect } from '@sveltejs/kit';
import { tagsForArticles } from '#lib/server/articleTags.ts';
import { latestArticles } from '#lib/server/articles.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (locals.user) {
		redirect(303, '/user/me');
	}

	// Seven: a featured article and six more (a theme may show fewer).
	const articles = await latestArticles(7);
	const tags = await tagsForArticles(articles.map((article) => article.id));

	return { articles: articles.map((article) => ({ ...article, tags: tags.get(article.id) ?? [] })) };
};
