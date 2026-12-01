import { afterEach, describe, expect, it } from 'vitest';
import { hit, ipBucket, resetLimits } from './ratelimit';

afterEach(() => resetLimits());

describe('rate limit', () => {
	it('allows `limit` hits per window, then refuses until the window has passed', () => {
		for (let i = 0; i < 3; i++) expect(hit('a', 3, 1000, 0)).toBe(true);
		expect(hit('a', 3, 1000, 500)).toBe(false);
		expect(hit('a', 3, 1000, 1000)).toBe(true);
		expect(hit('b', 3, 1000, 500)).toBe(true);
	});

	it('stays bounded when a script sends from endless addresses', () => {
		for (let i = 0; i < 60_000; i++) hit(`ip:${i}`, 5, 60_000, 0);
		// The newest keys survive the trim, so a current visitor keeps their count.
		for (let i = 0; i < 4; i++) hit('ip:59999', 5, 60_000, 1);
		expect(hit('ip:59999', 5, 60_000, 2)).toBe(false);
	});

	it('counts IPv6 by its /64 network', () => {
		expect(ipBucket('203.0.113.9')).toBe('203.0.113.9');
		expect(ipBucket('::ffff:203.0.113.9')).toBe('203.0.113.9');
		expect(ipBucket('2001:db8:abcd:12:1:2:3:4')).toBe('2001:db8:abcd:12::/64');
		expect(ipBucket('2001:db8:abcd:12::99')).toBe('2001:db8:abcd:12::/64');
		expect(ipBucket('2001:DB8:0:0:ffff::1')).toBe('2001:db8:0:0::/64');
		expect(ipBucket('::1')).toBe('0:0:0:0::/64');
	});
});
