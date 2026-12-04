import { fail, redirect } from '@sveltejs/kit';
import { clearPendingTwoFactor, completeLogin, pendingTwoFactor } from '#lib/server/auth/login.ts';
import { twoFactorWait, verifyTwoFactor } from '#lib/server/auth/twoFactor.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';
import { playerHome } from '#lib/server/themeSettings.ts';

export const load: PageServerLoad = ({ cookies, locals }) => {
	if (locals.user) redirect(303, playerHome());
	if (pendingTwoFactor(cookies) === null) redirect(303, '/');
};

export const actions: Actions = {
	default: async (event) => {
		const userId = pendingTwoFactor(event.cookies);
		const t = (text: string) => translate(event.locals.locale, text);

		if (userId === null) redirect(303, '/');

		if (!hit(`two-factor:${userId}`, 5, 60_000)) {
			return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });
		}

		// Ten wrong codes in 15 minutes, counted in the database (a restart does not reset them).
		const wait = await twoFactorWait(userId);
		if (wait > 0) {
			return fail(429, { error: translate(event.locals.locale, 'Too many login attempts. Please try again in :seconds seconds.', { seconds: wait }) });
		}

		const form = await event.request.formData();
		const valid = await verifyTwoFactor(userId, {
			code: String(form.get('code') ?? ''),
			recoveryCode: String(form.get('recovery_code') ?? '')
		}).catch(() => false);

		if (!valid) {
			return fail(422, { error: t('The provided two factor authentication code was invalid.') });
		}

		clearPendingTwoFactor(event.cookies);
		await completeLogin(event, userId, true);
		redirect(303, playerHome());
	}
};
