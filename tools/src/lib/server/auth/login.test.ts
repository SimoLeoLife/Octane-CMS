import { describe, expect, it } from 'vitest';
import { safeNext } from './login';

describe('the page to go back to after logging in', () => {
	it('takes a path on this site', () => {
		expect(safeNext('/shop')).toBe('/shop');
		expect(safeNext('/shop/rares?x=1')).toBe('/shop/rares?x=1');
	});

	it('refuses other sites and anything odd', () => {
		for (const value of ['https://evil.test', '//evil.test', '/\\evil.test', 'shop', '/a b', '/login', '', null, 7, `/${'a'.repeat(250)}`]) {
			expect(safeNext(value), String(value)).toBeNull();
		}
	});
});
