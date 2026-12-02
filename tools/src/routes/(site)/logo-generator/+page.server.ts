import { redirect } from '@sveltejs/kit';
import type { PageServerLoad } from './$types';

/** The logo creator moved into the housekeeping; old links and bookmarks land there. */
export const load: PageServerLoad = () => redirect(308, '/housekeeping/logo');
