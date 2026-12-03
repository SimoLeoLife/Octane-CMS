import { sql } from 'kysely';
import { db } from '../database';

/**
 * The emulator's campaign calendar (Polaris/Arcturus: calendar_campaigns, calendar_rewards, calendar_rewards_claimed):
 * a campaign has a door per day that players open in the game for a reward. Polaris gives a reward that has a day
 * (counted from 1) on that day, else one of the rewards without a day. These tables belong to the emulator: the CMS
 * only reads and changes their rows, and asks the emulator to reload them (RCON reloadcontent calendar).
 */
export interface CampaignInput {
	name: string;
	image: string;
	/** YYYY-MM-DD: day 1 starts at midnight (server time). */
	starts_on: string;
	total_days: number;
	/** Missed days cannot be opened afterwards. */
	lock_expired: boolean;
	enabled: boolean;
}

export interface RewardInput {
	/** The day it is for (1 = the first day), or null for the random pool. */
	day: number | null;
	product_name: string;
	custom_image: string;
	credits: number;
	pixels: number;
	points: number;
	points_type: number;
	badge: string;
	item_id: number;
	subscription_type: string;
	subscription_days: number;
}

/** Whether the emulator has the calendar tables, and whether its rewards can be given per day (Polaris). */
export const calendarSupport = async (): Promise<{ tables: boolean; days: boolean }> => {
	const rows = await sql<{ table_name: string; column_name: string }>`
		SELECT table_name AS table_name, column_name AS column_name FROM information_schema.columns
		WHERE table_schema = DATABASE() AND table_name IN ('calendar_campaigns', 'calendar_rewards')`
		.execute(db())
		.then((result) => result.rows)
		.catch(() => []);
	const tables = new Set(rows.map((row) => row.table_name));
	return { tables: tables.has('calendar_campaigns') && tables.has('calendar_rewards'), days: rows.some((row) => row.table_name === 'calendar_rewards' && row.column_name.toLowerCase() === 'day') };
};

const day = (seconds: number) => {
	const date = new Date(seconds * 1000);
	return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
};

export const listCampaigns = async (now = new Date()) => {
	const seconds = Math.floor(now.getTime() / 1000);
	return (
		await sql<{ id: number; name: string; start_timestamp: number; total_days: number; enabled: string; rewards: number; opened: number }>`
			SELECT c.id, c.name, c.start_timestamp, c.total_days, c.enabled,
				(SELECT COUNT(*) FROM calendar_rewards r WHERE r.campaign_id = c.id) AS rewards,
				(SELECT COUNT(*) FROM calendar_rewards_claimed o WHERE o.campaign_id = c.id) AS opened
			FROM calendar_campaigns c ORDER BY c.start_timestamp DESC, c.id DESC LIMIT 500`.execute(db())
	).rows.map((row) => {
		const start = Number(row.start_timestamp);
		const end = start + Number(row.total_days) * 86400;
		return {
			id: Number(row.id),
			name: row.name,
			startsOn: day(start),
			endsOn: day(end - 1),
			days: Number(row.total_days),
			enabled: String(row.enabled) === '1',
			running: String(row.enabled) === '1' && start <= seconds && seconds < end,
			rewards: Number(row.rewards),
			opened: Number(row.opened)
		};
	});
};

export const campaignForEdit = async (id: number, days: boolean): Promise<(CampaignInput & { id: number; rewards: RewardInput[] }) | null> => {
	const campaign = await sql<{ id: number; name: string; image: string; start_timestamp: number; total_days: number; lock_expired: string; enabled: string }>`
		SELECT id, name, image, start_timestamp, total_days, lock_expired, enabled FROM calendar_campaigns WHERE id = ${id}`
		.execute(db())
		.then((result) => result.rows[0]);
	if (!campaign) return null;
	const rewards = await sql<Record<string, unknown>>`SELECT * FROM calendar_rewards WHERE campaign_id = ${id} ORDER BY ${sql.raw(days ? 'day IS NULL, day,' : '')} id`.execute(db());
	return {
		id: Number(campaign.id),
		name: campaign.name,
		image: campaign.image,
		starts_on: day(Number(campaign.start_timestamp)),
		total_days: Number(campaign.total_days),
		lock_expired: String(campaign.lock_expired) === '1',
		enabled: String(campaign.enabled) === '1',
		rewards: rewards.rows.map((row) => ({
			day: row.day === null || row.day === undefined ? null : Number(row.day),
			product_name: String(row.product_name ?? ''),
			custom_image: String(row.custom_image ?? ''),
			credits: Number(row.credits ?? 0),
			pixels: Number(row.pixels ?? 0),
			points: Number(row.points ?? 0),
			points_type: Number(row.points_type ?? 0),
			badge: String(row.badge ?? ''),
			item_id: Number(row.item_id ?? 0),
			subscription_type: String(row.subscription_type ?? ''),
			subscription_days: Number(row.subscription_days ?? 0)
		}))
	};
};

const whole = (value: FormDataEntryValue | undefined | null, min: number, max: number) => {
	const number = Number(String(value ?? '').trim() || 0);
	return Number.isInteger(number) && number >= min && number <= max ? number : null;
};

/** The form as a campaign with its rewards (reward_<field>[] in order), or the field errors. */
export const readCampaign = (form: FormData): { values: CampaignInput; rewards: RewardInput[]; errors: Record<string, string> } => {
	const text = (name: string) => String(form.get(name) ?? '').trim();
	const errors: Record<string, string> = {};
	const values: CampaignInput = {
		name: text('name'),
		image: text('image'),
		starts_on: text('starts_on'),
		total_days: Number(text('total_days')),
		lock_expired: form.has('lock_expired'),
		enabled: form.has('enabled')
	};
	if (values.name.length < 1 || values.name.length > 255) errors.name = 'Give the campaign a name (at most 255 characters).';
	if (values.image.length > 255) errors.image = 'At most 255 characters.';
	if (!/^\d{4}-\d{2}-\d{2}$/.test(values.starts_on) || Number.isNaN(new Date(`${values.starts_on}T00:00:00`).getTime())) errors.starts_on = 'Choose the first day.';
	if (!Number.isInteger(values.total_days) || values.total_days < 1 || values.total_days > 366) errors.total_days = 'From 1 to 366 days.';

	const all = (name: string) => form.getAll(`reward_${name}`);
	const rewards: RewardInput[] = [];
	all('product_name').forEach((_, index) => {
		const at = (name: string) => all(name)[index];
		const rawDay = String(at('day') ?? '').trim();
		const reward: RewardInput = {
			day: rawDay ? whole(rawDay, 1, 366) : null,
			product_name: String(at('product_name') ?? '').trim(),
			custom_image: String(at('custom_image') ?? '').trim(),
			credits: whole(at('credits'), 0, 100_000_000) ?? -1,
			pixels: whole(at('pixels'), 0, 100_000_000) ?? -1,
			points: whole(at('points'), 0, 100_000_000) ?? -1,
			points_type: whole(at('points_type'), 0, 1000) ?? -1,
			badge: String(at('badge') ?? '').trim(),
			item_id: whole(at('item_id'), 0, 2_000_000_000) ?? -1,
			subscription_type: String(at('subscription_type') ?? '').trim(),
			subscription_days: whole(at('subscription_days'), 0, 3650) ?? -1
		};
		const empty = !reward.product_name && !reward.custom_image && !reward.credits && !reward.pixels && !reward.points && !reward.badge && !reward.item_id && !reward.subscription_days;
		if (empty) return;
		const number = index + 1;
		if (rawDay && reward.day === null) errors.rewards = `Reward ${number}: the day is a number from 1 to 366 (or empty for the random pool).`;
		else if (reward.day !== null && reward.day > values.total_days) errors.rewards = `Reward ${number}: day ${reward.day} is after the last day of the campaign.`;
		else if ([reward.credits, reward.pixels, reward.points, reward.points_type, reward.item_id, reward.subscription_days].some((value) => value < 0)) errors.rewards = `Reward ${number}: amounts are whole numbers of 0 or more.`;
		else if (reward.product_name.length > 128 || reward.custom_image.length > 128) errors.rewards = `Reward ${number}: the product name and picture are at most 128 characters.`;
		else if (reward.badge && !/^[A-Za-z0-9_-]{1,25}$/.test(reward.badge)) errors.rewards = `Reward ${number}: a badge code like ADM (letters, digits, - and _).`;
		else if (reward.subscription_type.length > 128) errors.rewards = `Reward ${number}: the subscription type is at most 128 characters.`;
		rewards.push(reward);
	});
	if (rewards.length > 400) errors.rewards = 'At most 400 rewards per campaign.';

	return { values, rewards, errors };
};

/** Saves a campaign and replaces its rewards, in one transaction; returns its id. */
export const saveCampaign = async (id: number | null, values: CampaignInput, rewards: RewardInput[], days: boolean): Promise<number> =>
	db()
		.transaction()
		.execute(async (trx) => {
			const start = Math.floor(new Date(`${values.starts_on}T00:00:00`).getTime() / 1000);
			const flags = { lock: values.lock_expired ? '1' : '0', enabled: values.enabled ? '1' : '0' };
			let campaignId = id;
			if (campaignId === null) {
				const result = await sql`INSERT INTO calendar_campaigns (name, image, start_timestamp, total_days, lock_expired, enabled)
					VALUES (${values.name}, ${values.image}, ${start}, ${values.total_days}, ${flags.lock}, ${flags.enabled})`.execute(trx);
				campaignId = Number(result.insertId);
			} else {
				await sql`UPDATE calendar_campaigns SET name = ${values.name}, image = ${values.image}, start_timestamp = ${start}, total_days = ${values.total_days},
					lock_expired = ${flags.lock}, enabled = ${flags.enabled} WHERE id = ${campaignId}`.execute(trx);
				await sql`DELETE FROM calendar_rewards WHERE campaign_id = ${campaignId}`.execute(trx);
			}
			for (const reward of rewards) {
				const shared = sql`${campaignId}, ${reward.product_name}, ${reward.custom_image}, ${reward.credits}, ${reward.pixels}, ${reward.points}, ${reward.points_type}, ${reward.badge},
					${reward.item_id}, ${reward.subscription_type}, ${reward.subscription_days}`;
				await (days
					? sql`INSERT INTO calendar_rewards (day, campaign_id, product_name, custom_image, credits, pixels, points, points_type, badge, item_id, subscription_type, subscription_days)
						VALUES (${reward.day}, ${shared})`
					: sql`INSERT INTO calendar_rewards (campaign_id, product_name, custom_image, credits, pixels, points, points_type, badge, item_id, subscription_type, subscription_days)
						VALUES (${shared})`
				).execute(trx);
			}
			return campaignId;
		});

/** Removes a campaign and its rewards (what players opened stays, as their history). */
export const deleteCampaign = (id: number) =>
	db()
		.transaction()
		.execute(async (trx) => {
			await sql`DELETE FROM calendar_rewards WHERE campaign_id = ${id}`.execute(trx);
			await sql`DELETE FROM calendar_campaigns WHERE id = ${id}`.execute(trx);
		});
