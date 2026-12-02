import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { deleteRelease, listReleases } from '#lib/server/housekeeping/changelog.ts';
import { findOldChangelog, importOldChangelog } from '#lib/server/housekeeping/changelogImport.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => {
	const [releases, old, values] = await Promise.all([listReleases(), findOldChangelog(), themeValues()]);
	return { releases, theme: themeName, enabled: values[themeName]?.changelog === '1', old: old ? { versions: old.versions.table, versionCount: old.versions.count, entries: old.entries?.table ?? null, entryCount: old.entries?.count ?? 0 } : null };
};

export const actions: Actions = {
	/** Copies the old site's changelog over (versions already here are skipped). */
	import: async (event) => {
		const result = await importOldChangelog();
		await audit(event, 'community.changelog.import', null, result);
		return { success: `Imported ${result.imported} releases with ${result.changes} changes; ${result.skipped} skipped (already here or without a version or date).` };
	},

	delete: async (event) => {
		const id = Number((await event.request.formData()).get('id'));
		if (!Number.isInteger(id) || id < 1) return fail(422, { error: 'Unknown release.' });

		await deleteRelease(id);
		await audit(event, 'community.changelog.delete', id);
		return { success: 'The release was removed.' };
	}
};
