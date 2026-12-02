import { error, json } from '@sveltejs/kit';
import { translate } from '#lib/server/i18n/translate.ts';
import { paymentsEnabled, wallet } from '#lib/server/payments.ts';
import type { RequestHandler } from './$types';

export const GET: RequestHandler = async ({ locals }) => {
	if (!paymentsEnabled()) error(404);
	if (!locals.user) error(401);

	return json({ success: true, currencies: await wallet(locals.user.id, (text) => translate(locals.locale, text)) }, { headers: { 'cache-control': 'no-store' } });
};
