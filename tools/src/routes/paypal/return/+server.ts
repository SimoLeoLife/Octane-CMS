import { redirect } from '@sveltejs/kit';
import { finishReturn } from '#lib/server/paypal.ts';
import type { RequestHandler } from './$types';

/** PayPal sends the player back here (?token=<order id>) after they approved the payment. */
export const GET: RequestHandler = async ({ locals, url }) => {
	if (!locals.user) redirect(303, '/');

	const order = url.searchParams.get('token') ?? '';
	const result = /^[A-Za-z0-9-]{1,64}$/.test(order) ? await finishReturn(locals.user.id, order) : 'failed';

	redirect(303, `/shop?paypal=${result}`);
};
