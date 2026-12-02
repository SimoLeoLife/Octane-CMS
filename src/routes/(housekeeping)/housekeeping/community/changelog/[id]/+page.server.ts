import { error, fail, redirect } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { ENTRY_TYPES, knownAreas, readRelease, releaseForEdit, saveRelease, STATUSES } from '#lib/server/housekeeping/changelog.ts';
import type { Actions, PageServerLoad } from './$types';

const today = () => {
	const now = new Date();
	return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
};

/** /housekeeping/community/changelog/new or /<id>. */
const releaseId = (param: string): number | null => (param === 'new' ? null : Number(param) > 0 ? Number(param) : error(404, 'Not found'));

export const load: PageServerLoad = async ({ params, url }) => {
	const id = releaseId(params.id);
	const release =
		id === null
			? { id: null, version: '', title: '', summary: '', area: 'Website', status: 'stable', released_on: today(), published: false, entries: [{ type: 'feature', title: '', body: '' }] }
			: ((await releaseForEdit(id)) ?? error(404, 'Not found'));

	return { release, areas: await knownAreas(), types: [...ENTRY_TYPES], statuses: [...STATUSES], saved: url.searchParams.has('saved') };
};

export const actions: Actions = {
	default: async (event) => {
		const id = releaseId(event.params.id);
		const { values, errors } = readRelease(await event.request.formData());
		if (Object.keys(errors).length) return fail(422, { values: { ...values, id }, errors });

		const saved = await saveRelease(id, values);
		if (saved === 'taken') return fail(422, { values: { ...values, id }, errors: { version: 'Another release already has this version.' } as Record<string, string> });

		await audit(event, id === null ? 'community.changelog.create' : 'community.changelog.update', saved, { version: values.version, published: values.published, changes: values.entries.length });
		redirect(303, `/housekeeping/community/changelog/${saved}?saved`);
	}
};
