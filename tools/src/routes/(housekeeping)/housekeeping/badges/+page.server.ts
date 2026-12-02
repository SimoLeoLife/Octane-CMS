import { fail } from '@sveltejs/kit';
import { BadgeError, deleteDrawnBadge, drawnBadgePage, setPublished, updateDrawnBadgeTexts } from '#lib/server/drawnBadges.ts';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

const FILTERS = ['pending', 'published', 'all'] as const;

export const load: PageServerLoad = async ({ url }) => {
	const requested = url.searchParams.get('show') ?? 'pending';
	const filter = (FILTERS as readonly string[]).includes(requested) ? (requested as (typeof FILTERS)[number]) : 'pending';
	const page = Math.max(1, Math.min(10_000, Number.parseInt(url.searchParams.get('page') ?? '1', 10) || 1));

	return { filter, ...(await drawnBadgePage(filter, page)) };
};

const t = (event: RequestEvent, text: string, replacements?: Record<string, string | number>) => translate(event.locals.locale, text, replacements);

const publish = (published: boolean) => async (event: RequestEvent) => {
	const id = Number((await event.request.formData()).get('id')) || 0;
	const result = await setPublished(id, published);

	if (!result) return fail(404, { error: t(event, 'Not found') });

	await audit(event, published ? 'badge.publish' : 'badge.unpublish', id, { texts: result.texts });

	const done = published ? t(event, 'The badge is published and given to its owner.') : t(event, 'The badge is unpublished and taken back.');

	return result.texts === 'failed' ? { success: done, error: t(event, 'The external texts file could not be updated (see the server log).') } : { success: done };
};

export const actions: Actions = {
	publish: publish(true),
	unpublish: publish(false),
	update: async (event) => {
		const form = await event.request.formData();
		const id = Number(form.get('id')) || 0;

		try {
			if (!(await updateDrawnBadgeTexts(id, String(form.get('name') ?? ''), String(form.get('description') ?? '')))) return fail(404, { error: t(event, 'Not found') });
		} catch (failure) {
			if (failure instanceof BadgeError) return fail(422, { error: t(event, failure.message, failure.replacements) });
			throw failure;
		}

		await audit(event, 'badge.update', id, { name: form.get('name'), description: form.get('description') });
		return { success: t(event, 'Saved.') };
	},
	delete: async (event) => {
		const id = Number((await event.request.formData()).get('id')) || 0;

		if (!(await deleteDrawnBadge(id))) return fail(404, { error: t(event, 'Not found') });

		await audit(event, 'badge.delete', id);
		return { success: t(event, 'The badge has been deleted.') };
	}
};
