import { fail, redirect } from '@sveltejs/kit';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { ALL_THEMES, forgetActiveDesign } from '#lib/server/designs.ts';
import { deleteDesign, listDesigns, readDesign, saveDesign } from '#lib/server/housekeeping/designs.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { themeDesignEffects, themeManifests } from '#lib/server/themeSettings.ts';
import { storeImage, UploadError } from '#lib/server/uploads.ts';
import { themeName } from '#lib/theme.ts';
import type { Actions, PageServerLoad } from './$types';

/** A new design starts in green with no pictures. */
const BLANK = {
	id: null,
	name: '',
	slug: '',
	description: '',
	accent: '#8edb32',
	secondary: '#ffd24a',
	surface: '#0c140d',
	surface_raised: '#132015',
	surface_deep: '#060a06',
	background: '',
	logo: '',
	enabled: false,
	schedule: 'manual' as const,
	starts_on: '',
	ends_on: '',
	starts_at: '',
	ends_at: '',
	priority: 0,
	offer_title: '',
	offer_text: '',
	offer_key: ''
};

/** The theme whose designs are shown: ?theme= (or * for every theme), else the theme in use. */
const themeOf = (value: string | null) => {
	const names = themeManifests().map((theme) => theme.name);
	if (value === ALL_THEMES) return ALL_THEMES;
	return value && names.includes(value) ? value : names.includes(themeName) ? themeName : (names[0] ?? themeName);
};

export const load: PageServerLoad = async ({ url }) => {
	const theme = themeOf(url.searchParams.get('theme'));
	const designs = await listDesigns(theme);
	const chosen = Number(url.searchParams.get('design'));
	const selected = url.searchParams.has('new') ? BLANK : (designs.find((design) => design.id === chosen) ?? null);

	return { themes: [ALL_THEMES, ...themeManifests().map((each) => each.name)], active: themeName, theme, effects: themeDesignEffects()[theme] ?? [], designs, selected, saved: url.searchParams.has('saved') };
};

/** An uploaded picture (stored under /storage/themes), or undefined when none was chosen. */
const upload = async (form: FormData, field: string): Promise<string | undefined> => {
	const file = form.get(field);
	if (!(file instanceof File) || file.size === 0) return undefined;
	return `/storage/${await storeImage(file, 'themes')}`;
};

export const actions: Actions = {
	save: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);
		const form = await event.request.formData();
		const id = Number(form.get('id')) || null;
		const theme = themeOf(String(form.get('theme') ?? ''));

		const uploaded: { background?: string; logo?: string } = {};
		try {
			uploaded.background = await upload(form, 'background_file');
			uploaded.logo = await upload(form, 'logo_file');
		} catch (error) {
			if (error instanceof UploadError) return fail(422, { errors: { form: t(error.message) } as Record<string, string> });
			throw error;
		}

		const { values, errors } = readDesign(form, uploaded);
		if (Object.keys(errors).length) {
			return fail(422, { values: { ...values, id, offer_key: '' }, errors: Object.fromEntries(Object.entries(errors).map(([key, message]) => [key, t(message)])) });
		}

		const saved = await saveDesign(id, values, theme);
		if (saved === 'taken') return fail(422, { values: { ...values, id, offer_key: '' }, errors: { slug: t('Another design already has this key.') } as Record<string, string> });

		forgetActiveDesign();
		await audit(event, id === null ? 'themes.designs.create' : 'themes.designs.update', saved, { theme, name: values.name, slug: values.slug, enabled: values.enabled, schedule: values.schedule });
		redirect(303, `/housekeeping/themes/designs?theme=${encodeURIComponent(theme)}&design=${saved}&saved`);
	},

	delete: async (event) => {
		const form = await event.request.formData();
		const id = Number(form.get('id'));
		if (!Number.isInteger(id) || id < 1) return fail(422, { errors: { form: 'Unknown design.' } as Record<string, string> });

		await deleteDesign(id);
		forgetActiveDesign();
		await audit(event, 'themes.designs.delete', id);
		redirect(303, `/housekeeping/themes/designs?theme=${encodeURIComponent(themeOf(String(form.get('theme') ?? '')))}`);
	}
};
