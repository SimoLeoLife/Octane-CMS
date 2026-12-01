import { error, fail, redirect } from '@sveltejs/kit';
import { apply, ApplicationError, openPositions } from '#lib/server/applications.ts';
import { clientIp } from '#lib/server/auth/login.ts';
import { verifyCaptchas, captchaConfig } from '#lib/server/captcha.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals, params }) => {
	if (!locals.user) redirect(303, '/');

	const [position] = await openPositions('rank', locals.user.id, Number(params.position) || 0);

	if (!position) error(404, 'This position is not open.');

	return { position, captcha: await captchaConfig() };
};

export const actions: Actions = {
	default: async (event) => {
		const user = event.locals.user ?? redirect(303, '/');
		const t = (text: string) => translate(event.locals.locale, text);

		if (!hit(`apply:${user.id}`, 5, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		const form = await event.request.formData();

		if (!(await verifyCaptchas(form, clientIp(event)))) return fail(422, { error: t('The captcha was not completed. Please try again.') });

		try {
			await apply(user.id, 'rank', Number(event.params.position) || 0, String(form.get('content') ?? ''));
		} catch (failure) {
			if (failure instanceof ApplicationError) return fail(422, { error: t(failure.message) });
			throw failure;
		}

		redirect(303, '/community/staff-applications?applied');
	}
};
