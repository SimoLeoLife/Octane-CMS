import { randomUUID } from 'node:crypto';
import { db } from '../database';
import { COLOR, type DesignSchedule, IMAGE, isLive } from '../designs';

/** The site designs (seasons and events) as the housekeeping edits them: Themes → Designs. */
export interface DesignRow {
	id: number;
	name: string;
	slug: string;
	description: string;
	accent: string;
	secondary: string;
	surface: string;
	surface_raised: string;
	surface_deep: string;
	background: string;
	logo: string;
	enabled: boolean;
	schedule: DesignSchedule;
	starts_on: string;
	ends_on: string;
	/** "YYYY-MM-DDTHH:MM" in the server's time, as a datetime-local field shows it; '' for none. */
	starts_at: string;
	ends_at: string;
	priority: number;
	offer_title: string;
	offer_text: string;
	/** Changes when the design is (re)published: players are asked again. */
	offer_key: string;
	/** Live right now (switched on and inside its dates). */
	live: boolean;
}

const pad = (value: number) => String(value).padStart(2, '0');
const localInput = (date: Date | null) =>
	date ? `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}` : '';

const SCHEDULES: DesignSchedule[] = ['manual', 'yearly', 'once'];
const scheduleOf = (value: string): DesignSchedule => (SCHEDULES as string[]).includes(value) ? (value as DesignSchedule) : 'yearly';

/** The designs of one theme, the highest priority first. */
export const listDesigns = async (theme: string, now = new Date()): Promise<DesignRow[]> =>
	(await db().selectFrom('octane_cms_theme_designs').selectAll().where('theme', '=', theme).orderBy('priority', 'desc').orderBy('id').limit(500).execute()).map((row) => ({
		id: row.id,
		name: row.name,
		slug: row.slug,
		description: row.description ?? '',
		accent: row.accent,
		secondary: row.secondary,
		surface: row.surface,
		surface_raised: row.surface_raised,
		surface_deep: row.surface_deep,
		background: row.background ?? '',
		logo: row.logo ?? '',
		enabled: row.enabled === 1,
		schedule: scheduleOf(row.schedule),
		starts_on: row.starts_on ?? '',
		ends_on: row.ends_on ?? '',
		starts_at: localInput(row.starts_at),
		ends_at: localInput(row.ends_at),
		priority: row.priority,
		offer_title: row.offer_title ?? '',
		offer_text: row.offer_text ?? '',
		offer_key: row.offer_key ?? '',
		live: isLive(row, now)
	}));

const DAY = /^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/;
const SLUG = /^[a-z0-9_-]{2,64}$/;
const LOCAL = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/;

export type DesignInput = Omit<DesignRow, 'id' | 'live' | 'offer_key'>;

/** The form as a design, or the field errors. Pictures are uploaded before this and arrive as their path. */
export const readDesign = (form: FormData, uploaded: { background?: string; logo?: string }): { values: DesignInput; errors: Record<string, string> } => {
	const text = (name: string) => String(form.get(name) ?? '').trim();
	const values: DesignInput = {
		name: text('name'),
		slug: text('slug').toLowerCase(),
		description: text('description'),
		accent: text('accent'),
		secondary: text('secondary'),
		surface: text('surface'),
		surface_raised: text('surface_raised'),
		surface_deep: text('surface_deep'),
		background: uploaded.background ?? text('background'),
		logo: uploaded.logo ?? text('logo'),
		enabled: form.has('enabled'),
		schedule: scheduleOf(text('schedule')),
		starts_on: text('starts_on'),
		ends_on: text('ends_on'),
		starts_at: text('starts_at'),
		ends_at: text('ends_at'),
		priority: Number(text('priority') || 0),
		offer_title: text('offer_title'),
		offer_text: text('offer_text')
	};
	const errors: Record<string, string> = {};

	if (values.name.length < 1 || values.name.length > 100) errors.name = 'Give the design a name (at most 100 characters).';
	if (!SLUG.test(values.slug)) errors.slug = 'Lower case letters, digits, - or _ (2 to 64), like christmas or my_event.';
	if (values.description.length > 255) errors.description = 'At most 255 characters.';
	for (const key of ['accent', 'secondary', 'surface', 'surface_raised', 'surface_deep'] as const) {
		if (!COLOR.test(values[key])) errors[key] = 'Choose a colour.';
	}
	for (const key of ['background', 'logo'] as const) {
		if (values[key] && (values[key].length > 255 || !IMAGE.test(values[key]))) errors[key] = 'An address (https://...) or a path on this site.';
	}
	if (!Number.isInteger(values.priority) || values.priority < -1000 || values.priority > 1000) errors.priority = 'A whole number from -1000 to 1000.';
	if (values.schedule === 'yearly') {
		if (values.starts_on && !DAY.test(values.starts_on)) errors.starts_on = 'Month and day, like 12-01.';
		if (values.ends_on && !DAY.test(values.ends_on)) errors.ends_on = 'Month and day, like 12-26.';
	}
	if (values.schedule === 'once') {
		if (!values.starts_at && !values.ends_at) errors.starts_at = 'Give a start, an end or both.';
		if (values.starts_at && !LOCAL.test(values.starts_at)) errors.starts_at = 'A date and time.';
		if (values.ends_at && !LOCAL.test(values.ends_at)) errors.ends_at = 'A date and time.';
		if (!errors.starts_at && !errors.ends_at && values.starts_at && values.ends_at && values.ends_at <= values.starts_at) errors.ends_at = 'The end must come after the start.';
	}
	if (values.offer_title.length > 100) errors.offer_title = 'At most 100 characters.';
	if (values.offer_text.length > 500) errors.offer_text = 'At most 500 characters.';

	return { values, errors };
};

/** "YYYY-MM-DDTHH:MM" read as the server's local time. */
const localDate = (value: string) => (value ? new Date(value) : null);

const columns = (values: DesignInput) => ({
	name: values.name,
	slug: values.slug,
	description: values.description || null,
	accent: values.accent.toLowerCase(),
	secondary: values.secondary.toLowerCase(),
	surface: values.surface.toLowerCase(),
	surface_raised: values.surface_raised.toLowerCase(),
	surface_deep: values.surface_deep.toLowerCase(),
	background: values.background || null,
	logo: values.logo || null,
	enabled: values.enabled ? 1 : 0,
	schedule: values.schedule,
	// The other schedule's dates are kept: switching back finds them again.
	starts_on: values.starts_on || null,
	ends_on: values.ends_on || null,
	starts_at: localDate(values.starts_at),
	ends_at: localDate(values.ends_at),
	priority: values.priority,
	offer_title: values.offer_title || null,
	offer_text: values.offer_text || null,
	updated_at: new Date()
});

/**
 * Saves a design for `theme` (* = every theme; moved there when it was another), new when id is null, and returns its id; a key another design has fails with 'taken'.
 * Switching it on, or changing when it applies, publishes it anew: players who said no are asked again.
 */
export const saveDesign = async (id: number | null, values: DesignInput, theme: string): Promise<number | 'taken'> => {
	const other = await db().selectFrom('octane_cms_theme_designs').select('id').where('slug', '=', values.slug).executeTakeFirst();
	if (other && other.id !== id) return 'taken';

	if (id === null) {
		const result = await db()
			.insertInto('octane_cms_theme_designs')
			.values({ ...columns(values), theme, offer_key: randomUUID(), created_at: new Date() })
			.executeTakeFirstOrThrow();
		return Number(result.insertId);
	}

	const before = await db().selectFrom('octane_cms_theme_designs').selectAll().where('id', '=', id).executeTakeFirst();
	const next = columns(values);
	const time = (date: Date | null | undefined) => date?.getTime() ?? null;
	const republished =
		!before ||
		(before.enabled !== 1 && next.enabled === 1) ||
		before.schedule !== next.schedule ||
		before.starts_on !== next.starts_on ||
		before.ends_on !== next.ends_on ||
		time(before.starts_at) !== time(next.starts_at) ||
		time(before.ends_at) !== time(next.ends_at);

	await db()
		.updateTable('octane_cms_theme_designs')
		.set({ ...next, theme, ...(republished ? { offer_key: randomUUID() } : {}) })
		.where('id', '=', id)
		.execute();
	return id;
};

export const deleteDesign = (id: number) => db().deleteFrom('octane_cms_theme_designs').where('id', '=', id).execute();
