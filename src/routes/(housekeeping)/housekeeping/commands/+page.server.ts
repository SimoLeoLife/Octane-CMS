import { commandLog, pageOf } from '#lib/server/housekeeping/moderation.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const player = (url.searchParams.get('player') ?? '').trim().slice(0, 50);
	const command = (url.searchParams.get('command') ?? '').trim().slice(0, 50);
	const page = pageOf(url.searchParams.get('page'));

	return { player, command, page, ...(await commandLog(player, command, page)) };
};
