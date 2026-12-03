import { EVENT_CATEGORIES } from '#lib/events.ts';
import { db } from './database';
import { env } from './env';
import { translate } from './i18n/translate';
import { settings } from './settings';

/**
 * Events announced on Discord (Website settings → discord_events_*): a message through the channel's webhook when an
 * event is published ("New event") and when it starts ("Starting now"). Checked every minute with the reminders;
 * each event is posted at most once of each kind. Times use Discord's own time stamps, so every reader sees them in
 * their own time zone. The text is in the hotel's language (APP_LOCALE).
 */

const WEBHOOK = /^https:\/\/(?:(?:ptb|canary)\.)?discord(?:app)?\.com\/api\/webhooks\/\d{5,25}\/[A-Za-z0-9_-]{20,200}$/;

export const isDiscordWebhook = (value: string): boolean => WEBHOOK.test(value);

/** Posts per check: Discord allows about 5 per 2 seconds per webhook; the rest go a minute later. */
const PER_CHECK = 5;
/** A start is still announced this long after it (after a restart, say). */
const LATE_MS = 30 * 60_000;

export interface AnnouncedEvent {
	id: number;
	title: string;
	description: string | null;
	category: string;
	image: string | null;
	room_id: number | null;
	host: string | null;
	starts_at: Date;
	ends_at: Date | null;
}

export const IMAGE = /^(https?:\/\/|\/(?!\/))[^\s"'<>()\\]*$/;
export const absolute = (path: string) => (path.startsWith('/') ? `${env.origin}${path}` : path);
export const stamp = (date: Date, style: 'F' | 'R' | 't') => `<t:${Math.floor(date.getTime() / 1000)}:${style}>`;

/** The webhook's message (JSON body) for an event. */
export const discordMessage = (event: AnnouncedEvent, kind: 'new' | 'start', options: { hotel: string; locale: string; mention: string }) => {
	const t = (text: string, values?: Record<string, string | number>) => translate(options.locale, text, values);
	const category = EVENT_CATEGORIES[event.category];
	const month = `${event.starts_at.getFullYear()}-${String(event.starts_at.getMonth() + 1).padStart(2, '0')}`;
	const role = /^<@&(\d+)>$/.exec(options.mention)?.[1];

	const fields = [
		{ name: t('When'), value: `${stamp(event.starts_at, 'F')} (${stamp(event.starts_at, 'R')})${event.ends_at ? ` – ${stamp(event.ends_at, 't')}` : ''}`, inline: false },
		...(event.host ? [{ name: t('Host'), value: event.host.slice(0, 100), inline: true }] : []),
		...(category ? [{ name: t('Kind of event'), value: `${category.icon} ${t(category.label)}`, inline: true }] : []),
		...(event.room_id ? [{ name: t('Room'), value: `[${t('Enter room')}](${env.origin}/game/nitro?room=${event.room_id})`, inline: true }] : [])
	];

	return {
		username: options.hotel.slice(0, 80) || 'Hotel',
		content: options.mention || undefined,
		// Only the chosen mention pings: never one written in an event's text.
		allowed_mentions: { parse: options.mention === '@everyone' || options.mention === '@here' ? ['everyone'] : [], roles: role ? [role] : [] },
		embeds: [
			{
				author: { name: kind === 'new' ? t('New event') : t('Starting now') },
				title: event.title.slice(0, 256),
				url: `${env.origin}/community/events?month=${month}#event-${event.id}`,
				description: (event.description ?? '').slice(0, 1000) || undefined,
				color: parseInt((category?.color ?? '#8edb32').slice(1), 16),
				fields,
				image: event.image && IMAGE.test(event.image) ? { url: absolute(event.image) } : undefined,
				footer: { text: `${options.hotel} · ${t('Event calendar')}`.slice(0, 200) },
				timestamp: event.starts_at.toISOString()
			}
		]
	};
};

/** Sends one message; false when Discord did not take it (it is tried again a minute later). */
export const post = async (webhook: string, body: unknown): Promise<boolean> => {
	try {
		const response = await fetch(`${webhook}?wait=true`, { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify(body), signal: AbortSignal.timeout(10_000) });
		if (!response.ok) console.warn(`[octane-cms] Discord did not take an announcement: HTTP ${response.status}`);
		return response.ok;
	} catch (error) {
		console.warn('[octane-cms] Discord could not be reached for an announcement:', (error as Error).message);
		return false;
	}
};

const columns = ['id', 'title', 'description', 'category', 'image', 'room_id', 'host', 'starts_at', 'ends_at'] as const;

/** Posts the announcements that are due. Returns how many went out. */
export const announceEvents = async (now = new Date()): Promise<number> => {
	const values = await settings();
	const webhook = values.get('discord_events_webhook') ?? '';
	if (!isDiscordWebhook(webhook)) return 0;
	const options = { hotel: values.get('hotel_name') ?? 'Hotel', locale: env.defaultLocale, mention: values.get('discord_events_mention') ?? '' };
	const onPublish = values.get('discord_events_on_publish') !== '0';
	const onStart = values.get('discord_events_on_start') !== '0';

	const due: { event: AnnouncedEvent; kind: 'new' | 'start' }[] = [];
	if (onStart) {
		const started = await db()
			.selectFrom('octane_cms_events')
			.select([...columns])
			.where('published', '=', 1)
			.where('discord_started_at', 'is', null)
			.where('starts_at', '<=', now)
			.where('starts_at', '>', new Date(now.getTime() - LATE_MS))
			.orderBy('starts_at')
			.limit(PER_CHECK)
			.execute();
		due.push(...started.map((event) => ({ event, kind: 'start' as const })));
	}
	if (onPublish && due.length < PER_CHECK) {
		const published = await db()
			.selectFrom('octane_cms_events')
			.select([...columns])
			.where('published', '=', 1)
			.where('discord_announced_at', 'is', null)
			.where('starts_at', '>', now)
			.orderBy('starts_at')
			.limit(PER_CHECK - due.length)
			.execute();
		due.push(...published.map((event) => ({ event, kind: 'new' as const })));
	}

	let sent = 0;
	for (const { event, kind } of due) {
		const column = kind === 'new' ? 'discord_announced_at' : 'discord_started_at';
		// Claimed first, so two servers never post one twice; given back when Discord did not take it.
		const claimed = await db().updateTable('octane_cms_events').set({ [column]: now }).where('id', '=', event.id).where(column, 'is', null).executeTakeFirst();
		if (Number(claimed.numUpdatedRows) === 0) continue;
		if (await post(webhook, discordMessage(event, kind, options))) {
			sent++;
			continue;
		}
		await db().updateTable('octane_cms_events').set({ [column]: null }).where('id', '=', event.id).execute();
		break;
	}
	return sent;
};
