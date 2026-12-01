import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { ContentError, deleteFilterWord, filterWords, MAX_MUTE_SECONDS, readFilterWord, saveFilterWord } from '#lib/server/housekeeping/hotelContent.ts';
import { reloadEmulator, type ReloadResult } from '#lib/server/housekeeping/hotel.ts';
import { pageOf } from '#lib/server/housekeeping/moderation.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const search = (url.searchParams.get('q') ?? '').trim().slice(0, 100);
	const page = pageOf(url.searchParams.get('page'));
	return { search, page, maxMute: MAX_MUTE_SECONDS, ...(await filterWords(search, page)) };
};

const done = (event: RequestEvent, reload: ReloadResult, text: string) =>
	`${translate(event.locals.locale, text)} ${translate(event.locals.locale, reload === 'reloaded' ? 'The hotel uses it now.' : 'The hotel uses it after its next restart (the emulator could not be reached to reload).')}`;

const save = (editing: boolean) => async (event: RequestEvent) => {
	const t = (text: string) => translate(event.locals.locale, text);
	const form = await event.request.formData();
	const original = editing ? String(form.get('original') ?? '') : null;
	const read = readFilterWord(form);

	if ('error' in read) return fail(422, { error: t(read.error), original });

	try {
		await saveFilterWord(read.word, original);
	} catch (problem) {
		if (problem instanceof ContentError) return fail(422, { error: t(problem.message), original });
		throw problem;
	}

	const reload = await reloadEmulator('wordfilter');
	await audit(event, editing ? 'wordfilter.update' : 'wordfilter.add', read.word.key.slice(0, 255), { ...read.word, original, reload });
	return { success: done(event, reload, editing ? 'The word has been saved.' : 'The word has been added.') };
};

export const actions: Actions = {
	add: save(false),
	update: save(true),
	delete: async (event) => {
		const key = String((await event.request.formData()).get('key') ?? '');
		if ((await deleteFilterWord(key)) === 0) return fail(404, { error: translate(event.locals.locale, 'This word is no longer in the filter.') });
		const reload = await reloadEmulator('wordfilter');
		await audit(event, 'wordfilter.delete', key.slice(0, 255), { reload });
		return { success: done(event, reload, 'The word has been removed.') };
	}
};
