import { json } from '@sveltejs/kit';
import { env } from '#lib/server/env.ts';
import { handleWebhook, PaypalError, verifyWebhook } from '#lib/server/paypal.ts';
import type { RequestHandler } from './$types';

/**
 * PayPal's webhook (subscribe to CHECKOUT.ORDER.APPROVED and PAYMENT.CAPTURE.COMPLETED, put its id in
 * PAYPAL_WEBHOOK_ID). Every delivery is checked with PayPal before anything happens; PayPal retries on 5xx.
 */
export const POST: RequestHandler = async ({ request }) => {
	if (!env.paypalWebhookId) {
		console.error('[octane-cms] PayPal webhook received, but PAYPAL_WEBHOOK_ID is not set.');
		return json({ message: 'Webhook is not configured.' }, { status: 503 });
	}

	const body = await request.text();

	if (body.length > 256 * 1024) return json({ message: 'Too large.' }, { status: 413 });

	let event: Record<string, unknown>;
	try {
		event = JSON.parse(body);
	} catch {
		return json({ message: 'Invalid JSON.' }, { status: 400 });
	}

	try {
		if (!(await verifyWebhook(request.headers, event))) return json({ message: 'Invalid webhook signature.' }, { status: 400 });
	} catch (error) {
		console.warn('[octane-cms] PayPal webhook verification could not be completed', (error as Error).message);
		return json({ message: 'Verification unavailable.' }, { status: 503 });
	}

	try {
		await handleWebhook(event);
	} catch (error) {
		console.warn('[octane-cms] verified PayPal webhook could not be processed', { id: event.id, type: event.event_type, message: (error as Error).message });
		return json({ message: error instanceof PaypalError ? 'Webhook processing failed.' : 'Error.' }, { status: 503 });
	}

	return json({});
};
