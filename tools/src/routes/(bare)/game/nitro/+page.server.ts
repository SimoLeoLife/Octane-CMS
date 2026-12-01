import { error, redirect } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { CLIENT_LANGUAGE_COOKIE, CLIENT_LANGUAGES, nitroUrl, resolveClientLanguage } from '#lib/server/client.ts';
import { paymentsEnabled } from '#lib/server/payments.ts';
import type { PageServerLoad } from './$types';

/** Plain HTML: the overlay's own scripts (/assets/js/client-*.js) run on it, and every visit issues a new ticket. */
export const csr = false;

export const load: PageServerLoad = async (event) => {
	const user = event.locals.user;

	if (!user) redirect(303, '/');

	// ?lang=xx is remembered for a year; without it the last choice is used.
	const chosen = resolveClientLanguage(event.url.searchParams.get('lang'));
	const language = chosen ?? resolveClientLanguage(event.cookies.get(CLIENT_LANGUAGE_COOKIE));

	if (chosen) {
		event.cookies.set(CLIENT_LANGUAGE_COOKIE, chosen, { path: '/', httpOnly: false, sameSite: 'lax', maxAge: 365 * 24 * 3600 });
	}

	const room = Number.parseInt(event.url.searchParams.get('room') ?? '', 10);
	const url = await nitroUrl(user.id, clientIp(event), language, Number.isSafeInteger(room) && room > 0 ? room : null);

	if (!url) error(503, 'The game client is not configured correctly.');

	event.setHeaders({ 'cache-control': 'no-store' });

	return { nitroUrl: url, clientLanguage: language, clientLanguages: CLIENT_LANGUAGES, payments: paymentsEnabled() };
};
