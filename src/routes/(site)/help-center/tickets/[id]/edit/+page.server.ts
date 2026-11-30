import { error, redirect } from '@sveltejs/kit';
import { readTicketForm } from '#lib/server/ticketForm.ts';
import { categoryOptions, ticketFor, updateTicket } from '#lib/server/tickets.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals, params }) => {
	if (!locals.user) redirect(303, '/');

	const ticket = await ticketFor({ id: locals.user.id, rank: locals.user.rank }, Number(params.id) || 0);

	if (!ticket || !ticket.can.edit) error(404, 'Ticket not found');

	return { categories: await categoryOptions(), ticket: { id: ticket.id, category_id: ticket.categoryId, title: ticket.title, content: ticket.content } };
};

export const actions: Actions = {
	default: async (event) => {
		if (!event.locals.user) redirect(303, '/');

		const ticket = await ticketFor({ id: event.locals.user.id, rank: event.locals.user.rank }, Number(event.params.id) || 0);
		if (!ticket || !ticket.can.edit) error(404, 'Ticket not found');

		const read = await readTicketForm(event);
		if ('failure' in read) return read.failure;

		await updateTicket(ticket.id, read.input);
		redirect(303, `/help-center/tickets/${ticket.id}?updated`);
	}
};
