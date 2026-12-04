import { fail, redirect } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { passwordProblems } from '#lib/server/auth/registration.ts';
import { resetPassword, resetTokenOwner } from '#lib/server/auth/passwordReset.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';
import { playerHome } from '#lib/server/themeSettings.ts';

export const load: PageServerLoad = async ({ locals, params }) => {
	if (locals.user) redirect(303, playerHome());
	if ((await resetTokenOwner(params.token)) === null) redirect(303, '/forgot-password?expired');
};

export const actions: Actions = {
	default: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);

		if (!hit(`reset:${ipBucket(clientIp(event))}`, 6, 60_000)) {
			return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });
		}

		const form = await event.request.formData();
		const password = String(form.get('password') ?? '');
		const problem = passwordProblems(password)[0];

		if (problem) return fail(422, { error: t(problem) });
		if (password !== String(form.get('password_confirmation') ?? '')) return fail(422, { error: t('The password field confirmation does not match.') });
		if (password.length > 200) return fail(422, { error: t('The password field must not be greater than 200 characters.') });

		if (!(await resetPassword(event.params.token, password))) redirect(303, '/forgot-password?expired');

		redirect(303, '/?reset');
	}
};
