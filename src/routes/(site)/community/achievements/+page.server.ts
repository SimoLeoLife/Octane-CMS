import { error } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import { achievementPlayer, playerAchievements, scoreLeaderboard } from '#lib/server/achievements.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { PageServerLoad } from './$types';

/** Achievements (Theme settings → Achievements): a player's achievements per category (?user=name, else your own) and the best scores. */
export const load: PageServerLoad = async (event) => {
	const { locals, url } = event;
	if ((await themeValues())[themeName]?.achievements !== '1') error(404, 'Not found');

	const asked = (url.searchParams.get('user') ?? '').trim().slice(0, 50);
	// Looking up other players: at most 30 a minute per visitor, so nobody pages through every name.
	if (asked && asked.toLowerCase() !== locals.user?.username.toLowerCase() && !hit(`achievements:${ipBucket(clientIp(event))}`, 30, 60_000)) error(429, 'Too many requests. Please wait a minute and try again.');
	const name = asked || locals.user?.username || '';
	const [player, leaders] = await Promise.all([name ? achievementPlayer(name) : Promise.resolve(null), scoreLeaderboard(10)]);

	return {
		asked,
		player: player ? { username: player.username, look: player.look, motto: player.motto, score: player.score, rank: player.rank, me: player.id === locals.user?.id } : null,
		achievements: player ? await playerAchievements(player.id) : [],
		leaders
	};
};
