import { error } from '@sveltejs/kit';
import { achievementPlayer, playerAchievements, scoreLeaderboard } from '#lib/server/achievements.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { PageServerLoad } from './$types';

/** Achievements (Theme settings → Achievements): a player's achievements per category (?user=name, else your own) and the best scores. */
export const load: PageServerLoad = async ({ locals, url }) => {
	if ((await themeValues())[themeName]?.achievements !== '1') error(404, 'Not found');

	const asked = (url.searchParams.get('user') ?? '').trim().slice(0, 50);
	const name = asked || locals.user?.username || '';
	const [player, leaders] = await Promise.all([name ? achievementPlayer(name) : Promise.resolve(null), scoreLeaderboard(10)]);

	return {
		asked,
		player: player ? { username: player.username, look: player.look, motto: player.motto, score: player.score, rank: player.rank, me: player.id === locals.user?.id } : null,
		achievements: player ? await playerAchievements(player.id) : [],
		leaders
	};
};
