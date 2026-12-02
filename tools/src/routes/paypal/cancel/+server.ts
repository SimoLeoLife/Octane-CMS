import { redirect } from '@sveltejs/kit';
import { cancelTopUp } from '#lib/server/paypal.ts';
import type { RequestHandler } from './$types';

/** The player cancelled on PayPal. */
export const GET: RequestHandler = async ({ locals, url }) => {
	if (!locals.user) redirect(303, '/');

	const order = url.searchParams.get('token') ?? '';
	if (/^[A-Za-z0-9-]{1,64}$/.test(order)) await cancelTopUp(locals.user.id, order);

	redirect(303, '/shop?paypal=cancelled');
};
