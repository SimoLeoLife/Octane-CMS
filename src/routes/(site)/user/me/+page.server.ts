import { fail, redirect } from '@sveltejs/kit';
import { tagsForArticles } from '#lib/server/articleTags.ts';
import { latestArticles } from '#lib/server/articles.ts';
import { clientIp } from '#lib/server/auth/login.ts';
import { env } from '#lib/server/env.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { claimReferralReward, meOverview, onlineFriends, referralStatus } from '#lib/server/me.ts';
import { hit } from '#lib/server/ratelimit.ts';
import { settings } from '#lib/server/settings.ts';
import type { Actions, PageServerLoad } from './$types';

export const load: PageServerLoad = async ({ locals }) => {
	if (!locals.user) redirect(303, '/');

	const [friends, referrals, latest, values, overview] = await Promise.all([onlineFriends(locals.user.id), referralStatus(locals.user.id), latestArticles(7), settings(), meOverview(locals.user.id)]);
	const tags = await tagsForArticles(latest.map((article) => article.id));
	const articles = latest.map((article) => ({ ...article, tags: tags.get(article.id) ?? [] }));

	return {
		friends,
		overview,
		referrals: { ...referrals, link: referrals.code ? `${env.origin}/register/${encodeURIComponent(referrals.code)}` : '' },
		articles,
		backdrop: values.get('cms_me_backdrop') ?? '',
		discordWidgetId: values.get('discord_widget_id') ?? ''
	};
};

export const actions: Actions = {
	claimReferral: async (event) => {
		const t = (text: string) => translate(event.locals.locale, text);

		if (!event.locals.user) redirect(303, '/');
		if (!hit(`claim-referral:${event.locals.user.id}`, 5, 60_000)) return fail(429, { error: t('Too many attempts. Please wait a minute and try again.') });

		const result = await claimReferralReward(event.locals.user.id, clientIp(event));

		if (result === 'not-enough') return fail(422, { error: t('You do not have enough referrals to claim your reward') });
		if (result === 'must-be-offline') return fail(409, { error: t('You must be offline to claim your reward') });

		return { success: t('Woah! You have successfully claimed your reward - Keep up the good work!') };
	}
};
