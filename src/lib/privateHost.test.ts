import { describe, expect, it } from 'vitest';
import { isPrivateHost } from './privateHost';

describe('private addresses (the browser asks for local network access)', () => {
	it('knows this computer and the local network', () => {
		for (const host of ['localhost', 'app.localhost', 'nas.local', '127.0.0.1', '10.0.0.5', '172.16.0.1', '172.31.255.255', '192.168.1.20', '169.254.1.1', '0.0.0.0', '[::1]', 'fd00::1', 'fe80::1']) {
			expect(isPrivateHost(host), host).toBe(true);
		}
	});

	it('leaves public hosts alone', () => {
		for (const host of ['test.camwijs.eu', 'habbo.com', '8.8.8.8', '172.32.0.1', '172.15.0.1', '193.168.1.1', '[2001:db8::1]']) {
			expect(isPrivateHost(host), host).toBe(false);
		}
	});
});
