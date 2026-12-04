import { redirect } from '@sveltejs/kit';
import { tagsForArticles } from '#lib/server/articleTags.ts';
import { latestArticles } from '#lib/server/articles.ts';
import { photoPage } from '#lib/server/community.ts';
import { busyRooms, hotelOverview } from '#lib/server/communityHub.ts';
import type { PageServerLoad } from './$types';
import { playerHome } from '#lib/server/themeSettings.ts';

export const load: PageServerLoad = async ({ locals }) => {
	if (locals.user) {
		redirect(303, playerHome());
	}

	// Seven: a featured article and six more (a theme may show fewer).
	const [articles, overview, photos, rooms] = await Promise.all([
		latestArticles(7),
		hotelOverview(),
		// For themes with a front page gallery and "busy rooms" (cached; an emulator without the tables shows none).
		photoPage(1, 3).then((page) => page.photos).catch(() => []),
		busyRooms(3).catch(() => [])
	]);
	const tags = await tagsForArticles(articles.map((article) => article.id));

	return { articles: articles.map((article) => ({ ...article, tags: tags.get(article.id) ?? [] })), overview, photos, rooms };
};
