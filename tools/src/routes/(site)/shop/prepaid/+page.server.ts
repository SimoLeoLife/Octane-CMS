import { shopWallet, voucherAction } from '#lib/server/shopActions.ts';
import type { Actions, PageServerLoad } from './$types';

/** Vouchers (prepaid codes) and PayPal top-ups of the website balance. */
export const load: PageServerLoad = async (event) => await shopWallet(event);

export const actions: Actions = { voucher: voucherAction };
