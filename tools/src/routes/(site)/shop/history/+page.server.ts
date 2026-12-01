import { redirect } from '@sveltejs/kit';
import { money, shopHistory } from '#lib/server/shop.ts';
import { shopWallet } from '#lib/server/shopActions.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async (event) => {
	if (!event.locals.user) redirect(303, '/shop');

	const [history, wallet] = await Promise.all([shopHistory(event.locals.user.id), shopWallet(event)]);

	return { ...wallet, history: history.map((entry) => ({ ...entry, price: entry.amount === null ? null : money(entry.amount, event.locals.locale) })) };
};
