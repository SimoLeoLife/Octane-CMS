import { fail, redirect } from '@sveltejs/kit';
import { translate } from '#lib/server/i18n/translate.ts';
import { readTicketForm } from '#lib/server/ticketForm.ts';
import { categoryOptions, createTicket, MAX_OPEN_TICKETS, openTicketCount } from '#lib/server/tickets.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	return { categories: await categoryOptions(), ticket: null };
};

export const actions: Actions = {
	default: async (event) => {
		if (!event.locals.user) redirect(303, '/');

		const read = await readTicketForm(event);
		if ('failure' in read) return read.failure;

		if ((await openTicketCount(event.locals.user.id)) >= MAX_OPEN_TICKETS) {
			const values = { category_id: read.input.categoryId, title: read.input.title, content: read.input.content };
			return fail(422, { values, errors: { form: translate(event.locals.locale, 'You already have :count open tickets. Please wait until staff have answered them.', { count: MAX_OPEN_TICKETS }) } as Record<string, string> });
		}

		const id = await createTicket(event.locals.user.id, read.input);
		redirect(303, `/help-center/tickets/${id}?created`);
	}
};
