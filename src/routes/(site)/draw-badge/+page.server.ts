import { fail, redirect } from '@sveltejs/kit';
import { BadgeError, buyDrawnBadge, DESCRIPTION_MAX, drawerPrice, drawerProblem, myDrawnBadges, NAME_MAX, readPixels } from '#lib/server/drawnBadges.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import { db } from '#lib/server/database.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	const [price, problem, mine] = await Promise.all([drawerPrice(), drawerProblem(), myDrawnBadges(locals.user.id)]);

	return { ...price, problem, mine, nameMax: NAME_MAX, descriptionMax: DESCRIPTION_MAX };
};

export const actions: Actions = {
	buy: async (event) => {
		const user = event.locals.user ?? redirect(303, '/');
		const t = (text: string, replacements?: Record<string, string | number>) => translate(event.locals.locale, text, replacements);

		if (!hit(`draw-badge:${user.id}`, 10, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		// At most 5 badges waiting for staff per player, so nobody fills the review queue.
		const waiting = Number((await db().selectFrom('website_drawbadges').select((eb) => eb.fn.countAll<number>().as('count')).where('user_id', '=', user.id).where('published', '=', 0).executeTakeFirst())?.count ?? 0);
		if (waiting >= 5) return fail(422, { error: t('You already have :count badges waiting for staff. Please wait until they are checked.', { count: waiting }) });

		const form = await event.request.formData();
		const pixels = readPixels(String(form.get('pixels') ?? ''));

		if (!pixels) return fail(422, { error: t('Please fill in the badge name, description, and draw something on the canvas.') });

		try {
			const badge = await buyDrawnBadge(user.id, pixels, String(form.get('name') ?? ''), String(form.get('description') ?? ''));
			const { currency } = await drawerPrice();

			return { success: t('badge_purchase_success', { currency: currency.charAt(0).toUpperCase() + currency.slice(1) }), url: badge.url };
		} catch (failure) {
			if (failure instanceof BadgeError) return fail(422, { error: t(failure.message, failure.replacements) });
			throw failure;
		}
	}
};
