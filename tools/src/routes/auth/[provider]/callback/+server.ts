import { error, redirect, type RequestEvent } from '@sveltejs/kit';
import { enabledProviders, finishSignIn, isProvider, SocialError, type Provider } from '#lib/server/auth/social.ts';
import { afterSignIn, clearSignIn, readSignIn, rememberProfile } from '#lib/server/auth/socialFlow.ts';
import type { RequestHandler } from './$types';

const providerOf = (event: RequestEvent): Provider => {
	const provider = event.params.provider ?? '';
	if (!isProvider(provider) || !enabledProviders().includes(provider)) error(404);
	return provider;
};

const failed = (event: RequestEvent, mode: 'login' | 'link' | undefined, reason: 'failed' | 'cancelled'): never => {
	clearSignIn(event.cookies);
	redirect(303, mode === 'link' ? `/user/settings/account?social=${reason}` : `/auth/complete?notice=${reason}`);
};

const trade = async (event: RequestEvent, provider: Provider, fields: URLSearchParams | FormData) => {
	const value = (name: string) => {
		const found = fields.get(name);
		return typeof found === 'string' ? found : null;
	};
	const signIn = readSignIn(event.cookies, provider, value('state'));

	if (!signIn) return failed(event, undefined, 'failed');
	if (value('error')) return failed(event, signIn.mode, value('error') === 'access_denied' || value('error') === 'user_cancelled_authorize' ? 'cancelled' : 'failed');

	const code = value('code');
	if (!code || code.length > 2048) return failed(event, signIn.mode, 'failed');

	try {
		return { signIn, profile: await finishSignIn(signIn, code, value('user')) };
	} catch (problem) {
		if (!(problem instanceof SocialError)) console.error(`[octane-cms] ${provider} sign-in failed`, (problem as Error).message);
		else console.warn(`[octane-cms] ${provider} sign-in refused: ${problem.message}`);
		return failed(event, signIn.mode, 'failed');
	}
};

/** Google and Facebook come back here; so does Apple's post, once it has been traded (`?resume=1`). */
export const GET: RequestHandler = async (event) => {
	const provider = providerOf(event);

	if (event.url.searchParams.get('resume') === '1') {
		const signIn = readSignIn(event.cookies, provider, event.url.searchParams.get('state'));
		if (!signIn?.profile) return failed(event, signIn?.mode, 'failed');
		redirect(303, await afterSignIn(event, signIn, signIn.profile));
	}

	const { signIn, profile } = await trade(event, provider, event.url.searchParams);
	redirect(303, await afterSignIn(event, signIn, profile));
};

/** Apple's form post (response_mode=form_post). */
export const POST: RequestHandler = async (event) => {
	const provider = providerOf(event);
	const form = await event.request.formData();
	const { signIn, profile } = await trade(event, provider, form);

	rememberProfile(event, signIn, profile);
	redirect(303, `/auth/${provider}/callback?resume=1&state=${encodeURIComponent(signIn.state)}`);
};
