import { db } from './database';
import { memo } from './memo';

/** A site design (housekeeping: Themes → Designs) as a theme gets it. */
export interface SiteDesign {
	id: number;
	name: string;
	slug: string;
	description: string;
	accent: string;
	secondary: string;
	surface: string;
	surfaceRaised: string;
	surfaceDeep: string;
	background: string | null;
	logo: string | null;
	/** A message for the dashboard while the design is live (both empty: none). */
	offerTitle: string;
	offerText: string;
	/** Changes when the design is saved: a dismissed message comes back after a change. */
	version: string;
}

export type DesignSchedule = 'manual' | 'yearly' | 'once';

/** Whether today (MM-DD) is inside a yearly window; one that ends before it starts runs past New Year. */
export const inWindow = (today: string, from: string | null, until: string | null): boolean => {
	if (!from && !until) return true;
	const start = from ?? '01-01';
	const end = until ?? '12-31';
	return start <= end ? today >= start && today <= end : today >= start || today <= end;
};

/**
 * Whether a design is live at `now`: it must be switched on (enabled); then manual designs are live, yearly ones on
 * the days of their window, and one-off ones between their start and end (to the minute; an open end runs on).
 */
export const isLive = (
	design: { enabled: number; schedule: string; starts_on: string | null; ends_on: string | null; starts_at: Date | null; ends_at: Date | null },
	now: Date
): boolean => {
	if (design.enabled !== 1) return false;
	if (design.schedule === 'manual') return true;
	if (design.schedule === 'once') {
		if (!design.starts_at && !design.ends_at) return false;
		return (!design.starts_at || design.starts_at <= now) && (!design.ends_at || now < design.ends_at);
	}
	const today = `${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
	return inWindow(today, design.starts_on, design.ends_on);
};

export const COLOR = /^#[0-9a-fA-F]{6}$/;
export const IMAGE = /^(https?:\/\/|\/)[^\s"'<>()\\]*$/;

/**
 * The design the site wears now: of the live designs the one with the highest priority (the newest on a tie); null
 * for none. Read at most once a minute, so a timed design starts within a minute.
 */
export const activeDesign = (now = new Date()): Promise<SiteDesign | null> =>
	memo(`site-design:${Math.floor(now.getTime() / 60_000)}`, 60_000, async () => {
		const rows = await db()
			.selectFrom('website_theme_designs')
			.selectAll()
			.where('enabled', '=', 1)
			.orderBy('priority', 'desc')
			.orderBy('id', 'desc')
			.execute()
			.catch(() => []);
		const row = rows.find((design) => isLive(design, now) && [design.accent, design.secondary, design.surface, design.surface_raised, design.surface_deep].every((colour) => COLOR.test(colour)));
		if (!row) return null;
		return {
			id: row.id,
			name: row.name,
			slug: row.slug.replace(/[^a-z0-9_-]/g, ''),
			description: row.description ?? '',
			accent: row.accent.toLowerCase(),
			secondary: row.secondary.toLowerCase(),
			surface: row.surface.toLowerCase(),
			surfaceRaised: row.surface_raised.toLowerCase(),
			surfaceDeep: row.surface_deep.toLowerCase(),
			// Checked again here: they end up in CSS url("...") and img src.
			background: row.background && IMAGE.test(row.background) ? row.background : null,
			logo: row.logo && IMAGE.test(row.logo) ? row.logo : null,
			offerTitle: row.offer_title ?? '',
			offerText: row.offer_text ?? '',
			version: `${row.id}-${row.updated_at?.getTime() ?? 0}`
		};
	});
