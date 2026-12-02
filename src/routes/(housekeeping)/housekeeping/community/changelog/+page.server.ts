import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { deleteRelease, listReleases } from '#lib/server/housekeeping/changelog.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => ({ releases: await listReleases() });

export const actions: Actions = {
	delete: async (event) => {
		const id = Number((await event.request.formData()).get('id'));
		if (!Number.isInteger(id) || id < 1) return fail(422, { error: 'Unknown release.' });

		await deleteRelease(id);
		await audit(event, 'community.changelog.delete', id);
		return { success: 'The release was removed.' };
	}
};
