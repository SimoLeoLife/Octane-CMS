import { error, json } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { env } from '#lib/server/env.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { PaymentError, payPlayer, paymentsEnabled, wallet } from '#lib/server/payments.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { RequestHandler } from './$types';

/** The pay window's payment (client-pay.js): JSON in, { success, message, currencies } out. */
export const POST: RequestHandler = async (event) => {
	const { locals, request } = event;

	if (!paymentsEnabled()) error(404);
	if (!locals.user) error(401);

	// Only this site's own pages may pay: the browser always sends Origin on a POST.
	if (request.headers.get('origin') !== new URL(env.origin).origin || !request.headers.get('content-type')?.startsWith('application/json')) {
		error(403, 'Cross-site requests are not allowed');
	}

	const t = (text: string, replacements?: Record<string, string | number>) => translate(locals.locale, text, replacements);

	if (!hit(`pay:${locals.user.id}`, env.paymentsPerMinute, 60_000)) {
		return json({ success: false, message: t('Too many attempts. Please wait a minute and try again.') }, { status: 429 });
	}

	const body = (await request.json().catch(() => null)) as { recipient?: unknown; currency?: unknown; amount?: unknown } | null;
	const recipient = typeof body?.recipient === 'string' ? body.recipient.slice(0, 50) : '';
	const currency = typeof body?.currency === 'string' ? body.currency.slice(0, 20) : '';
	const amount = typeof body?.amount === 'number' ? body.amount : Number.NaN;

	if (!recipient) return json({ success: false, message: t('Choose the player you want to pay.') }, { status: 422 });

	try {
		const result = await payPlayer({ id: locals.user.id, username: locals.user.username }, recipient, currency, amount, clientIp(event), t);

		return json({
			success: true,
			message: t('You paid :amount :currency to :name.', { amount: result.amount.toLocaleString(locals.locale), currency: t(result.currency), name: result.recipient }),
			currencies: await wallet(locals.user.id, t)
		});
	} catch (failure) {
		if (failure instanceof PaymentError) {
			const replacements = Object.fromEntries(Object.entries(failure.replacements).map(([key, value]) => [key, typeof value === 'number' ? value.toLocaleString(locals.locale) : key === 'currency' ? t(value) : value]));
			return json({ success: false, message: t(failure.message, replacements) }, { status: failure.status });
		}

		throw failure;
	}
};
