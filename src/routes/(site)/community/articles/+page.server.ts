import { allArticleCategories } from '#lib/server/articleCategories.ts';
import { allArticleTags } from '#lib/server/articleTags.ts';
import { type ArticleSort, articlePage, newsroomOverview, pageNumber } from '#lib/server/community.ts';
import type { PageServerLoad } from './$types';

const SORTS: ArticleSort[] = ['latest', 'popular', 'comments'];

export const load: PageServerLoad = async ({ url }) => {
	const search = (url.searchParams.get('search') ?? '').trim().slice(0, 100);

	const [tags, overview, categories] = await Promise.all([allArticleTags(), newsroomOverview(), allArticleCategories()]);
	const tag = tags.find((each) => String(each.id) === url.searchParams.get('tag')) ?? null;
	// Only a known author or sort is used: anything else means "all" and "newest first".
	const author = overview.authors.find((name) => name === url.searchParams.get('author')) ?? null;
	const category = categories.find((each) => each.slug === url.searchParams.get('category')) ?? null;
	const sort = SORTS.find((each) => each === url.searchParams.get('sort')) ?? 'latest';

	return {
		...(await articlePage(pageNumber(url.searchParams.get('page')), search, 8, tag?.id ?? null, { author, sort, categoryId: category?.id ?? null })),
		search,
		tags,
		tag,
		categories,
		category,
		author,
		sort,
		overview
	};
};
