import { sql } from 'kysely';
import { db } from './database';
import { memo } from './memo';

/**
 * The changelog: releases (version, title, summary, area, status, date) with their changes, kept in the housekeeping
 * (Community → Changelog). Only published releases are public.
 */
export interface ChangelogEntry {
	type: string;
	title: string;
	body: string;
}

export interface ChangelogRelease {
	id: number;
	version: string;
	title: string;
	summary: string;
	area: string;
	areaSlug: string;
	status: string;
	/** YYYY-MM-DD */
	releasedOn: string;
	entries: ChangelogEntry[];
}

/** An area's name as a filter value: "Help center" → help-center. */
export const areaSlug = (name: string): string =>
	name
		.normalize('NFKD')
		.replace(/[̀-ͯ]/g, '')
		.toLowerCase()
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '') || 'general';

const day = (value: Date | string) => (value instanceof Date ? `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}` : String(value).slice(0, 10));

/** The counts beside the list: releases, areas and changes per type (published only); kept a minute. */
export const changelogOverview = () =>
	memo('changelog-overview', 60_000, async () => {
		const [areas, types, current] = await Promise.all([
			sql<{ area: string; n: number }>`SELECT area, COUNT(*) AS n FROM octane_cms_changelog_releases WHERE published = 1 GROUP BY area ORDER BY area`
				.execute(db())
				.then((result) => result.rows)
				.catch(() => []),
			sql<{ type: string; n: number }>`
				SELECT e.type, COUNT(*) AS n FROM octane_cms_changelog_entries e INNER JOIN octane_cms_changelog_releases r ON r.id = e.release_id AND r.published = 1
				GROUP BY e.type ORDER BY e.type`
				.execute(db())
				.then((result) => result.rows)
				.catch(() => []),
			db().selectFrom('octane_cms_changelog_releases').select('id').where('published', '=', 1).orderBy('released_on', 'desc').orderBy('id', 'desc').executeTakeFirst().catch(() => undefined)
		]);
		const areaList = areas.map((row) => ({ name: row.area, slug: areaSlug(row.area), count: Number(row.n) }));
		const typeList = types.map((row) => ({ type: row.type, count: Number(row.n) }));
		return {
			releases: areaList.reduce((sum, area) => sum + area.count, 0),
			changes: typeList.reduce((sum, type) => sum + type.count, 0),
			areas: areaList,
			types: typeList,
			/** The newest published release ("current public version"). */
			currentId: current?.id ?? null
		};
	});

export interface ChangelogFilter {
	search: string;
	/** An area slug, or null for all. */
	area: string | null;
	/** A change type, or null for all: then only those changes are listed. */
	type: string | null;
	page: number;
}

/** A page of published releases (newest first) with their changes, for the filter. */
export const changelogPage = async (filter: ChangelogFilter, areaNames: { name: string; slug: string }[], perPage = 10) => {
	let query = db().selectFrom('octane_cms_changelog_releases as r').where('r.published', '=', 1);

	const area = filter.area ? areaNames.find((each) => each.slug === filter.area) : null;
	if (area) query = query.where('r.area', '=', area.name);
	if (filter.type) {
		const type = filter.type;
		query = query.where('r.id', 'in', db().selectFrom('octane_cms_changelog_entries').select('release_id').where('type', '=', type));
	}
	if (filter.search) {
		const like = `%${filter.search.replace(/[\\%_]/g, (char) => `\\${char}`)}%`;
		query = query.where((eb) =>
			eb.or([
				eb('r.version', 'like', like),
				eb('r.title', 'like', like),
				eb('r.summary', 'like', like),
				eb('r.id', 'in', db().selectFrom('octane_cms_changelog_entries').select('release_id').where((inner) => inner.or([inner('title', 'like', like), inner('body', 'like', like)])))
			])
		);
	}

	const total = Number((await query.select((eb) => eb.fn.countAll<number>().as('n')).executeTakeFirst())?.n ?? 0);
	const pages = Math.max(1, Math.ceil(total / perPage));
	const page = Math.min(Math.max(1, filter.page), pages);
	const rows = await query
		.select(['r.id', 'r.version', 'r.title', 'r.summary', 'r.area', 'r.status', 'r.released_on'])
		.orderBy('r.released_on', 'desc')
		.orderBy('r.id', 'desc')
		.limit(perPage)
		.offset((page - 1) * perPage)
		.execute();

	let entryQuery = db().selectFrom('octane_cms_changelog_entries').select(['release_id', 'type', 'title', 'body']).orderBy('position').orderBy('id');
	if (filter.type) entryQuery = entryQuery.where('type', '=', filter.type);
	const entries = rows.length ? await entryQuery.where('release_id', 'in', rows.map((row) => row.id)).execute() : [];

	return {
		releases: rows.map(
			(row): ChangelogRelease => ({
				id: row.id,
				version: row.version,
				title: row.title,
				summary: row.summary ?? '',
				area: row.area,
				areaSlug: areaSlug(row.area),
				status: row.status,
				releasedOn: day(row.released_on),
				entries: entries.filter((entry) => entry.release_id === row.id).map((entry) => ({ type: entry.type, title: entry.title, body: entry.body ?? '' }))
			})
		),
		total,
		page,
		pages
	};
};

/** The newest published release, with its summary (the "current version" card). */
export const currentRelease = async (id: number | null) => {
	if (id === null) return null;
	const row = await db().selectFrom('octane_cms_changelog_releases').select(['version', 'title', 'summary', 'status', 'released_on']).where('id', '=', id).executeTakeFirst();
	return row ? { id, version: row.version, title: row.title, summary: row.summary ?? '', status: row.status, releasedOn: day(row.released_on) } : null;
};
