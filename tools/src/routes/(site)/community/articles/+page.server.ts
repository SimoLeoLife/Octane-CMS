import { allArticleTags } from '#lib/server/articleTags.ts';
import { articlePage, pageNumber } from '#lib/server/community.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const search = (url.searchParams.get('search') ?? '').trim().slice(0, 100);

	const tags = await allArticleTags();
	const tag = tags.find((each) => String(each.id) === url.searchParams.get('tag')) ?? null;

	return { ...(await articlePage(pageNumber(url.searchParams.get('page')), search, 8, tag?.id ?? null)), search, tags, tag };
};
