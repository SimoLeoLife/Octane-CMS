import { fail, redirect } from '@sveltejs/kit';
import { pageNumber, photoPage, togglePhotoLike } from '#lib/server/community.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad } from './$types';

/** Photos players published to the web (camera "publish"), open to guests as well. */
export const load: PageServerLoad = async ({ url, locals }) => await photoPage(pageNumber(url.searchParams.get('page')), 12, locals.user?.id ?? null);

export const actions: Actions = {
	/** Like a photo, or take the like back (one like per player per photo). */
	like: async ({ request, locals }) => {
		const user = locals.user ?? redirect(303, '/community/photos');
		if (!hit(`photo-like:${user.id}`, 30, 60_000)) return fail(429, { error: translate(locals.locale, 'Too many attempts. Please wait a minute and try again.') });

		const photoId = Number((await request.formData()).get('photo_id'));
		if (!Number.isInteger(photoId) || photoId < 1 || !(await togglePhotoLike(user.id, photoId))) return fail(404, { error: translate(locals.locale, 'Photo not found') });
		return { ok: true };
	}
};
