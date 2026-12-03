import { json } from '@sveltejs/kit';
import { sql } from 'kysely';
import { db } from '#lib/server/database.ts';
import type { RequestHandler } from './$types';

let cache: { at: number; rows: { username: string; motto: string; look: string }[] } | null = null;

/** Public fields only (username, motto, look), sorted by name, at most 200; kept 30 seconds (AtomCMS api.online-users). */
export const GET: RequestHandler = async () => {
	if (!cache || Date.now() - cache.at > 30_000) {
		// Players who chose "hide online" in the hotel (users_settings.hide_online) are left out.
		const rows = await db()
			.selectFrom('users as u')
			.leftJoin('users_settings as s', 's.user_id', 'u.id')
			.select(['u.username', 'u.motto', 'u.look'])
			.where('u.online', '=', '1')
			.where(sql<boolean>`COALESCE(s.hide_online, '0') <> '1'`)
			.limit(200)
			.execute()
			// An emulator without the hide_online column: everyone online.
			.catch(() => db().selectFrom('users').select(['username', 'motto', 'look']).where('online', '=', '1').limit(200).execute());
		cache = { at: Date.now(), rows: rows.sort((a, b) => a.username.localeCompare(b.username, undefined, { numeric: true, sensitivity: 'base' })) };
	}

	return json({ data: cache.rows });
};
