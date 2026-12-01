import { error } from '@sveltejs/kit';
import { clientIp } from '#lib/server/auth/login.ts';
import { enabledProviders, isProvider } from '#lib/server/auth/social.ts';
import { startSocialSignIn } from '#lib/server/auth/socialFlow.ts';
import { hit, ipBucket } from '#lib/server/ratelimit.ts';
import type { RequestHandler } from './$types';

/** Leaves for Google / Facebook / Apple. `?link=1` (signed in) connects the provider to this account instead. */
export const GET: RequestHandler = (event) => {
	const provider = event.params.provider;

	if (!isProvider(provider) || !enabledProviders().includes(provider)) error(404);
	if (!hit(`social:${ipBucket(clientIp(event))}`, 20, 60_000)) error(429, 'Too many attempts. Please wait a minute and try again.');

	const linking = event.url.searchParams.get('link') === '1' && event.locals.user !== null;

	return new Response(null, { status: 303, headers: { location: startSocialSignIn(event, provider, linking ? 'link' : 'login'), 'cache-control': 'no-store' } });
};
