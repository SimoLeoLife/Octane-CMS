import { pageNumber } from '#lib/server/community.ts';
import { roomGallery } from '#lib/server/communityGallery.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => await roomGallery(pageNumber(url.searchParams.get('page')));
