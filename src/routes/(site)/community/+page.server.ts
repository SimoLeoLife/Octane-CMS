import { openPositions } from '#lib/server/applications.ts';
import { articlePage, photoPage } from '#lib/server/community.ts';
import { busyRooms, hotelOverview, searchCommunity, topAchievers } from '#lib/server/communityHub.ts';
import { onlineFriends } from '#lib/server/me.ts';
import { popularTags } from '#lib/server/userTags.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals, url }) => {
	const [search, news, rooms, top, tags, friends, rank, team, overview, photos] = await Promise.all([
		searchCommunity(url.searchParams.get('q') ?? ''),
		articlePage(1, '', 4),
		busyRooms(5),
		topAchievers(),
		popularTags(15),
		locals.user ? onlineFriends(locals.user.id, 8) : Promise.resolve([]),
		locals.user ? openPositions('rank', null) : Promise.resolve([]),
		locals.user ? openPositions('team', null) : Promise.resolve([]),
		hotelOverview(),
		photoPage(1, 4)
	]);

	return { search, query: (url.searchParams.get('q') ?? '').slice(0, 50), news: news.articles, rooms, top, tags, friends, vacancies: rank.length + team.length, overview, photos: photos.photos };
};
