import { listActions, listPage } from '#lib/server/housekeeping/resourceRoutes.ts';

export const load = listPage('security');
export const actions = listActions('security');
