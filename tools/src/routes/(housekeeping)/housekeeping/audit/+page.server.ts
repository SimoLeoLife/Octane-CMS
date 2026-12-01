import { db } from '#lib/server/database.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const page = Math.max(1, Number(url.searchParams.get('page')) || 1);
	const rows = await db().selectFrom('octane_cms_audit').selectAll().orderBy('id', 'desc').limit(50).offset((page - 1) * 50).execute();

	return { page, entries: rows.map((row) => ({ ...row, created_at: new Date(row.created_at).toISOString() })) };
};
