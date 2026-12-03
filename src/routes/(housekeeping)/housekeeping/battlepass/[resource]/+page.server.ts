import { listActions, listPage } from '#lib/server/housekeeping/resourceRoutes.ts';

export const load = listPage('battlepass');
export const actions = listActions('battlepass');
