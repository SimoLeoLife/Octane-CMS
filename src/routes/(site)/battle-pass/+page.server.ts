import { error, fail } from '@sveltejs/kit';
import { levelOf, rewardName, type RewardType } from '#lib/battlePass.ts';
import { BattlePassError, buyGold, claimAll, claimMission, claimReward, currentSeason, leaderboard, nextSeason, playerMissions, playerPass, playerPrizes, seasonPrizes, seasonRewards } from '#lib/server/battlePass.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

/** The battle pass (housekeeping: Battle pass): the season's tiers, the player's missions and the leaderboard. */
export const load: PageServerLoad = async ({ locals }) => {
	if ((await themeValues())[themeName]?.battlepass !== '1') error(404, 'Not found');

	const now = new Date();
	const current = await currentSeason(now);
	if (!current) return { season: null, next: await nextSeason(now).then((season) => (season ? { name: season.name, startsAt: season.startsAt.toISOString() } : null)) };

	const { season, ended } = current;
	const user = locals.user;
	const [rewards, pass, missions, leaders, prizes, won] = await Promise.all([
		seasonRewards(season.id),
		user ? playerPass(season.id, user.id) : Promise.resolve({ xp: 0, gold: false, claimed: [] as number[] }),
		user && !ended ? playerMissions(season, user.id, now) : Promise.resolve([]),
		leaderboard(season.id, 10),
		seasonPrizes(season.id),
		user && ended ? playerPrizes(season.id, user.id) : Promise.resolve(null)
	]);

	return {
		season: {
			id: season.id,
			name: season.name,
			description: season.description,
			startsAt: season.startsAt.toISOString(),
			endsAt: season.endsAt.toISOString(),
			ended,
			curve: season.curve,
			goldPrice: season.goldPrice,
			goldCurrency: season.goldCurrency,
			banner: season.banner,
			accent: season.accent
		},
		rewards,
		pass,
		level: levelOf(season.curve, pass.xp),
		missions,
		leaders,
		prizes,
		won,
		next: null
	};
};

const guard = async (event: RequestEvent) => {
	const t = (text: string, values?: Record<string, string | number>) => translate(event.locals.locale, text, values);
	if ((await themeValues())[themeName]?.battlepass !== '1') return { t, error: fail(404, { error: t('Not found') }) };
	if (!event.locals.user) return { t, error: fail(401, { error: t('Log in to play the battle pass.') }) };
	if (!hit(`battlepass:${event.locals.user.id}`, 40, 60_000)) return { t, error: fail(429, { error: t('Too many requests. Please wait a minute and try again.') }) };
	return { t, error: null, user: event.locals.user };
};

const failed = (t: (text: string, values?: Record<string, string | number>) => string, cause: unknown) => {
	if (cause instanceof BattlePassError) {
		const values = Object.fromEntries(Object.entries(cause.values).map(([key, value]) => [key, typeof value === 'string' ? t(value.charAt(0).toUpperCase() + value.slice(1)) : value]));
		return fail(422, { error: t(cause.message, values) });
	}
	throw cause;
};

const reward = (t: (text: string) => string, item: { type: RewardType; amount: number; label: string }) => rewardName(item, t);

export const actions: Actions = {
	claim: async (event) => {
		const { t, error: refused, user } = await guard(event);
		if (refused) return refused;
		// A card can hold several rewards of one tier: all of them (at most 10).
		const ids = [...new Set((await event.request.formData()).getAll('reward').map(Number))].filter((id) => Number.isInteger(id) && id > 0).slice(0, 10);
		const claimed: string[] = [];
		for (const id of ids) {
			try {
				claimed.push(reward(t, await claimReward(user!.id, id, t('A battle pass reward'))));
			} catch (cause) {
				if (claimed.length === 0) return failed(t, cause);
				return { claimed, warning: cause instanceof BattlePassError ? t(cause.message, cause.values) : null };
			}
		}
		return { claimed };
	},
	claimAll: async (event) => {
		const { t, error: refused, user } = await guard(event);
		if (refused) return refused;
		try {
			const result = await claimAll(user!.id, t('A battle pass reward'));
			if (result.error && result.claimed.length === 0) return failed(t, result.error);
			return { claimed: result.claimed.map((each) => reward(t, each)), warning: result.error ? t(result.error.message) : null };
		} catch (cause) {
			return failed(t, cause);
		}
	},
	mission: async (event) => {
		const { t, error: refused, user } = await guard(event);
		if (refused) return refused;
		const id = Number((await event.request.formData()).get('mission'));
		try {
			const { xp } = await claimMission(user!.id, id);
			return { xp };
		} catch (cause) {
			return failed(t, cause);
		}
	},
	gold: async (event) => {
		const { t, error: refused, user } = await guard(event);
		if (refused) return refused;
		try {
			await buyGold(user!.id);
			return { gold: true };
		} catch (cause) {
			return failed(t, cause);
		}
	}
};
