import { searchUsers } from '#lib/server/housekeeping/users.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const query = url.searchParams.get('q') ?? '';

	return { query, users: await searchUsers(query) };
};
