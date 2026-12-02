import { enabledProviders } from '#lib/server/auth/social.ts';
import { captchaConfig } from '#lib/server/captcha.ts';
import { clientPreload } from '#lib/server/clientPreload.ts';
import { activeDesign } from '#lib/server/designs.ts';
import { CONSENT_COOKIE, parseConsent } from '#lib/consent.ts';
import { balances } from '#lib/server/currency.ts';
import { canEnterHousekeeping, canUse } from '#lib/server/housekeeping/access.ts';
import { locales, messagesFor } from '#lib/server/i18n/messages.ts';
import { site } from '#lib/server/site.ts';
import { themeValues } from '#lib/server/themeSettings.ts';
import { onlineCount } from '#lib/server/users.ts';
import type { LayoutServerLoad } from './$types';

export const load: LayoutServerLoad = async ({ locals, cookies }) => {
	const [siteInfo, online, wallet, housekeeping, logoGenerator, themeSettings, design] = await Promise.all([
		site(),
		onlineCount(),
		locals.user ? balances(locals.user.id, locals.user.credits) : Promise.resolve(null),
		canEnterHousekeeping(locals.user),
		canUse(locals.user, 'logo'),
		themeValues(),
		activeDesign()
	]);

	return {
		user: locals.user,
		wallet,
		/** Whether the top bar offers the housekeeping link. */
		housekeeping,
		/** Whether the menu offers the logo creator (in the housekeeping, generate_logo). */
		logoGenerator,
		/** The social sign-ins this hotel has keys for (Google, Facebook, Apple). */
		socialProviders: enabledProviders(),
		/** The bot checks the login and register forms show (keys in .env). */
		captcha: await captchaConfig(),
		/** The visitor's cookie choice (null until they made one: the banner shows). */
		consent: parseConsent(cookies.get(CONSENT_COOKIE)),
		site: siteInfo,
		/** Each theme's settings (housekeeping: Theme settings), by theme name: the hotel's value or the theme's default. */
		themeSettings,
		/** Today's site design (housekeeping: Theme settings → Site designs), or null: seasons and events for themes that wear them. */
		design,
		online,
		/** The game client's code and gamedata to fetch ahead while a player is on the website (players only). */
		clientPreload: locals.user ? clientPreload() : null,
		locale: locals.locale,
		locales: locales(),
		messages: messagesFor(locals.locale)
	};
};
