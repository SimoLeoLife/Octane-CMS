import { db } from './database';

/** Players in the hotel right now (users.online = '1', as AtomCMS counts them). */
let onlineCache: { at: number; value: Promise<number> } | null = null;

/**
 * Players online, as every page shows it: counted at most every 15 seconds and shared by all requests in between, so
 * reloading pages (or a script doing it) never turns into a database count per request.
 */
export const onlineCount = (): Promise<number> => {
	if (onlineCache && Date.now() - onlineCache.at < 15_000) return onlineCache.value;

	const value = db()
		.selectFrom('users')
		.select((eb) => eb.fn.countAll<number>().as('count'))
		.where('online', '=', '1')
		.executeTakeFirst()
		.then((row) => Number(row?.count ?? 0));
	onlineCache = { at: Date.now(), value };
	// A failed count is not kept: the next request asks again.
	value.catch(() => (onlineCache = null));
	return value;
};
