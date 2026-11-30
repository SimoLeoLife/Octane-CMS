import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { adsUrl, ContentError, deleteAd, listAds, MAX_AD_BYTES, uploadAd } from '#lib/server/housekeeping/hotelContent.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => ({ url: await adsUrl(), ...(await listAds()) });

export const actions: Actions = {
	upload: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);

		if (!hit(`ad-upload:${event.locals.user!.id}`, 30, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		const form = await event.request.formData();
		const file = form.get('image');

		if (!(file instanceof File) || file.size === 0) return fail(422, { error: t('Choose a picture.') });
		if (file.size > MAX_AD_BYTES) return fail(422, { error: t('Room ads are PNG, GIF or JPEG pictures of at most 2 MB and 2048 x 2048 pixels.') });

		try {
			const saved = await uploadAd(Buffer.from(await file.arrayBuffer()), String(form.get('name') ?? '').trim(), form.has('replace'));
			await audit(event, 'ad.upload', saved, { bytes: file.size, replaced: form.has('replace') });
			return { success: t('The picture has been uploaded.'), file: saved };
		} catch (problem) {
			if (problem instanceof ContentError) return fail(422, { error: t(problem.message) });
			throw problem;
		}
	},
	delete: async (event) => {
		const file = String((await event.request.formData()).get('file') ?? '');
		if (!(await deleteAd(file))) return fail(404, { error: translate(event.locals.locale, 'This picture is no longer there.') });
		await audit(event, 'ad.delete', file, {});
		return { success: translate(event.locals.locale, 'The picture has been deleted.') };
	}
};
