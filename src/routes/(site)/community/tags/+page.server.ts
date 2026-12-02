import { fail, redirect } from '@sveltejs/kit';
import { translate } from '#lib/server/i18n/translate.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import { clientIp } from '#lib/server/auth/login.ts';
import { addTag, maxTags, playersWithTag, popularTags, removeTag, TagError, tagFight, tagsOf } from '#lib/server/userTags.ts';
import type { Actions, PageServerLoad, RequestEvent } from './$types';

export const load: PageServerLoad = async ({ locals, url }) => {
	const page = Math.max(1, Math.min(10_000, Number.parseInt(url.searchParams.get('page') ?? '1', 10) || 1));
	const wanted = url.searchParams.get('tag') ?? '';
	const [mine, popular, max, found] = await Promise.all([
		locals.user ? tagsOf(locals.user.id) : Promise.resolve([]),
		popularTags(40),
		maxTags(),
		wanted ? playersWithTag(wanted, page) : Promise.resolve(null)
	]);

	return { mine, popular, max, searched: wanted.slice(0, 30), found };
};

const t = (event: RequestEvent, text: string, replacements?: Record<string, string | number>) => translate(event.locals.locale, text, replacements);

const signedIn = (event: RequestEvent) => event.locals.user ?? redirect(303, '/');

export const actions: Actions = {
	add: async (event) => {
		const user = signedIn(event);

		if (!hit(`tags:${user.id}`, 20, 60_000)) return fail(429, { action: 'tags', error: t(event, 'Too many attempts. Please wait a minute and try again.') });

		try {
			await addTag(user.id, String((await event.request.formData()).get('tag') ?? ''));
		} catch (failure) {
			if (failure instanceof TagError) return fail(422, { action: 'tags', error: t(event, failure.message, failure.replacements) });
			throw failure;
		}

		return { action: 'tags' };
	},
	remove: async (event) => {
		const user = signedIn(event);
		await removeTag(user.id, String((await event.request.formData()).get('tag') ?? ''));
		return { action: 'tags' };
	},
	fight: async (event) => {
		if (!hit(`tagfight:${event.locals.user?.id ?? ipBucket(clientIp(event))}`, 30, 60_000)) return fail(429, { action: 'fight', error: t(event, 'Too many attempts. Please wait a minute and try again.') });

		const form = await event.request.formData();

		try {
			return { action: 'fight', fight: await tagFight(String(form.get('first') ?? ''), String(form.get('second') ?? '')) };
		} catch (failure) {
			if (failure instanceof TagError) return fail(422, { action: 'fight', error: t(event, failure.message) });
			throw failure;
		}
	}
};
