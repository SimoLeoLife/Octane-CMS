import { sql } from 'kysely';
import { db } from './database';
import { memo } from './memo';

/**
 * The event calendar: the hotel's events (housekeeping: Community → Events) and the campaign calendar the emulator
 * runs in the game (Polaris/Arcturus calendar_campaigns, housekeeping: Emulator → Campaign calendar).
 */
export interface HotelEvent {
	id: number;
	title: string;
	description: string;
	category: string;
	image: string | null;
	roomId: number | null;
	host: string | null;
	/** ISO times. */
	startsAt: string;
	endsAt: string | null;
}

const IMAGE = /^(https?:\/\/|\/(?!\/))[^\s"'<>()\\]*$/;

const toEvent = (row: { id: number; title: string; description: string | null; category: string; image: string | null; room_id: number | null; host: string | null; starts_at: Date; ends_at: Date | null }): HotelEvent => ({
	id: row.id,
	title: row.title,
	description: row.description ?? '',
	category: row.category,
	image: row.image && IMAGE.test(row.image) ? row.image : null,
	roomId: row.room_id ? Number(row.room_id) : null,
	host: row.host,
	startsAt: row.starts_at.toISOString(),
	endsAt: row.ends_at?.toISOString() ?? null
});

const columns = ['id', 'title', 'description', 'category', 'image', 'room_id', 'host', 'starts_at', 'ends_at'] as const;

/** A month as "YYYY-MM" (the given one when valid, else this month). */
export const monthOf = (value: string | null, now = new Date()): { year: number; month: number; key: string } => {
	const match = /^(\d{4})-(\d{2})$/.exec(value ?? '');
	const year = match ? Number(match[1]) : now.getFullYear();
	const month = match ? Number(match[2]) : now.getMonth() + 1;
	if (year < 2000 || year > 2100 || month < 1 || month > 12) return monthOf(null, now);
	return { year, month, key: `${year}-${String(month).padStart(2, '0')}` };
};

/** The published events of a month (any that runs in it), in order. */
export const monthEvents = async (year: number, month: number): Promise<HotelEvent[]> => {
	const from = new Date(year, month - 1, 1);
	const until = new Date(year, month, 1);
	const rows = await db()
		.selectFrom('octane_cms_events')
		.select([...columns])
		.where('published', '=', 1)
		.where('starts_at', '<', until)
		.where((eb) => eb.or([eb('starts_at', '>=', from), eb('ends_at', '>=', from)]))
		.orderBy('starts_at')
		.limit(500)
		.execute()
		.catch(() => []);
	return rows.map(toEvent);
};

/** The next published events: running now or still to come (an event without an end counts for three hours). */
export const upcomingEvents = (limit = 5, now = new Date()) =>
	memo(`events-upcoming:${limit}:${Math.floor(now.getTime() / 60_000)}`, 60_000, async () => {
		const rows = await db()
			.selectFrom('octane_cms_events')
			.select([...columns])
			.where('published', '=', 1)
			.where((eb) => eb.or([eb('ends_at', '>=', now), eb.and([eb('ends_at', 'is', null), eb('starts_at', '>=', new Date(now.getTime() - 3 * 3_600_000))])]))
			.orderBy('starts_at')
			.limit(limit)
			.execute()
			.catch(() => []);
		return rows.map(toEvent);
	});

export interface Campaign {
	id: number;
	name: string;
	/** A picture to show, when the campaign's image is an address (the emulator's own image names are not). */
	image: string | null;
	/** ISO date of day 1. */
	startsOn: string;
	days: number;
	/** Today's day (1 = the first day), or 0 before it starts. */
	today: number;
	/** The days this player opened in the game (1 = the first day). */
	opened: number[];
}

/**
 * The campaign calendar running now in the game, with the days the player opened; null when there is none (or the
 * emulator has no calendar tables). The emulator counts days from 0; here they start at 1.
 */
export const runningCampaign = async (userId: number | null, now = new Date()): Promise<Campaign | null> => {
	const seconds = Math.floor(now.getTime() / 1000);
	const row = await sql<{ id: number; name: string; image: string; start_timestamp: number; total_days: number }>`
		SELECT id, name, image, start_timestamp, total_days FROM calendar_campaigns
		WHERE enabled = '1' AND start_timestamp <= ${seconds} AND start_timestamp + total_days * 86400 > ${seconds}
		ORDER BY start_timestamp DESC LIMIT 1`
		.execute(db())
		.then((result) => result.rows[0])
		.catch(() => undefined);
	if (!row) return null;

	const opened = userId
		? await sql<{ day: number }>`SELECT DISTINCT day FROM calendar_rewards_claimed WHERE user_id = ${userId} AND campaign_id = ${row.id}`
				.execute(db())
				.then((result) => result.rows.map((claimed) => Number(claimed.day) + 1))
				.catch(() => [])
		: [];
	const start = Number(row.start_timestamp);
	return {
		id: Number(row.id),
		name: row.name,
		image: IMAGE.test(row.image) ? row.image : null,
		startsOn: new Date(start * 1000).toISOString(),
		days: Number(row.total_days),
		today: Math.min(Number(row.total_days), Math.floor((seconds - start) / 86400) + 1),
		opened: opened.sort((a, b) => a - b)
	};
};

/** A room event a player started in the game (the navigator's "Promote room"; the emulator's room_promotions). */
export interface RoomEvent {
	roomId: number;
	roomName: string;
	owner: string | null;
	title: string;
	description: string;
	/** The game's category name (emulator setting navigator.eventcategories), or null when unknown. */
	category: string | null;
	/** Players in the room now. */
	users: number;
	/** ISO times. */
	startsAt: string;
	endsAt: string;
}

/** "1,Hottest Events,false;2,Parties & Music,true;…" → id → name. */
export const parseEventCategories = (value: string): Map<number, string> => {
	const names = new Map<number, string>();
	for (const part of value.split(';')) {
		const [id, name] = part.split(',');
		if (/^\d+$/.test(id?.trim() ?? '') && name?.trim()) names.set(Number(id), name.trim().slice(0, 60));
	}
	return names;
};

/**
 * The room events running now (players promote a room for two hours from the navigator), busiest first; empty when
 * the emulator has no room_promotions table.
 */
export const roomEvents = (limit = 20, now = new Date()) =>
	memo(`events-rooms:${limit}:${Math.floor(now.getTime() / 60_000)}`, 60_000, async (): Promise<RoomEvent[]> => {
		const seconds = Math.floor(now.getTime() / 1000);
		const rows = await sql<{ room_id: number; title: string; description: string; start_timestamp: number; end_timestamp: number; category: number; name: string | null; owner_name: string | null; users: number | null }>`
			SELECT p.room_id, p.title, p.description, p.start_timestamp, p.end_timestamp, p.category, r.name, r.owner_name, r.users
			FROM room_promotions p INNER JOIN rooms r ON r.id = p.room_id
			WHERE p.end_timestamp > ${seconds}
			ORDER BY r.users DESC, p.start_timestamp DESC LIMIT ${limit}`
			.execute(db())
			.then((result) => result.rows)
			.catch(() => []);
		if (!rows.length) return [];

		const categories = await sql<{ value: string }>`SELECT \`value\` FROM emulator_settings WHERE \`key\` = 'navigator.eventcategories'`
			.execute(db())
			.then((result) => parseEventCategories(String(result.rows[0]?.value ?? '')))
			.catch(() => new Map<number, string>());

		return rows.map((row) => {
			const end = Number(row.end_timestamp);
			// Older emulators store -1 as the start: a promotion lasts two hours, so it started two hours before its end.
			const start = Number(row.start_timestamp) > 0 ? Number(row.start_timestamp) : end - 7200;
			return {
				roomId: Number(row.room_id),
				roomName: row.name ?? '',
				owner: row.owner_name,
				title: String(row.title ?? '').slice(0, 127),
				description: String(row.description ?? '').slice(0, 300),
				category: categories.get(Number(row.category)) ?? null,
				users: Number(row.users ?? 0),
				startsAt: new Date(start * 1000).toISOString(),
				endsAt: new Date(end * 1000).toISOString()
			};
		});
	});
