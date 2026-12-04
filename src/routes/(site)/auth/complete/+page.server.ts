import { fail, redirect } from '@sveltejs/kit';
import { randomBytes } from 'node:crypto';
import { clientIp, completeLogin } from '#lib/server/auth/login.ts';
import { hashPassword } from '#lib/server/auth/password.ts';
import { containsFilteredWord, createPlayer, phpRegex, REGISTRATION_LOOKS, RegistrationError, validateRegistration, type FieldErrors } from '#lib/server/auth/registration.ts';
import { link, linkedUser } from '#lib/server/auth/social.ts';
import { clearSignup, pendingSignup } from '#lib/server/auth/socialFlow.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import { setting } from '#lib/server/settings.ts';
import type { Actions, PageServerLoad } from './$types';
import { playerHome } from '#lib/server/themeSettings.ts';

/** What went wrong with a social sign-in; only these fixed texts are ever shown. */
const NOTICES = {
	exists: 'An account with this email address already exists. Log in with your username and password, then connect this sign-in under Account settings.',
	closed: 'Registration is disabled.',
	cancelled: 'The sign-in was cancelled.',
	failed: 'The sign-in did not work. Please try again.'
} as const;

/** A name to suggest from the provider's display name ("Anna de Vries" -> "AnnadeVries"), or empty. */
const suggestName = (name: string | null) => (name ?? '').normalize('NFKD').replace(/[^A-Za-z0-9]/g, '').slice(0, 15);

export const load: PageServerLoad = async ({ locals, cookies, url }) => {
	if (locals.user) redirect(303, playerHome());

	const notice = url.searchParams.get('notice') ?? '';
	const pending = pendingSignup(cookies);

	if (notice in NOTICES || !pending) {
		return { notice: NOTICES[(notice in NOTICES ? notice : 'failed') as keyof typeof NOTICES], signup: null, looks: REGISTRATION_LOOKS, requiresBetaCode: false };
	}

	return {
		notice: null,
		signup: { provider: pending.provider, mail: pending.email ?? '', username: suggestName(pending.name) },
		looks: REGISTRATION_LOOKS,
		requiresBetaCode: (await setting('requires_beta_code')) === '1'
	};
};

/** A password nobody knows (the player signs in with the provider, or sets one through "forgot password"). */
const unusablePassword = () => `${randomBytes(24).toString('base64url')}aA1!`;

export const actions: Actions = {
	default: async (event) => {
		const t = (text: string, replacements?: Record<string, string | number>) => translate(event.locals.locale, text, replacements);
		const pending = pendingSignup(event.cookies);

		if (!pending || event.locals.user) redirect(303, '/auth/complete?notice=failed');

		const form = await event.request.formData();
		const field = (name: string) => String(form.get(name) ?? '').trim();
		const password = unusablePassword();
		const input = {
			username: field('username'),
			mail: field('mail'),
			password,
			passwordConfirmation: password,
			terms: form.get('terms') !== null,
			gender: field('gender') === 'F' ? 'F' : 'M',
			look: field('look'),
			betaCode: field('beta_code'),
			referralCode: ''
		};
		const values = { username: input.username, mail: input.mail, gender: input.gender, look: input.look, beta_code: input.betaCode };
		const failed = (status: number, errors: FieldErrors) =>
			fail(status, { values, errors: Object.fromEntries(Object.entries(errors).map(([key, text]) => [key, t(text, { hotel: '' })])) as FieldErrors });
		const ip = clientIp(event);

		if (!ip) return failed(400, { registration: 'Your IP address seems to be invalid' });
		if (!hit(`register:${ipBucket(ip)}`, 5, 60_000)) return failed(429, { registration: 'Too many attempts. Please wait a minute and try again.' });

		const errors = validateRegistration(input, phpRegex(await setting('username_regex')));

		if (!errors.username && (await containsFilteredWord(input.username))) {
			errors.username = t('You entered something that is not allowed on :hotel', { hotel: await setting('hotel_name', 'the hotel') });
		}
		if ((await setting('requires_beta_code')) === '1' && !input.betaCode) errors.beta_code = 'The beta code field is required.';
		if (Object.keys(errors).length > 0) return failed(422, errors);

		// Someone connected this sign-in to an account in the meantime.
		if ((await linkedUser(pending.provider, pending.subject)) !== null) {
			clearSignup(event.cookies);
			redirect(303, '/auth/complete?notice=failed');
		}

		let userId: number;

		try {
			userId = await createPlayer(input, await hashPassword(password), ip);
		} catch (error) {
			if (error instanceof RegistrationError) return failed(422, error.errors);
			throw error;
		}

		await link(userId, { provider: pending.provider, subject: pending.subject, email: pending.email, emailVerified: true, name: pending.name });
		clearSignup(event.cookies);
		await completeLogin(event, userId, false);
		redirect(303, playerHome());
	}
};
