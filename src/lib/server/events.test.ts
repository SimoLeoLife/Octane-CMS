import { describe, expect, it } from 'vitest';
import { monthOf, parseEventCategories } from './events';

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

describe('room event categories', () => {
	it("reads the emulator's navigator.eventcategories", () => {
		const names = parseEventCategories('1,Hottest Events,false;2,Parties & Music,true;bad;3,,true;11,Group Events,true');
		expect([...names]).toEqual([
			[1, 'Hottest Events'],
			[2, 'Parties & Music'],
			[11, 'Group Events']
		]);
	});
});
