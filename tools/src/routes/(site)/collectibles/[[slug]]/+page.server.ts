import { error } from '@sveltejs/kit';
import { COLLECTIBLES_PAGES } from '#lib/collectibles.ts';
import type { PageServerLoad } from './$types';

/** /collectibles is the Collectors Guild, /collectibles/items the collectible items; anything else is a 404. */
export const load: PageServerLoad = ({ params }) => {
	if (params.slug === 'guild' || (params.slug !== undefined && !Object.hasOwn(COLLECTIBLES_PAGES, params.slug))) error(404, 'Page not found');

	return { slug: params.slug ?? 'guild' };
};
