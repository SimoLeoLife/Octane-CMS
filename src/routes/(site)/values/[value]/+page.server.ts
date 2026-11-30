import { error } from '@sveltejs/kit';
import { rareValue } from '#lib/server/rareValues.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ params }) => (await rareValue(Number(params.value) || 0)) ?? error(404, 'Rare not found');
