import { error, fail, redirect } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { calendarSupport, campaignForEdit, readCampaign, saveCampaign } from '#lib/server/housekeeping/calendar.ts';
import { reloadEmulator } from '#lib/server/housekeeping/hotel.ts';
import type { Actions, PageServerLoad } from './$types';

/** /housekeeping/emulator/calendar/new or /<id>. */
const campaignId = (param: string): number | null => (param === 'new' ? null : Number(param) > 0 ? Number(param) : error(404, 'Not found'));

const firstOfNextMonth = () => {
	const now = new Date();
	const next = new Date(now.getFullYear(), now.getMonth() + 1, 1);
	return `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}-01`;
};

export const load: PageServerLoad = async ({ params, url }) => {
	const support = await calendarSupport();
	if (!support.tables) redirect(303, '/housekeeping/emulator/calendar');
	const id = campaignId(params.id);
	const campaign =
		id === null
			? { id: null, name: '', image: '', starts_on: firstOfNextMonth(), total_days: 24, lock_expired: true, enabled: false, rewards: [] }
			: ((await campaignForEdit(id, support.days)) ?? error(404, 'Not found'));
	return { campaign, days: support.days, saved: url.searchParams.get('saved'), reload: url.searchParams.get('reload') };
};

export const actions: Actions = {
	default: async (event) => {
		const id = campaignId(event.params.id);
		const support = await calendarSupport();
		const { values, rewards, errors } = readCampaign(await event.request.formData());
		if (Object.keys(errors).length) return fail(422, { values: { ...values, id, rewards }, errors });

		const saved = await saveCampaign(id, values, rewards, support.days);
		const reload = await reloadEmulator('calendar');
		await audit(event, id === null ? 'emulator.calendar.create' : 'emulator.calendar.update', saved, { name: values.name, rewards: rewards.length, reload });
		redirect(303, `/housekeeping/emulator/calendar/${saved}?saved=1&reload=${reload}`);
	}
};
