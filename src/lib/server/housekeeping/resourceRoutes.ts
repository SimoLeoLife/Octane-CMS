import { error, fail, redirect, type RequestEvent } from '@sveltejs/kit';
import { audit } from './audit';
import { deleteRow, formFields, getRow, insertRow, listRows, readForm, resource, RESOURCES, updateRow, type Resource, type Values } from './resources';

/** The page and form handlers behind /housekeeping/<section>/<resource>[/new|/<id>], shared by every resource. */
const find = (event: RequestEvent, section: Resource['section']): Resource => resource(event.params.resource ?? '', section) ?? error(404, 'Not found');

const plain = (row: Values) => Object.fromEntries(Object.entries(row).map(([key, value]) => [key, value instanceof Date ? value.toISOString() : value === null ? null : typeof value === 'bigint' ? Number(value) : value]));

export const sectionIndex = (section: Resource['section']) => () => ({
	resources: RESOURCES.filter((item) => item.section === section).map((item) => ({ key: item.key, title: item.title }))
});

export const listPage = (section: Resource['section']) => async (event: RequestEvent) => {
	const item = find(event, section);
	const fields = await formFields(item);

	return {
		resource: { key: item.key, title: item.title, singular: item.singular, section },
		columns: item.list.map((name) => fields.find((field) => field.name === name)!),
		rows: (await listRows(item)).map(plain)
	};
};

export const listActions = (section: Resource['section']) => ({
	delete: async (event: RequestEvent) => {
		const item = find(event, section);
		const id = Number((await event.request.formData()).get('id'));

		if (!Number.isInteger(id) || id < 1) return fail(422, { error: 'Unknown row.' });

		const before = await getRow(item, id);
		if (!before) return fail(404, { error: 'Unknown row.' });

		await deleteRow(item, id);
		await audit(event, `${item.section}.${item.key}.delete`, id, plain(before));

		return { success: `The ${item.singular} has been removed.` };
	}
});

export const formPage = (section: Resource['section']) => async (event: RequestEvent) => {
	const item = find(event, section);
	const id = event.params.id;
	const row = id === undefined ? null : await getRow(item, Number(id) || 0);

	if (id !== undefined && !row) error(404, 'Not found');

	return {
		resource: { key: item.key, title: item.title, singular: item.singular, section },
		fields: await formFields(item),
		row: row ? plain(row) : null,
		initial: row ? null : Object.fromEntries(item.fields.filter((field) => field.initial).map((field) => [field.name, field.initial!()])),
		saved: event.url.searchParams.has('saved')
	};
};

export const formActions = (section: Resource['section']) => ({
	default: async (event: RequestEvent) => {
		const item = find(event, section);
		const form = await event.request.formData();
		const result = await readForm(item, form);
		const submitted = Object.fromEntries(item.fields.map((field) => [field.name, field.type === 'checkbox' ? form.has(field.name) : String(form.get(field.name) ?? '')]));

		if ('errors' in result) return fail(422, { errors: result.errors, submitted });

		let id = event.params.id === undefined ? null : Number(event.params.id) || 0;

		try {
			if (id === null) {
				id = await insertRow(item, result.values);
				await audit(event, `${item.section}.${item.key}.create`, id, plain(result.values));
			} else {
				const before = await getRow(item, id);
				if (!before) error(404, 'Not found');
				await updateRow(item, id, result.values);
				await audit(event, `${item.section}.${item.key}.update`, id, { from: plain(before), to: plain(result.values) });
			}
		} catch (problem) {
			if ((problem as { code?: string }).code === 'ER_DUP_ENTRY') return fail(422, { errors: { form: 'Another row already has this value.' }, submitted });
			throw problem;
		}

		redirect(303, `/housekeeping/${section}/${item.key}/${id}?saved`);
	}
});
