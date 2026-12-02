import { sql } from 'kysely';
import { db } from '../database';

/** The changelog as the housekeeping keeps it: Community → Changelog. */
export const ENTRY_TYPES = ['new', 'feature', 'improvement', 'fix', 'change', 'security', 'design', 'accessibility', 'performance', 'polish'] as const;
export const STATUSES = ['stable', 'rc', 'beta', 'hotfix', 'development'] as const;

export interface EntryInput {
	type: string;
	title: string;
	body: string;
}

export interface ReleaseInput {
	version: string;
	title: string;
	summary: string;
	area: string;
	status: string;
	/** YYYY-MM-DD */
	released_on: string;
	published: boolean;
	entries: EntryInput[];
}

const day = (value: Date) => `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;

export const listReleases = async () =>
	(
		await sql<{ id: number; version: string; title: string; area: string; status: string; released_on: Date; published: number; entries: number }>`
			SELECT r.id, r.version, r.title, r.area, r.status, r.released_on, r.published, (SELECT COUNT(*) FROM octane_cms_changelog_entries e WHERE e.release_id = r.id) AS entries
			FROM octane_cms_changelog_releases r ORDER BY r.released_on DESC, r.id DESC LIMIT 1000`.execute(db())
	).rows.map((row) => ({ ...row, released_on: day(new Date(row.released_on)), published: row.published === 1, entries: Number(row.entries) }));

export const releaseForEdit = async (id: number): Promise<(ReleaseInput & { id: number }) | null> => {
	const row = await db().selectFrom('octane_cms_changelog_releases').selectAll().where('id', '=', id).executeTakeFirst();
	if (!row) return null;
	const entries = await db().selectFrom('octane_cms_changelog_entries').select(['type', 'title', 'body']).where('release_id', '=', id).orderBy('position').orderBy('id').execute();
	return {
		id: row.id,
		version: row.version,
		title: row.title,
		summary: row.summary ?? '',
		area: row.area,
		status: row.status,
		released_on: day(new Date(row.released_on)),
		published: row.published === 1,
		entries: entries.map((entry) => ({ type: entry.type, title: entry.title, body: entry.body ?? '' }))
	};
};

/** The areas used so far, for the form's suggestions. */
export const knownAreas = async () =>
	(await db().selectFrom('octane_cms_changelog_releases').select('area').distinct().orderBy('area').limit(200).execute()).map((row) => row.area);

const KEY = /^[a-z0-9-]{2,30}$/;

/** The form as a release (entries as entry_type[], entry_title[], entry_body[] in order), or the field errors. */
export const readRelease = (form: FormData): { values: ReleaseInput; errors: Record<string, string> } => {
	const text = (name: string) => String(form.get(name) ?? '').trim();
	const types = form.getAll('entry_type').map((value) => String(value).trim().toLowerCase());
	const titles = form.getAll('entry_title').map((value) => String(value).trim());
	const bodies = form.getAll('entry_body').map((value) => String(value).trim());
	const entries = titles.map((title, index) => ({ type: types[index] || 'feature', title, body: bodies[index] ?? '' })).filter((entry) => entry.title || entry.body);

	const values: ReleaseInput = {
		version: text('version'),
		title: text('title'),
		summary: text('summary'),
		area: text('area') || 'Website',
		status: text('status').toLowerCase() || 'stable',
		released_on: text('released_on'),
		published: form.has('published'),
		entries
	};
	const errors: Record<string, string> = {};

	if (!/^[A-Za-z0-9._+-]{1,40}$/.test(values.version)) errors.version = 'Letters, digits, dots and dashes (at most 40), like v1.4.0.';
	if (values.title.length < 1 || values.title.length > 150) errors.title = 'Give the release a title (at most 150 characters).';
	if (values.summary.length > 1000) errors.summary = 'At most 1000 characters.';
	if (values.area.length > 60) errors.area = 'At most 60 characters.';
	if (!KEY.test(values.status)) errors.status = 'Lower case letters, digits or dashes, like stable or beta.';
	if (!/^\d{4}-\d{2}-\d{2}$/.test(values.released_on) || Number.isNaN(new Date(values.released_on).getTime())) errors.released_on = 'Choose a date.';
	if (entries.length > 100) errors.entries = 'At most 100 changes per release.';
	entries.forEach((entry, index) => {
		if (!KEY.test(entry.type)) errors.entries = `Change ${index + 1}: the type is lower case letters, digits or dashes.`;
		else if (entry.title.length < 1 || entry.title.length > 150) errors.entries = `Change ${index + 1}: give it a title (at most 150 characters).`;
		else if (entry.body.length > 2000) errors.entries = `Change ${index + 1}: the description is at most 2000 characters.`;
	});

	return { values, errors };
};

/** Saves a release with its changes (all replaced), in one transaction; 'taken' when another release has the version. */
export const saveRelease = async (id: number | null, values: ReleaseInput): Promise<number | 'taken'> => {
	const other = await db().selectFrom('octane_cms_changelog_releases').select('id').where('version', '=', values.version).executeTakeFirst();
	if (other && other.id !== id) return 'taken';

	return db()
		.transaction()
		.execute(async (trx) => {
			const columns = {
				version: values.version,
				title: values.title,
				summary: values.summary || null,
				area: values.area,
				status: values.status,
				released_on: new Date(`${values.released_on}T12:00:00`),
				published: values.published ? 1 : 0,
				updated_at: new Date()
			};
			let releaseId = id;
			if (releaseId === null) {
				const result = await trx.insertInto('octane_cms_changelog_releases').values({ ...columns, created_at: new Date() }).executeTakeFirstOrThrow();
				releaseId = Number(result.insertId);
			} else {
				await trx.updateTable('octane_cms_changelog_releases').set(columns).where('id', '=', releaseId).execute();
				await trx.deleteFrom('octane_cms_changelog_entries').where('release_id', '=', releaseId).execute();
			}
			if (values.entries.length) {
				await trx
					.insertInto('octane_cms_changelog_entries')
					.values(values.entries.map((entry, position) => ({ release_id: releaseId!, type: entry.type, title: entry.title, body: entry.body || null, position })))
					.execute();
			}
			return releaseId;
		});
};

export const deleteRelease = (id: number) =>
	db()
		.transaction()
		.execute(async (trx) => {
			await trx.deleteFrom('octane_cms_changelog_entries').where('release_id', '=', id).execute();
			await trx.deleteFrom('octane_cms_changelog_releases').where('id', '=', id).execute();
		});
