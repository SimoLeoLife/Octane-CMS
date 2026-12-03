import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { calendarSupport, deleteCampaign, listCampaigns } from '#lib/server/housekeeping/calendar.ts';
import { reloadEmulator } from '#lib/server/housekeeping/hotel.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => {
	const support = await calendarSupport();
	return { support, campaigns: support.tables ? await listCampaigns() : [] };
};

export const actions: Actions = {
	delete: async (event) => {
		const id = Number((await event.request.formData()).get('id'));
		if (!Number.isInteger(id) || id < 1) return fail(422, { error: 'Unknown campaign.' });

		await deleteCampaign(id);
		const reload = await reloadEmulator('calendar');
		await audit(event, 'emulator.calendar.delete', id, { reload });
		return { success: reload === 'reloaded' ? 'The campaign was removed; the hotel uses the change now.' : 'The campaign was removed; the hotel uses the change after its next restart (the emulator could not be reached).' };
	}
};
