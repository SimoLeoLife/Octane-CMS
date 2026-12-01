import { error, fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { RankError, rankList, readRankLook, reloadEmulator, updateRankLook } from '#lib/server/housekeeping/hotel.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ params, locals }) => {
	const rank = (await rankList()).find((each) => each.id === Number(params.id));

	if (!rank) error(404, 'Rank not found');

	return { rank, mayEdit: rank.id <= (locals.user?.rank ?? 0) };
};

export const actions: Actions = {
	default: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);
		const result = readRankLook(await event.request.formData());

		if ('errors' in result) return fail(422, { errors: result.errors });

		try {
			await updateRankLook(event.locals.user!.rank, Number(event.params.id), result.values);
		} catch (problem) {
			if (problem instanceof RankError) return fail(422, { errors: { form: t(problem.message) } as Record<string, string> });
			throw problem;
		}

		const reload = await reloadEmulator('permissions');
		await audit(event, 'rank.update', event.params.id, { ...result.values, reload });

		return { success: reload === 'reloaded' ? t('Saved; the hotel uses it now.') : t('Saved; the hotel uses it after its next restart (it could not be reached to reload).') };
	}
};
