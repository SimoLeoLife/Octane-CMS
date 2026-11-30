import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { DEFAULT_LOGO, LOGO_FONTS, resetLogo, useGeneratedLogo } from '#lib/server/logoGenerator.ts';
import { hit } from '#lib/server/ratelimit.ts';
import { setting } from '#lib/server/settings.ts';
import { UploadError } from '#lib/server/uploads.ts';
import type { Actions, PageServerLoad } from './$types';

/** The logo creator (generate_logo; the housekeeping guard already checked it). */
export const load: PageServerLoad = async () => ({
	fonts: LOGO_FONTS,
	current: await setting('cms_logo', DEFAULT_LOGO),
	header: await setting('cms_header'),
	defaultLogo: DEFAULT_LOGO
});

export const actions: Actions = {
	use: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);

		if (!hit(`logo:${event.locals.user!.id}`, 10, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		const file = (await event.request.formData()).get('logo');

		if (!(file instanceof File)) return fail(422, { error: t('Something went wrong') });

		try {
			await audit(event, 'setting.update', 'cms_logo', await useGeneratedLogo(file));
		} catch (failure) {
			if (failure instanceof UploadError) return fail(422, { error: t(failure.message) });
			throw failure;
		}

		return { success: t('The new logo is on the website.') };
	},
	reset: async (event) => {
		await audit(event, 'setting.update', 'cms_logo', await resetLogo());
		return { success: translate(event.locals.locale, 'The default logo is back.') };
	}
};
