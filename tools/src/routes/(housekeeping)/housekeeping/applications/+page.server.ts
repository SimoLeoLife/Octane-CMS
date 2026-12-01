import { fail } from '@sveltejs/kit';
import { applicationList, ApplicationReviewError, reviewApplication, STATUSES, type Status } from '#lib/server/housekeeping/applications.ts';
import { audit } from '#lib/server/housekeeping/audit.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ url }) => {
	const requested = url.searchParams.get('status') ?? 'pending';
	const status = requested === 'all' || (STATUSES as readonly string[]).includes(requested) ? (requested as Status | 'all') : 'pending';

	return { status, applications: await applicationList(status) };
};

const review = (decision: 'approved' | 'rejected') => async (event: Parameters<Actions[string]>[0]) => {
	const id = Number((await event.request.formData()).get('id'));

	try {
		const row = await reviewApplication(event.locals.user!.id, id, decision);
		await audit(event, `application.${decision === 'approved' ? 'approve' : 'reject'}`, id, { user_id: row.user_id, team_id: row.team_id });
	} catch (problem) {
		if (problem instanceof ApplicationReviewError) return fail(422, { error: translate(event.locals.locale, problem.message) });
		throw problem;
	}

	return { success: translate(event.locals.locale, decision === 'approved' ? 'The application has been approved.' : 'The application has been rejected.') };
};

export const actions: Actions = { approve: review('approved'), reject: review('rejected') };
