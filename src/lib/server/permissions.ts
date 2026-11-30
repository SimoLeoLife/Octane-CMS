import { db } from './database';

const TTL_MS = 30_000;
let cache: { at: number; values: Map<string, number | null> } | null = null;

/**
 * AtomCMS' website_permissions: a permission and the lowest rank that has it (min_rank). A missing key, or one without a
 * number, gives the default.
 */
export const hasPermission = async (rank: number | undefined, key: string, fallback = false): Promise<boolean> => {
	if (!cache || Date.now() - cache.at > TTL_MS) {
		const rows = await db().selectFrom('website_permissions').select(['permission', 'min_rank']).execute().catch(() => []);
		cache = { at: Date.now(), values: new Map(rows.map((row) => [row.permission, row.min_rank === null || row.min_rank === '' || Number.isNaN(Number(row.min_rank)) ? null : Number(row.min_rank)])) };
	}

	const minRank = cache.values.get(key);

	return minRank === undefined || minRank === null ? fallback : rank !== undefined && rank >= minRank;
};
