import { error, json } from '@sveltejs/kit';
import { HOME_ITEM_TYPES, shopItems, type HomeItemType } from '#lib/server/homes.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { RequestHandler } from './$types';

/** The home shop's items of one sticker category (?category=id) or one type (?type=n|w|b), for the home editor. */
export const GET: RequestHandler = async ({ locals, url }) => {
	if (!locals.user) error(401);
	if (!hit(`home-shop:${locals.user.id}`, 120, 60_000)) error(429);

	const category = Number(url.searchParams.get('category'));
	const type = url.searchParams.get('type') as HomeItemType | null;

	if (Number.isSafeInteger(category) && category > 0) return json(await shopItems({ category }));
	if (type && HOME_ITEM_TYPES.includes(type) && type !== 's') return json(await shopItems({ type }));

	error(400);
};
