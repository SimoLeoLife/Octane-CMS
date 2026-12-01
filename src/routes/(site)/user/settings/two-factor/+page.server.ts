import { error, fail, redirect } from '@sveltejs/kit';
import { checkPassword } from '#lib/server/auth/password.ts';
import { confirmTwoFactor, disableTwoFactor, enableTwoFactor, twoFactorState } from '#lib/server/auth/twoFactorSetup.ts';
import { endOtherSessions } from '#lib/server/auth/session.ts';
import { db } from '#lib/server/database.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import { setting } from '#lib/server/settings.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

export const load: PageServerLoad = async ({ locals, setHeaders }) => {
	if (!locals.user) redirect(303, '/');

	// The QR code and recovery codes must never be cached.
	setHeaders({ 'cache-control': 'no-store' });

	return { twoFactor: await twoFactorState(locals.user.id, locals.user.username, await setting('hotel_name', 'Hotel')) };
};

const user = (event: RequestEvent) => {
	if (!event.locals.user) error(401);
	return event.locals.user;
};

/** Turning two-factor on or off needs the current password, as in AtomCMS. */
const passwordConfirmed = async (event: RequestEvent, password: string): Promise<boolean> => {
	const me = user(event);

	if (!hit(`confirm-password:${me.id}`, 5, 60_000)) return false;

	const row = await db().selectFrom('users').select('password').where('id', '=', me.id).executeTakeFirst();

	return (await checkPassword(password, row?.password)).valid;
};

export const actions: Actions = {
	enable: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);

		if (!(await passwordConfirmed(event, String((await event.request.formData()).get('current_password') ?? '')))) {
			return fail(422, { action: 'enable', error: t('The password is incorrect.') });
		}

		await enableTwoFactor(user(event).id);

		return { action: 'enable', success: t('Two-factor authentication has been enabled. Please scan the QR code to continue.') };
	},
	confirm: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);
		const me = user(event);

		if (!hit(`confirm-2fa:${me.id}`, 5, 60_000) || !(await confirmTwoFactor(me.id, String((await event.request.formData()).get('code') ?? '')))) {
			return fail(422, { action: 'confirm', error: t('The provided two factor authentication code was invalid.') });
		}

		// Sessions from before two-factor (another computer, a stolen cookie) end now: only this one stays.
		await endOtherSessions(me.id, event.locals.sessionId ?? undefined);

		return { action: 'confirm', success: t('Two-factor authentication has been confirmed.') };
	},
	disable: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);

		if (!(await passwordConfirmed(event, String((await event.request.formData()).get('current_password') ?? '')))) {
			return fail(422, { action: 'disable', error: t('The password is incorrect.') });
		}

		await disableTwoFactor(user(event).id);

		return { action: 'disable', success: t('Two-factor authentication has been disabled.') };
	}
};
