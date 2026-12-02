import { json } from '@sveltejs/kit';
import { db } from '#lib/server/database.ts';
import type { RequestHandler } from './$types';

let cache: { at: number; rows: { username: string; motto: string; look: string }[] } | null = null;

/** Public fields only (username, motto, look), sorted by name, at most 200; kept 30 seconds (AtomCMS api.online-users). */
export const GET: RequestHandler = async () => {
	if (!cache || Date.now() - cache.at > 30_000) {
		const rows = await db().selectFrom('users').select(['username', 'motto', 'look']).where('online', '=', '1').limit(200).execute();
		cache = { at: Date.now(), rows: rows.sort((a, b) => a.username.localeCompare(b.username, undefined, { numeric: true, sensitivity: 'base' })) };
	}

	return json({ data: cache.rows });
};
