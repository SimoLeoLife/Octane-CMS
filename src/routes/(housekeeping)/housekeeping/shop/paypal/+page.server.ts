import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { reconcile, transactionPage, type PaypalStatus } from '#lib/server/paypal.ts';
import { money } from '#lib/server/shop.ts';
import type { Actions, PageServerLoad } from './$types';

const STATUSES = ['all', 'CREATED', 'COMPLETED', 'REVIEW', 'CANCELLED', 'VOIDED', 'REFUNDED'] as const;

export const load: PageServerLoad = async ({ url, locals }) => {
	const requested = url.searchParams.get('status') ?? 'all';
	const status = (STATUSES as readonly string[]).includes(requested) ? (requested as PaypalStatus | 'all') : 'all';
	const page = Math.max(1, Math.min(10_000, Number.parseInt(url.searchParams.get('page') ?? '1', 10) || 1));
	const result = await transactionPage(status, page);

	return {
		status,
		statuses: [...STATUSES],
		...result,
		rows: result.rows.map((row) => ({ ...row, money: money(row.amount, locals.locale), created_at: row.created_at?.toISOString() ?? null, credited_at: row.credited_at?.toISOString() ?? null }))
	};
};

export const actions: Actions = {
	reconcile: async (event) => {
		const order = String((await event.request.formData()).get('order') ?? '');
		const t = (text: string) => translate(event.locals.locale, text);

		if (!/^[A-Za-z0-9-]{1,64}$/.test(order)) return fail(422, { error: t('Not found') });

		try {
			const credited = await reconcile(order);
			await audit(event, 'paypal.reconcile', order, { credited });
			return { success: credited ? t('The payment was found and the balance has it.') : t('PayPal has no completed payment for this order (yet).') };
		} catch (error) {
			return fail(502, { error: `${t('PayPal could not be reached.')} ${(error as Error).message}` });
		}
	}
};
