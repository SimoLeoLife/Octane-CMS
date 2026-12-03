import { sql } from 'kysely';
import { xpForTier, type RewardType } from '#lib/battlePass.ts';
import { seasonPrizes, seasonRewards } from '#lib/server/battlePass.ts';
import { db } from '#lib/server/database.ts';
import { sectionIndex } from '#lib/server/housekeeping/resourceRoutes.ts';
import type { PageServerLoad } from './$types';

/** The battle pass start page: the editors, every season with its numbers, and one season's tiers at a glance. */
export const load: PageServerLoad = async ({ url }) => {
	const now = new Date();
	const seasons = (
		await sql<{ id: number; name: string; starts_at: Date; ends_at: Date; max_tier: number; tier_xp: number; tier_growth: number; published: number; players: number; gold: number; claims: number }>`
			SELECT s.id, s.name, s.starts_at, s.ends_at, s.max_tier, s.tier_xp, s.tier_growth, s.published,
				(SELECT COUNT(*) FROM octane_cms_bp_players p WHERE p.season_id = s.id) AS players,
				(SELECT COUNT(*) FROM octane_cms_bp_players p WHERE p.season_id = s.id AND p.gold = 1) AS gold,
				(SELECT COUNT(*) FROM octane_cms_bp_claims c WHERE c.season_id = s.id AND c.status = 'delivered') AS claims
			FROM octane_cms_bp_seasons s ORDER BY s.starts_at DESC LIMIT 50`.execute(db())
	).rows.map((row) => {
		const startsAt = new Date(row.starts_at);
		const endsAt = new Date(row.ends_at);
		return {
			id: Number(row.id),
			name: row.name,
			startsAt: startsAt.toISOString(),
			endsAt: endsAt.toISOString(),
			maxTier: Number(row.max_tier),
			curve: { tierXp: Number(row.tier_xp), tierGrowth: Number(row.tier_growth), maxTier: Number(row.max_tier) },
			published: Number(row.published) === 1,
			state: (startsAt > now ? 'upcoming' : endsAt <= now ? 'ended' : 'running') as 'upcoming' | 'running' | 'ended',
			players: Number(row.players),
			gold: Number(row.gold),
			claims: Number(row.claims)
		};
	});

	const wanted = Number(url.searchParams.get('season'));
	const shown = seasons.find((season) => season.id === wanted) ?? seasons.find((season) => season.published && season.state === 'running') ?? seasons[0] ?? null;

	let grid: { tier: number; xp: number; free: GridReward[]; gold: GridReward[] }[] = [];
	let missions = 0;
	let prizes: { id: number; rankFrom: number; rankTo: number; label: string; type: RewardType; amount: number; image: string }[] = [];
	let winners: { username: string; rank: number; prizeId: number; status: string; attempts: number }[] = [];
	if (shown) {
		prizes = (await seasonPrizes(shown.id)).map((prize) => ({ id: prize.id, rankFrom: prize.rankFrom, rankTo: prize.rankTo, label: prize.label, type: prize.type, amount: prize.amount, image: prize.image ?? '' }));
		winners = (
			await db()
				.selectFrom('octane_cms_bp_prize_awards as a')
				.innerJoin('users as u', 'u.id', 'a.user_id')
				.select(['u.username', 'a.rank', 'a.prize_id', 'a.status', 'a.attempts'])
				.where('a.season_id', '=', shown.id)
				.orderBy('a.rank')
				.limit(500)
				.execute()
				.catch(() => [])
		).map((row) => ({ username: row.username, rank: Number(row.rank), prizeId: row.prize_id, status: row.status, attempts: Number(row.attempts) }));
		const rewards = await seasonRewards(shown.id);
		grid = Array.from({ length: shown.maxTier }, (_, index) => {
			const tier = index + 1;
			const pick = (track: 'free' | 'gold') =>
				rewards.filter((reward) => reward.tier === tier && reward.track === track).map((reward) => ({ id: reward.id, label: reward.label, type: reward.type, amount: reward.amount, image: reward.image ?? '', featured: reward.featured }));
			return { tier, xp: xpForTier(shown.curve, tier), free: pick('free'), gold: pick('gold') };
		});
		missions = Number(
			(await db().selectFrom('octane_cms_bp_missions').select((eb) => eb.fn.countAll<number>().as('n')).where('enabled', '=', 1).where((eb) => eb.or([eb('season_id', '=', shown.id), eb('season_id', 'is', null)])).executeTakeFirst())?.n ?? 0
		);
	}

	return { ...sectionIndex('battlepass')(), seasons, shown: shown ? { id: shown.id, name: shown.name, curve: shown.curve } : null, grid, missions, prizes, winners };
};

interface GridReward {
	id: number;
	label: string;
	type: RewardType;
	amount: number;
	image: string;
	featured: boolean;
}
