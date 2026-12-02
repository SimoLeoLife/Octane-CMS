import { db } from './database';
import { memo } from './memo';

/** A site design (housekeeping: Theme settings → Site designs) as a theme gets it. */
export interface SiteDesign {
	name: string;
	slug: string;
	accent: string;
	secondary: string;
	surface: string;
	surfaceRaised: string;
	surfaceDeep: string;
	background: string | null;
	logo: string | null;
}

/** Whether today (MM-DD) is inside a yearly window; one that ends before it starts runs past New Year. */
export const inWindow = (today: string, from: string | null, until: string | null): boolean => {
	if (!from && !until) return true;
	const start = from ?? '01-01';
	const end = until ?? '12-31';
	return start <= end ? today >= start && today <= end : today >= start || today <= end;
};

const COLOR = /^#[0-9a-fA-F]{6}$/;
const IMAGE = /^(https?:\/\/|\/)[^\s"'<>()\\]*$/;

/**
 * The design the site wears today: the enabled design whose dates include today, the highest priority first (the
 * newest on a tie); null for none. Read at most once a minute.
 */
export const activeDesign = (now = new Date()): Promise<SiteDesign | null> =>
	memo(`site-design:${now.getMonth()}-${now.getDate()}`, 60_000, async () => {
		const today = `${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
		const rows = await db()
			.selectFrom('website_theme_designs')
			.selectAll()
			.where('enabled', '=', 1)
			.orderBy('priority', 'desc')
			.orderBy('id', 'desc')
			.execute()
			.catch(() => []);
		const row = rows.find((design) => inWindow(today, design.starts_on, design.ends_on) && [design.accent, design.secondary, design.surface, design.surface_raised, design.surface_deep].every((colour) => COLOR.test(colour)));
		if (!row) return null;
		return {
			name: row.name,
			slug: row.slug.replace(/[^a-z0-9_-]/g, ''),
			accent: row.accent.toLowerCase(),
			secondary: row.secondary.toLowerCase(),
			surface: row.surface.toLowerCase(),
			surfaceRaised: row.surface_raised.toLowerCase(),
			surfaceDeep: row.surface_deep.toLowerCase(),
			// Checked again here: they end up in CSS url("...") and img src.
			background: row.background && IMAGE.test(row.background) ? row.background : null,
			logo: row.logo && IMAGE.test(row.logo) ? row.logo : null
		};
	});
