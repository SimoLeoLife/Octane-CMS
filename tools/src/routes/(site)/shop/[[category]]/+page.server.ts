import { env } from '#lib/server/env.ts';
import { money, shopCatalog } from '#lib/server/shop.ts';
import { buyAction, shopWallet, voucherAction } from '#lib/server/shopActions.ts';
import type { Actions, PageServerLoad } from './$types';

/** Guests may look around; buying asks them to log in first. */
export const load: PageServerLoad = async (event) => {
	const [catalog, wallet] = await Promise.all([shopCatalog(event.params.category ?? null), shopWallet(event)]);

	return {
		...catalog,
		...wallet,
		/** ISO code of the shop's money (SHOP_CURRENCY), for themes that draw the amount and the symbol apart. */
		currency: env.shopCurrency,
		prices: Object.fromEntries(catalog.packages.map((item) => [item.id, money(item.price, event.locals.locale)]))
	};
};

export const actions: Actions = { buy: buyAction, voucher: voucherAction };
