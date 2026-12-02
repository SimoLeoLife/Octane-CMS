import { json } from '@sveltejs/kit';
import { onlineCount } from '#lib/server/users.ts';
import type { RequestHandler } from './$types';

/** { data: { onlineCount } }, as AtomCMS' api.online-count. */
export const GET: RequestHandler = async () => json({ data: { onlineCount: await onlineCount() } }, { headers: { 'cache-control': 'public, max-age=15' } });
