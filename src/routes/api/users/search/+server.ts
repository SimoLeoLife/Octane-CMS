import { error, json } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { db } from '#lib/server/database.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import type { RequestHandler } from './$types';

/** Name prefix search (username + look only, at most 8), LIKE wildcards escaped; for the pay window. */
export const GET: RequestHandler = async (event) => {
	if (!event.locals.user) error(401);
	if (!hit(`search:${ipBucket(clientIp(event))}`, 60, 60_000)) error(429);

	const query = (event.url.searchParams.get('q') ?? '').trim().slice(0, 50);

	if (query.length < 2) return json([]);

	const pattern = `${query.replace(/[\\%_]/g, (char) => `\\${char}`)}%`;
	const rows = await db().selectFrom('users').select(['username', 'look']).where('username', 'like', pattern).limit(8).execute();

	return json(rows);
};
