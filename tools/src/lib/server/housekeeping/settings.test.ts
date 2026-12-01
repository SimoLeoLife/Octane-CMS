import { describe, expect, it } from 'vitest';
import { validateSetting } from './settings';

describe('housekeeping setting checks', () => {
	it('keeps flags and numbers in shape', () => {
		expect(validateSetting('maintenance_enabled', '1')).toBeNull();
		expect(validateSetting('maintenance_enabled', 'yes')).not.toBeNull();
		expect(validateSetting('max_accounts_per_ip', '3')).toBeNull();
		expect(validateSetting('max_accounts_per_ip', '-1')).not.toBeNull();
	});

	it('refuses values that would send tickets or RCON somewhere unsafe', () => {
		expect(validateSetting('nitro_path', '/client/nitro')).toBeNull();
		expect(validateSetting('nitro_path', 'https://evil.example/client')).not.toBeNull();
		expect(validateSetting('rcon_port', '70000')).not.toBeNull();
		expect(validateSetting('rcon_ip', '127.0.0.1; rm')).not.toBeNull();
		expect(validateSetting('cms_logo', 'javascript:alert(1)')).not.toBeNull();
		expect(validateSetting('cms_logo', 'x") ; background:url(evil')).not.toBeNull();
	});
});
