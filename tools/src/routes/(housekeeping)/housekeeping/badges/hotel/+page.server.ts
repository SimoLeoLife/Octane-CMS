import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { HotelBadgeError, searchBadges, setBadgeTexts, uploadBadge, type BadgeImage } from '#lib/server/housekeeping/hotelBadges.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const search = (url.searchParams.get('q') ?? '').trim().slice(0, 50);
	return { search, ...(await searchBadges(search)) };
};

const t = (event: RequestEvent, text: string) => translate(event.locals.locale, text);

const textsMessage = (event: RequestEvent, result: 'updated' | 'skipped' | 'failed') =>
	result === 'updated' ? '' : result === 'skipped' ? ` ${t(event, 'Its name was not saved: NITRO_EXTERNAL_TEXTS_FILE is not set.')}` : ` ${t(event, 'Its name could not be saved in the external texts file (see the server log).')}`;

export const actions: Actions = {
	upload: async (event) => {
		if (!hit(`badge-upload:${event.locals.user!.id}`, 30, 60_000)) return fail(429, { error: t(event, 'Too many attempts. Please wait a minute and try again.') });

		const form = await event.request.formData();
		const code = String(form.get('code') ?? '').trim();
		const file = form.get('gif');
		const pixels = String(form.get('pixels') ?? '');
		let image: BadgeImage;

		if (file instanceof File && file.size > 0) {
			image = { gif: Buffer.from(await file.arrayBuffer()) };
		} else if (pixels && pixels.length < 220_000 && /^[A-Za-z0-9+/]+={0,2}$/.test(pixels)) {
			image = { pixels: new Uint8Array(Buffer.from(pixels, 'base64')), width: Number(form.get('width')) || 0, height: Number(form.get('height')) || 0 };
		} else {
			return fail(422, { error: t(event, 'Choose a picture for the badge.') });
		}

		try {
			await uploadBadge(code, image, form.has('replace'));
			const name = String(form.get('name') ?? '');
			const description = String(form.get('description') ?? '');
			const texts = name || description ? await setBadgeTexts(code, name, description) : 'updated';
			await audit(event, 'badge.upload', code, { replaced: form.has('replace'), name: name || null });
			return { success: `${t(event, 'The badge has been uploaded.')}${textsMessage(event, texts)}`, code };
		} catch (problem) {
			if (problem instanceof HotelBadgeError) return fail(422, { error: t(event, problem.message) });
			throw problem;
		}
	},
	texts: async (event) => {
		const form = await event.request.formData();
		const code = String(form.get('code') ?? '').trim();

		try {
			const result = await setBadgeTexts(code, String(form.get('name') ?? ''), String(form.get('description') ?? ''));
			if (result !== 'updated') return fail(422, { error: textsMessage(event, result).trim() });
			await audit(event, 'badge.texts', code, { name: form.get('name'), description: form.get('description') });
			return { success: t(event, 'Saved.') };
		} catch (problem) {
			if (problem instanceof HotelBadgeError) return fail(422, { error: t(event, problem.message) });
			throw problem;
		}
	}
};
