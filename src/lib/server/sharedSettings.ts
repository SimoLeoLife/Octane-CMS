import { db } from './database';
import { forget, memo } from './memo';

/**
 * Website settings the game server needs too: kept in the emulator's emulator_settings when it has that key (Polaris:
 * the client's own login screen checks Turnstile with them), so one value serves the website and the game. Another
 * emulator, or one without the key, keeps the value in website_settings.
 */
export const SHARED_WITH_EMULATOR: Record<string, string> = {
	cloudflare_turnstile_site_key: 'login.turnstile.sitekey',
	cloudflare_turnstile_secret_key: 'login.turnstile.secretkey'
};

/** The emulator's values of the shared settings, by website key; only the keys its emulator_settings has. Kept a minute. */
export const emulatorShared = (): Promise<Map<string, string>> =>
	memo('emulator-shared-settings', 60_000, async () => {
		const byEmulatorKey = new Map(Object.entries(SHARED_WITH_EMULATOR).map(([site, emulator]) => [emulator, site]));
		const rows = await db()
			.selectFrom('emulator_settings')
			.select(['key', 'value'])
			.where('key', 'in', [...byEmulatorKey.keys()])
			.execute()
			// An emulator without emulator_settings (or a database that is not the hotel's): nothing is shared.
			.catch(() => []);
		return new Map(rows.map((row) => [byEmulatorKey.get(row.key)!, row.value ?? '']));
	});

export const forgetEmulatorShared = (): void => forget('emulator-shared-settings');
