import { listActions, listPage } from '#lib/server/housekeeping/resourceRoutes.ts';

export const load = listPage('shop');
export const actions = listActions('shop');
