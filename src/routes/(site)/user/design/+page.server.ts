import { fail, redirect } from '@sveltejs/kit';
import { activeDesign, answerOffer, DESIGN_MODES, type DesignMode, setDesignMode } from '#lib/server/designs.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';

/** Only the actions below: the page itself goes to the dashboard. */
export const load: PageServerLoad = () => redirect(303, '/user/me');

/** Back where the form was sent from (a path on this site), else the dashboard. */
const back = (form: FormData) => {
	const to = String(form.get('back') ?? '');
	return /^\/(?!\/)[^\s\\]*$/.test(to) ? to : '/user/me';
};

export const actions: Actions = {
	/** The player's answer to the live design: use it (accept) or keep the normal look (decline). */
	answer: async (event) => {
		const user = event.locals.user ?? redirect(303, '/');
		const t = (text: string) => translate(event.locals.locale, text);
		if (!hit(`design-answer:${user.id}`, 20, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		const form = await event.request.formData();
		const live = await activeDesign();
		// Only the offer that is live now can be answered.
		if (live && String(form.get('offer') ?? '') === live.offerKey) await answerOffer(user.id, live.offerKey, form.get('answer') === 'accept');

		redirect(303, back(form));
	},

	/** Whether the player follows the designs always, never, or when asked. */
	mode: async (event) => {
		const user = event.locals.user ?? redirect(303, '/');
		const t = (text: string) => translate(event.locals.locale, text);
		if (!hit(`design-mode:${user.id}`, 20, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		const form = await event.request.formData();
		const mode = String(form.get('mode') ?? '');
		if ((DESIGN_MODES as string[]).includes(mode)) await setDesignMode(user.id, mode as DesignMode);

		redirect(303, back(form));
	}
};
