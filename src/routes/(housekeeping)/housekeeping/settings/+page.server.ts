import { fail } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { allPermissions, allSettings, choicesOf, isFlag, isMultiline, savePermissions, saveSettings } from '#lib/server/housekeeping/settings.ts';
import { isTopRank } from '#lib/server/housekeeping/users.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async () => {
	const settings = await allSettings();

	return {
		// Theme settings have a page of their own (Theme settings).
		settings: settings.filter((row) => !row.key.startsWith('theme:')).map((row) => ({ key: row.key, value: row.value ?? '', comment: row.comment, flag: isFlag(row.key), multiline: isMultiline(row.key), choices: choicesOf(row.key) })),
		permissions: await allPermissions()
	};
};

const formValues = (form: FormData, prefix: string) =>
	new Map([...form.entries()].filter(([key]) => key.startsWith(prefix)).map(([key, value]) => [key.slice(prefix.length), String(value)]));

export const actions: Actions = {
	settings: async (event) => {
		const form = await event.request.formData();
		const values = formValues(form, 'setting:');

		// An unticked flag sends nothing: count it as 0.
		for (const key of form.getAll('flags').map(String)) if (!values.has(key)) values.set(key, '0');

		const result = await saveSettings(values, await isTopRank(event.locals.user!.rank));

		if (Object.keys(result.errors).length > 0) return fail(422, { action: 'settings', errors: result.errors });

		for (const change of result.changed) await audit(event, 'setting.update', change.key, { from: change.from, to: change.to });

		return { action: 'settings', success: translate(event.locals.locale, ':count settings saved.', { count: result.changed.length }) };
	},
	permissions: async (event) => {
		const result = await savePermissions(formValues(await event.request.formData(), 'permission:'), event.locals.user!.rank);

		if (Object.keys(result.errors).length > 0) return fail(422, { action: 'permissions', errors: result.errors });

		for (const change of result.changed) await audit(event, 'permission.update', change.key, { from: change.from, to: change.to });

		return { action: 'permissions', success: translate(event.locals.locale, ':count permissions saved.', { count: result.changed.length }) };
	}
};
