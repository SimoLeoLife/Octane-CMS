import { error } from '@sveltejs/kit';
import { PLAYING_PAGES } from '#lib/playing.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = ({ params }) => {
	if (!Object.hasOwn(PLAYING_PAGES, params.slug)) error(404, 'Page not found');

	return { slug: params.slug };
};
