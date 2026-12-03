import { listActions, listPage } from '#lib/server/housekeeping/resourceRoutes.ts';

export const load = listPage('themes');
export const actions = listActions('themes');
