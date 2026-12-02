import { json } from '@sveltejs/kit';
import { hotelNews } from '#lib/server/news.ts';
import type { RequestHandler } from './$types';

/** The hotel news for a login screen (simple-theme, or the Octane client's login.news.url): `{ news: [...] }`. */
export const GET: RequestHandler = async ({ locals }) =>
	json({ news: await hotelNews(locals.locale) }, { headers: { 'cache-control': 'public, max-age=60', vary: 'cookie' } });
