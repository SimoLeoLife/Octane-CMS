import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { deletePhoto, pageOf, photoList, setPhotoVisible, type PhotoFilter } from '#lib/server/housekeeping/moderation.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

const FILTERS: PhotoFilter[] = ['visible', 'hidden', 'all'];

export const load: PageServerLoad = async ({ url }) => {
	const requested = url.searchParams.get('show') as PhotoFilter | null;
	const filter = requested && FILTERS.includes(requested) ? requested : 'all';
	const player = (url.searchParams.get('player') ?? '').trim().slice(0, 50);
	const page = pageOf(url.searchParams.get('page'));

	return { filter, player, page, ...(await photoList(filter, player, page)) };
};

const photoId = async (event: RequestEvent) => Number((await event.request.formData()).get('id')) || 0;

const visibility = (visible: boolean) => async (event: RequestEvent) => {
	const id = await photoId(event);
	const result = await setPhotoVisible(id, visible);

	if (Number(result.numUpdatedRows) === 0) return fail(404, { error: translate(event.locals.locale, 'Not found') });

	await audit(event, visible ? 'photo.show' : 'photo.hide', id);
	return { success: translate(event.locals.locale, visible ? 'The photo is on the website again.' : 'The photo is hidden from the website.') };
};

export const actions: Actions = {
	hide: visibility(false),
	show: visibility(true),
	delete: async (event) => {
		const id = await photoId(event);
		const result = await deletePhoto(id);

		if (Number(result.numDeletedRows) === 0) return fail(404, { error: translate(event.locals.locale, 'Not found') });

		await audit(event, 'photo.delete', id);
		return { success: translate(event.locals.locale, 'The photo has been deleted.') };
	}
};
