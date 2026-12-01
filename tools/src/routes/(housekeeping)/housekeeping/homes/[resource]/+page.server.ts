import { listActions, listPage } from '#lib/server/housekeeping/resourceRoutes.ts';

export const load = listPage('homes');
export const actions = listActions('homes');
