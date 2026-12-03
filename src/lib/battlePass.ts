/**
 * The battle pass (website only): a season of tiers with a free and a Gold reward on each, XP from missions, and a
 * Gold pass bought with hotel currency. Shared by the server and the pages: the kinds of mission and reward, and the
 * tier maths.
 */

/** What a mission counts (housekeeping: Battle pass → Missions). Labels are English, through t(). */
export const MISSION_METRICS = {
	site_visit: { label: 'Open the battle pass', unit: '', icon: '🎟️', help: 'Done as soon as the player opens the battle pass page (a daily or weekly "log in" mission).' },
	hotel_visit: { label: 'Visit the hotel', unit: '', icon: '🏨', help: 'Done when the player was in the hotel during the period.' },
	online_minutes: { label: 'Be online in the hotel', unit: 'minutes', icon: '⏱️', help: 'Minutes in the hotel during the period.' },
	achievement_points: { label: 'Earn achievement points', unit: 'points', icon: '🏆', help: 'Achievement score gained during the period.' },
	respects_given: { label: 'Give respects', unit: 'respects', icon: '👍', help: 'Respects given to other players during the period.' },
	respects_received: { label: 'Receive respects', unit: 'respects', icon: '💖', help: 'Respects received during the period.' },
	friends: { label: 'Make new friends', unit: 'friends', icon: '🤝', help: 'New friends during the period.' },
	rooms_created: { label: 'Create rooms', unit: 'rooms', icon: '🏠', help: 'Rooms created during the period.' },
	photos: { label: 'Take photos', unit: 'photos', icon: '📸', help: 'Camera photos taken during the period.' },
	forum_posts: { label: 'Post in group forums', unit: 'posts', icon: '💬', help: 'Group forum posts during the period.' },
	article_comments: { label: 'Comment on news', unit: 'comments', icon: '📰', help: 'Comments on news articles on the website during the period.' }
} as const;

export type MissionMetric = keyof typeof MISSION_METRICS;

/** Metrics that are done or not (target 1), not counted. */
export const FLAG_METRICS = new Set<MissionMetric>(['site_visit', 'hotel_visit']);

export const MISSION_PERIODS = { daily: 'Daily', weekly: 'Weekly', season: 'Season' } as const;
export type MissionPeriod = keyof typeof MISSION_PERIODS;

/** What a reward gives (housekeeping: Battle pass → Rewards). */
export const REWARD_TYPES = {
	credits: { label: 'Credits', value: null },
	duckets: { label: 'Duckets', value: null },
	diamonds: { label: 'Diamonds', value: null },
	points: { label: 'Points', value: null },
	badge: { label: 'Badge', value: 'The badge code, e.g. ADM' },
	furni: { label: 'Furni', value: 'The furni id (items_base id); arrives as a gift' },
	clothing: { label: 'Clothing', value: 'The clothing id (catalog clothing item)' },
	hc_days: { label: 'Habbo Club days', value: null }
} as const;

export type RewardType = keyof typeof REWARD_TYPES;

/** A reward's name: its own, else "500 Credits" (a single badge, clothing or furni just "Badge"). */
export const rewardName = (reward: { label: string; type: RewardType; amount: number }, t: (text: string) => string): string =>
	reward.label || `${reward.amount > 1 || !['badge', 'clothing', 'furni'].includes(reward.type) ? `${reward.amount} ` : ''}${t(REWARD_TYPES[reward.type]?.label ?? reward.type)}`;

export const CURRENCY_ICONS: Record<string, string> = {
	credits: '/assets/images/icons/currency/credits.png',
	duckets: '/assets/images/icons/currency/duckets.png',
	diamonds: '/assets/images/icons/currency/diamonds.png',
	points: '/assets/images/icons/currency.png'
};

/** The currencies a Gold pass can cost. */
export const GOLD_CURRENCIES = { diamonds: 'Diamonds', credits: 'Credits', duckets: 'Duckets', points: 'Points' } as const;

export interface TierCurve {
	/** XP to go from tier 0 to tier 1. */
	tierXp: number;
	/** Extra XP each next tier costs. */
	tierGrowth: number;
	/** The highest tier. */
	maxTier: number;
}

/** XP needed to go from tier n-1 to tier n. */
export const tierCost = (curve: TierCurve, tier: number): number => Math.max(1, curve.tierXp + curve.tierGrowth * (tier - 1));

/** XP needed in total to reach a tier. */
export const xpForTier = (curve: TierCurve, tier: number): number => {
	let total = 0;
	for (let n = 1; n <= tier; n++) total += tierCost(curve, n);
	return total;
};

/** The tier a player is at with their XP, and how far into the next one. */
export const levelOf = (curve: TierCurve, xp: number): { tier: number; into: number; needed: number; max: boolean } => {
	let tier = 0;
	let left = Math.max(0, xp);
	while (tier < curve.maxTier && left >= tierCost(curve, tier + 1)) {
		left -= tierCost(curve, tier + 1);
		tier++;
	}
	const max = tier >= curve.maxTier;
	return { tier, into: max ? 0 : left, needed: max ? 0 : tierCost(curve, tier + 1), max };
};

/** The key of a mission period at a moment: 2026-12-03, 2026-W49 or s<season>. Days and weeks follow the server's clock. */
export const periodKey = (period: MissionPeriod, now: Date, seasonId: number): string => {
	if (period === 'season') return `s${seasonId}`;
	const day = new Date(now.getFullYear(), now.getMonth(), now.getDate());
	if (period === 'daily') return `${day.getFullYear()}-${String(day.getMonth() + 1).padStart(2, '0')}-${String(day.getDate()).padStart(2, '0')}`;
	// ISO week: the week of the Thursday.
	const thursday = new Date(day);
	thursday.setDate(day.getDate() + 3 - ((day.getDay() + 6) % 7));
	const firstThursday = new Date(thursday.getFullYear(), 0, 4);
	const week = 1 + Math.round(((thursday.getTime() - firstThursday.getTime()) / 86_400_000 - 3 + ((firstThursday.getDay() + 6) % 7)) / 7);
	return `${thursday.getFullYear()}-W${String(week).padStart(2, '0')}`;
};

/** When a period started and ends (a season period runs with the season). */
export const periodBounds = (period: MissionPeriod, now: Date, season: { startsAt: Date; endsAt: Date }): { start: Date; end: Date } => {
	if (period === 'season') return { start: season.startsAt, end: season.endsAt };
	const start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
	if (period === 'weekly') start.setDate(start.getDate() - ((start.getDay() + 6) % 7));
	const end = new Date(start);
	end.setDate(start.getDate() + (period === 'daily' ? 1 : 7));
	return { start, end: end < season.endsAt ? end : season.endsAt };
};
