import { error } from '@sveltejs/kit';
import { monthEvents, monthOf, runningCampaign, upcomingEvents } from '#lib/server/events.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { PageServerLoad } from './$types';

/** The event calendar (housekeeping: Community → Events, and the game's campaign calendar): ?month=YYYY-MM. */
export const load: PageServerLoad = async ({ url, locals }) => {
	// Each theme switches the event calendar on or off (housekeeping: Theme settings → Event calendar).
	if ((await themeValues())[themeName]?.events !== '1') error(404, 'Not found');

	const month = monthOf(url.searchParams.get('month'));
	const [events, upcoming, campaign] = await Promise.all([monthEvents(month.year, month.month), upcomingEvents(5), runningCampaign(locals.user?.id ?? null)]);
	const shift = (by: number) => {
		const date = new Date(month.year, month.month - 1 + by, 1);
		return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
	};

	return { month: { ...month, previous: shift(-1), next: shift(1) }, events, upcoming, campaign };
};
