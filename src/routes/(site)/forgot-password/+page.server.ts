import { fail, redirect } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { requestPasswordReset } from '#lib/server/auth/passwordReset.ts';
import { verifyCaptchas } from '#lib/server/captcha.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { mailConfigured } from '#lib/server/mail.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';
import { playerHome } from '#lib/server/themeSettings.ts';

export const load: PageServerLoad = ({ locals, url }) => {
	if (locals.user) redirect(303, playerHome());

	return { expired: url.searchParams.has('expired'), mailConfigured: mailConfigured() };
};

export const actions: Actions = {
	default: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);
		const form = await event.request.formData();
		const mail = String(form.get('mail') ?? '').trim();

		if (!mail || mail.length > 255 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) {
			return fail(422, { mail, error: t('The mail field must be a valid email address.') });
		}

		if (!hit(`forgot:${ipBucket(clientIp(event))}`, 6, 60_000)) {
			return fail(429, { mail, error: t('Too many attempts. Please wait a minute and try again.') });
		}

		// The bot check (when its keys are in .env), so a script cannot flood addresses with reset mails.
		if (!(await verifyCaptchas(form, clientIp(event)))) {
			return fail(422, { mail, error: t('The captcha was not completed. Please try again.') });
		}

		// Not waited for: the answer comes as fast for an unknown address as for one with an account (which also
		// writes the token and talks to the mail server), and a failing mail server does not show either.
		void requestPasswordReset(mail, {
			subject: t('Reset Password'),
			heading: t('Reset your password'),
			body: t('Click the link to reset your password:'),
			button: t('Reset Password')
		}).catch((error) => console.error('Password reset mail failed', error));

		return { sent: true, message: t('We have e-mailed your password reset link!') };
	}
};
