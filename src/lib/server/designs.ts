import { themeName } from '#lib/theme.ts';
import { db } from './database';
import { forget, memo } from './memo';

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
	/** Changes when the design is (re)published: players who said no are asked again. */
	offerKey: string;
}

/** How a player follows the designs: asked per design (default), always or never. */
export type DesignMode = 'ask' | 'always' | 'never';
export const DESIGN_MODES: DesignMode[] = ['ask', 'always', 'never'];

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

/** The theme value of a design every theme wears (housekeeping: Themes → Designs → All themes). */
export const ALL_THEMES = '*';

/** After a design is saved or removed: the site shows the change at once instead of within a minute. */
export const forgetActiveDesign = (): void => forget('site-design:');

export const COLOR = /^#[0-9a-fA-F]{6}$/;
/** A picture: a full https/http address or a path on this site (not //host, which would be another site). */
export const IMAGE = /^(https?:\/\/|\/(?!\/))[^\s"'<>()\\]*$/;

/**
 * The design the theme wears now: of its live designs the one with the highest priority (the newest on a tie); null
 * for none. Read at most once a minute, so a timed design starts within a minute.
 */
export const activeDesign = (now = new Date(), theme = themeName): Promise<SiteDesign | null> =>
	memo(`site-design:${theme}:${Math.floor(now.getTime() / 60_000)}`, 60_000, async () => {
		const rows = await db()
			.selectFrom('octane_cms_theme_designs')
			.selectAll()
			.where('enabled', '=', 1)
			// The theme's own designs and those for every theme (ALL_THEMES); on equal priority the theme's own wins.
			.where('theme', 'in', [theme, ALL_THEMES])
			.orderBy('priority', 'desc')
			.orderBy('id', 'desc')
			.execute()
			.catch(() => []);
		rows.sort((a, b) => b.priority - a.priority || Number(a.theme === ALL_THEMES) - Number(b.theme === ALL_THEMES) || b.id - a.id);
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
			offerKey: row.offer_key ?? String(row.id)
		};
	});

export interface DesignChoice {
	mode: DesignMode;
	/** The offer the player last answered, and how. */
	offerKey: string | null;
	answer: 'accepted' | 'declined' | null;
}

export const designChoice = async (userId: number): Promise<DesignChoice> => {
	const row = await db().selectFrom('octane_cms_user_designs').selectAll().where('user_id', '=', userId).executeTakeFirst().catch(() => undefined);
	return {
		mode: (DESIGN_MODES as string[]).includes(row?.mode ?? '') ? (row!.mode as DesignMode) : 'ask',
		offerKey: row?.offer_key ?? null,
		answer: row?.answer === 'accepted' || row?.answer === 'declined' ? row.answer : null
	};
};

/**
 * What a visitor sees of the live design: guests and players who follow the seasons always see it, players who
 * never do never; the others see it once they accepted this offer, and are asked (offer) until they answer.
 */
export const designFor = (design: SiteDesign | null, choice: DesignChoice | null): { design: SiteDesign | null; offer: SiteDesign | null } => {
	if (!design || !choice || choice.mode === 'always') return { design, offer: null };
	if (choice.mode === 'never') return { design: null, offer: null };
	if (choice.offerKey === design.offerKey && choice.answer) return { design: choice.answer === 'accepted' ? design : null, offer: null };
	return { design: null, offer: design.offerTitle || design.offerText ? design : { ...design, offerTitle: design.name, offerText: design.description } };
};

const saveChoice = (userId: number, values: { mode?: DesignMode; offer_key?: string; answer?: string }) =>
	db()
		.insertInto('octane_cms_user_designs')
		.values({ user_id: userId, mode: values.mode ?? 'ask', offer_key: values.offer_key ?? null, answer: values.answer ?? null, updated_at: new Date() })
		.onDuplicateKeyUpdate({ ...values, updated_at: new Date() })
		.execute();

/** The player's answer to the live design's offer. */
export const answerOffer = (userId: number, offerKey: string, accepted: boolean) => saveChoice(userId, { offer_key: offerKey, answer: accepted ? 'accepted' : 'declined' });

export const setDesignMode = (userId: number, mode: DesignMode) => saveChoice(userId, { mode });
