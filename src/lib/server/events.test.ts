import { describe, expect, it } from 'vitest';
import { monthOf } from './events';

describe('event calendar months', () => {
	const now = new Date(2026, 11, 3);

	it('reads ?month=YYYY-MM, else this month', () => {
		expect(monthOf('2027-02', now)).toEqual({ year: 2027, month: 2, key: '2027-02' });
		expect(monthOf(null, now)).toEqual({ year: 2026, month: 12, key: '2026-12' });
	});

	it('ignores anything else', () => {
		for (const bad of ['2026-13', '2026-00', '1999-05', 'abc', '2026-1', '2026-12-01']) expect(monthOf(bad, now).key, bad).toBe('2026-12');
	});
});
