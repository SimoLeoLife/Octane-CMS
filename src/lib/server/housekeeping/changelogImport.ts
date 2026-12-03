import { sql } from 'kysely';
import { db } from '../database';
import { saveRelease } from './changelog';

/**
 * Bringing an old AtomCMS site's changelog over: its versions (version, codename, summary, category, status,
 * release_date) and their entries (type, title, description). The tables are found by their columns, so their exact
 * names do not matter; versions that already exist here are skipped, so the import can run again safely.
 */
export interface OldChangelog {
	versions: { table: string; columns: string[]; count: number };
	entries: { table: string; link: string; columns: string[]; count: number } | null;
}

const NAME = /^[A-Za-z0-9_]{1,64}$/;

export const findOldChangelog = async (): Promise<OldChangelog | null> => {
	const rows = await sql<{ table_name: string; column_name: string }>`
		SELECT table_name AS table_name, column_name AS column_name FROM information_schema.columns
		WHERE table_schema = DATABASE() AND table_name NOT LIKE 'octane_cms_%'`
		.execute(db())
		.then((result) => result.rows)
		.catch(() => []);

	const tables = new Map<string, string[]>();
	for (const row of rows) {
		if (!NAME.test(row.table_name)) continue;
		tables.set(row.table_name, [...(tables.get(row.table_name) ?? []), row.column_name.toLowerCase()]);
	}

	const versions = [...tables].find(([, columns]) => columns.includes('version') && columns.includes('release_date'));
	if (!versions) return null;

	// The entries: type, title and description, with a column pointing at the version (..._version_id or version_id).
	const entries = [...tables]
		.map(([table, columns]) => ({ table, columns, link: columns.find((column) => /(^|_)version_id$/.test(column)) }))
		.find((each) => each.link && each.columns.includes('type') && each.columns.includes('title') && each.columns.includes('description'));

	const count = async (table: string) => Number((await sql<{ n: number }>`SELECT COUNT(*) AS n FROM ${sql.table(table)}`.execute(db())).rows[0]?.n ?? 0);

	return {
		versions: { table: versions[0], columns: versions[1], count: await count(versions[0]) },
		entries: entries ? { table: entries.table, link: entries.link!, columns: entries.columns, count: await count(entries.table) } : null
	};
};

/** The old site's area keys as names (its own labels, in English); others are kept with a capital. */
const AREAS: Record<string, string> = {
	dashboard: 'Dashboard',
	website: 'Website',
	prime: 'Highlights',
	shop: 'Shop',
	community: 'Community',
	'help-center': 'Help center',
	news: 'News',
	bugfix: 'Bug fixes',
	security: 'Security',
	quality: 'Quality'
};

const areaName = (value: unknown) => {
	const key = String(value ?? '').trim();
	if (!key) return 'Website';
	return (AREAS[key.toLowerCase()] ?? key.charAt(0).toUpperCase() + key.slice(1)).slice(0, 60);
};
const key = (value: unknown, fallback: string) =>
	String(value ?? '')
		.trim()
		.toLowerCase()
		.replace(/[^a-z0-9-]+/g, '-')
		.replace(/^-+|-+$/g, '')
		.slice(0, 30) || fallback;
const text = (value: unknown, max: number) => String(value ?? '').trim().slice(0, max);
const date = (value: unknown) => {
	const parsed = value instanceof Date ? value : new Date(String(value ?? ''));
	if (Number.isNaN(parsed.getTime())) return null;
	return `${parsed.getFullYear()}-${String(parsed.getMonth() + 1).padStart(2, '0')}-${String(parsed.getDate()).padStart(2, '0')}`;
};

export const importOldChangelog = async (): Promise<{ imported: number; skipped: number; changes: number }> => {
	const old = await findOldChangelog();
	if (!old) return { imported: 0, skipped: 0, changes: 0 };

	const versions = (await sql<Record<string, unknown>>`SELECT * FROM ${sql.table(old.versions.table)}`.execute(db())).rows;
	const entries = old.entries ? (await sql<Record<string, unknown>>`SELECT * FROM ${sql.table(old.entries.table)}`.execute(db())).rows : [];
	const order = old.entries?.columns.find((column) => ['position', 'sort_order', 'sort', 'order'].includes(column)) ?? 'id';
	// Was a version public on the old site? Its own flag when it has one, else yes.
	const flag = old.versions.columns.find((column) => ['is_published', 'published', 'is_public', 'visible'].includes(column));

	const existing = new Set((await db().selectFrom('octane_cms_changelog_releases').select('version').execute()).map((row) => row.version));
	let imported = 0;
	let skipped = 0;
	let changes = 0;

	for (const row of versions) {
		const version = text(row.version, 40);
		const released = date(row.release_date) ?? date(row.created_at);
		if (!version || !released || existing.has(version)) {
			skipped++;
			continue;
		}
		const own = entries
			.filter((entry) => String(entry[old.entries!.link]) === String(row.id))
			.sort((a, b) => Number(a[order] ?? 0) - Number(b[order] ?? 0) || Number(a.id ?? 0) - Number(b.id ?? 0))
			.map((entry) => ({ type: key(entry.type, 'feature'), title: text(entry.title, 150), body: text(entry.description, 2000) }))
			.filter((entry) => entry.title)
			.slice(0, 100);

		const saved = await saveRelease(null, {
			version,
			title: text(row.codename, 150) || version,
			summary: text(row.summary, 1000),
			area: areaName(row.category),
			status: key(row.status, 'stable'),
			released_on: released,
			published: flag ? Number(row[flag]) === 1 || row[flag] === true : true,
			entries: own
		});
		if (saved === 'taken') {
			skipped++;
			continue;
		}
		existing.add(version);
		imported++;
		changes += own.length;
	}

	return { imported, skipped, changes };
};
