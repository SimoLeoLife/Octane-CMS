import { rankList } from '#lib/server/housekeeping/hotel.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async () => ({ ranks: await rankList() });
