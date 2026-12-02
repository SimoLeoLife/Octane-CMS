import { redirect } from '@sveltejs/kit';
import { readTicketForm } from '#lib/server/ticketForm.ts';
import { categoryOptions, createTicket } from '#lib/server/tickets.ts';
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

		const id = await createTicket(event.locals.user.id, read.input);
		redirect(303, `/help-center/tickets/${id}?created`);
	}
};
