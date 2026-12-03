import { error, fail, redirect } from '@sveltejs/kit';
import { addComment, articleBySlug, countArticleView, articleComments, articleReactions, CommunityError, deleteComment, otherArticles, REACTIONS, relatedArticles, toggleReaction } from '#lib/server/community.ts';
import { clientIp } from '#lib/server/auth/login.ts';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

export const load: PageServerLoad = async (event) => {
	const { params, locals } = event;
	const article = await articleBySlug(params.slug);

	if (!article) error(404, 'Article not found');

	const viewer = locals.user ? { id: locals.user.id, rank: locals.user.rank } : null;
	// One read per player (or address) per article every six hours.
	void countArticleView(article.id, viewer ? `user:${viewer.id}` : `ip:${ipBucket(clientIp(event))}`);

	const [others, related, comments, reactions] = await Promise.all([
		otherArticles(article.slug),
		relatedArticles(article.id, article.tags.map((tag) => tag.id)),
		articleComments(article.id, viewer),
		articleReactions(article.id, viewer?.id ?? null)
	]);

	return { article, others, related, comments, reactions, reactionNames: REACTIONS };
};

const signedIn = (event: RequestEvent) => event.locals.user ?? redirect(303, '/');

const articleId = async (event: RequestEvent): Promise<number> => (await articleBySlug(event.params.slug))?.id ?? error(404);

export const actions: Actions = {
	comment: async (event) => {
		const user = signedIn(event);
		const t = (text: string, replacements?: Record<string, string | number>) => translate(event.locals.locale, text, replacements);

		if (!hit(`comment:${user.id}`, 10, 60_000)) return fail(429, { action: 'comment', error: t('Too many attempts. Please wait a minute and try again.') });

		try {
			await addComment(user.id, await articleId(event), String((await event.request.formData()).get('comment') ?? ''));
		} catch (failure) {
			if (failure instanceof CommunityError) return fail(422, { action: 'comment', error: t(failure.message, failure.replacements) });
			throw failure;
		}

		return { action: 'comment', success: t('You comment has been posted!') };
	},
	deleteComment: async (event) => {
		const user = signedIn(event);
		const id = Number((await event.request.formData()).get('comment_id'));

		if (!Number.isInteger(id) || !(await deleteComment({ id: user.id, rank: user.rank }, id))) error(403);

		return { action: 'deleteComment', success: translate(event.locals.locale, 'You comment has been deleted!') };
	},
	react: async (event) => {
		const user = signedIn(event);

		if (!hit(`react:${user.id}`, 30, 60_000)) return fail(429, { action: 'react', error: translate(event.locals.locale, 'Too many attempts. Please wait a minute and try again.') });

		try {
			await toggleReaction(user.id, await articleId(event), String((await event.request.formData()).get('reaction') ?? ''));
		} catch (failure) {
			if (failure instanceof CommunityError) return fail(422, { action: 'react', error: translate(event.locals.locale, failure.message) });
			throw failure;
		}

		return { action: 'react' };
	}
};
