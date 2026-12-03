import { changelogOverview, changelogPage, currentRelease } from '#lib/server/changelog.ts';
import { error } from '@sveltejs/kit';
import { pageNumber } from '#lib/server/community.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { PageServerLoad } from './$types';

/** The public changelog (housekeeping: Community → Changelog): ?q= search, ?category= area, ?type= change type, ?page=. */
export const load: PageServerLoad = async ({ url }) => {
	// Each theme switches the changelog on or off (housekeeping: Theme settings → Changelog).
	if ((await themeValues())[themeName]?.changelog !== '1') error(404, 'Not found');

	const overview = await changelogOverview();
	const search = (url.searchParams.get('q') ?? '').trim().slice(0, 100);
	// Only an area or type that exists filters: anything else means "all".
	const area = overview.areas.find((each) => each.slug === url.searchParams.get('category'))?.slug ?? null;
	const type = overview.types.find((each) => each.type === url.searchParams.get('type'))?.type ?? null;

	const [list, current] = await Promise.all([changelogPage({ search, area, type, page: pageNumber(url.searchParams.get('page')) }, overview.areas), currentRelease(overview.currentId)]);

	return { ...list, overview, current, search, area, type };
};
