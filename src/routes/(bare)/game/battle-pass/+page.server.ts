import { redirect } from '@sveltejs/kit';
import { actions as siteActions, load as siteLoad } from '../../../(site)/battle-pass/+page.server';
import type { Actions, PageServerLoad } from './$types';

/** The battle pass without the website around it: shown in a window over the game client (the client's button bar). */
export const load: PageServerLoad = async (event) => {
	if (!event.locals.user) redirect(303, '/');
	event.setHeaders({ 'cache-control': 'no-store' });
	return siteLoad(event as unknown as Parameters<typeof siteLoad>[0]);
};

export const actions = siteActions as unknown as Actions;
