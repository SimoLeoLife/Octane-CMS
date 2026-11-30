import { db } from './database';

const TTL_MS = 30_000;

let cache: { at: number; values: Map<string, string> } | null = null;

/**
 * website_settings, the same key/value table AtomCMS uses (rcon_ip, rcon_port, hotel_name, theme, ...). Kept for 30
 * seconds, so a change in the AtomCMS housekeeping reaches this site within half a minute.
 */
export const settings = async (): Promise<Map<string, string>> => {
	if (cache && Date.now() - cache.at < TTL_MS) {
		return cache.values;
	}

	const rows = await db().selectFrom('website_settings').select(['key', 'value']).execute();
	cache = { at: Date.now(), values: new Map(rows.map((row) => [row.key, row.value ?? ''])) };

	return cache.values;
};

export const setting = async (key: string, fallback = ''): Promise<string> => (await settings()).get(key) ?? fallback;

/** A setting read as a flag the way AtomCMS stores them ("1"/"0", "true"/"false"). */
export const settingEnabled = async (key: string): Promise<boolean> => isTruthy(await setting(key));

export const isTruthy = (value: string | undefined | null): boolean =>
	['1', 'true', 'on', 'yes'].includes(String(value ?? '').trim().toLowerCase());

/** For tests and after a write. */
export const forgetSettings = (): void => {
	cache = null;
};
