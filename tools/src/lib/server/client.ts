import { randomUUID } from 'node:crypto';
import { db } from './database';
import { env } from './env';
import { settings } from './settings';

/** The client languages the game page offers (AtomCMS config habbo.client_languages). */
export const CLIENT_LANGUAGES: Record<string, { label: string; flag: string }> = {
	it: { label: 'Italiano', flag: '/assets/images/flags/flag_icon_it.png' },
	en: { label: 'English', flag: '/assets/images/flags/flag_icon_en.png' },
	es: { label: 'Español', flag: '/assets/images/flags/flag_icon_es.png' },
	fr: { label: 'Français', flag: '/assets/images/flags/flag_icon_fr.png' },
	nl: { label: 'Nederlands', flag: '/assets/images/flags/flag_icon_nl.png' },
	de: { label: 'Deutsch', flag: '/assets/images/flags/flag_icon_de.png' },
	ar: { label: 'العربية', flag: '/assets/images/flags/flag_icon_ar.png' },
	tr: { label: 'Türkçe', flag: '/assets/images/flags/flag_icon_tr.png' }
};

export const CLIENT_LANGUAGE_COOKIE = 'client_lang';

export const resolveClientLanguage = (value: string | null | undefined): string | null => {
	const code = (value ?? '').trim().toLowerCase();
	return code in CLIENT_LANGUAGES ? code : null;
};

/**
 * Whether nitro_path may receive login tickets: a path on this site, or a URL on ORIGIN or an origin listed in
 * NITRO_ALLOWED_ORIGINS (as AtomCMS' WebsiteSettingRules ClientUrl). Anything else would hand tickets to a
 * stranger.
 */
export const clientPathAllowed = (path: string): boolean => {
	if (/[\s"'()<>\\`]/.test(path)) return false;
	if (path.startsWith('/') && !path.startsWith('//')) return true;

	try {
		const origin = new URL(path).origin;
		return origin === new URL(env.origin).origin || env.nitroAllowedOrigins.includes(origin);
	} catch {
		return false;
	}
};

/** A fresh login ticket on the player (as AtomCMS' issueSso), also recording their address. */
export const issueTicket = async (userId: number, ip: string): Promise<string> => {
	const hotel = ((await settings()).get('hotel_name') ?? 'Atom').replace(/\s/g, '');

	for (let attempt = 0; attempt < 5; attempt++) {
		const ticket = `${hotel}-${randomUUID()}`;

		if (!(await db().selectFrom('users').select('id').where('auth_ticket', '=', ticket).executeTakeFirst())) {
			await db()
				.updateTable('users')
				.set({ auth_ticket: ticket, ...(ip ? { ip_current: ip.slice(0, 45) } : {}) })
				.where('id', '=', userId)
				.execute();

			return ticket;
		}
	}

	throw new Error('Failed to generate a unique SSO ticket after 5 attempts.');
};

/** The Nitro client address with the ticket (the chosen language, a room to enter), or null when nitro_path is not allowed. */
export const nitroUrl = async (userId: number, ip: string, language: string | null, room: number | null = null): Promise<string | null> => {
	const path = (await settings()).get('nitro_path') ?? '/client/nitro';

	if (!clientPathAllowed(path)) {
		console.error(`The website setting nitro_path (${path}) is not a path on this site or an allowed origin; no ticket was issued.`);
		return null;
	}

	const ticket = await issueTicket(userId, ip);
	const base = `${path.replace(/\/+$/, '')}/index.html?sso=${encodeURIComponent(ticket)}`;

	const withLanguage = language ? `${base}&lang=${encodeURIComponent(language)}` : base;

	// The Octane client enters this room after login (forward.type / forward.id).
	return room !== null && Number.isSafeInteger(room) && room > 0 ? `${withLanguage}&room=${room}` : withLanguage;
};
