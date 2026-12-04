import { error, fail } from '@sveltejs/kit';
import { reminderIds, toggleReminder } from '#lib/server/eventReminders.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit } from '#lib/server/ratelimit.ts';
import { monthEvents, monthOf, roomEvents, runningCampaign, upcomingEvents } from '#lib/server/events.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { themeName } from '#lib/theme.ts';
import type { Actions, PageServerLoad } from './$types';

/** The event calendar (housekeeping: Community → Events, and the game's campaign calendar): ?month=YYYY-MM. */
export const load: PageServerLoad = async ({ url, locals }) => {
	// Each theme switches the event calendar on or off (housekeeping: Theme settings → Event calendar).
	if ((await themeValues())[themeName]?.events !== '1') error(404, 'Not found');

	const month = monthOf(url.searchParams.get('month'));
	const [events, upcoming, campaign, rooms, reminders] = await Promise.all([
		monthEvents(month.year, month.month),
		upcomingEvents(5),
		runningCampaign(locals.user?.id ?? null),
		roomEvents(),
		locals.user ? reminderIds(locals.user.id) : Promise.resolve([] as number[])
	]);
	const shift = (by: number) => {
		const date = new Date(month.year, month.month - 1 + by, 1);
		return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
	};

	// Room events players run in the game now (always this month and today's): on the calendar and in their own list.
	return { month: { ...month, previous: shift(-1), next: shift(1) }, events, upcoming, campaign, rooms, reminders };
};

export const actions: Actions = {
	/** "Remind me" (again: off): an alert in the game when the event starts. */
	remind: async ({ request, locals }) => {
		const t = (text: string) => translate(locals.locale, text);
		if (!locals.user) return fail(401, { error: t('Log in to get a reminder.') });
		if (!hit(`event-remind:${locals.user.id}`, 30, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });
		if ((await themeValues())[themeName]?.events !== '1') return fail(404, { error: t('Not found') });

		const id = Number((await request.formData()).get('event'));
		if (!Number.isInteger(id) || id < 1) return fail(422, { error: t('This event has already started.') });

		const result = await toggleReminder(locals.user.id, id, locals.locale);
		if (result === 'unknown') return fail(422, { error: t('This event has already started.') });
		if (result === 'full') return fail(422, { error: t('You have the most reminders you can have.') });
		return { reminder: result };
	}
};
