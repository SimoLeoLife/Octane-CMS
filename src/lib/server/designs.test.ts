import { describe, expect, it } from 'vitest';
import { inWindow } from './designs';

describe('site design dates', () => {
	it('applies inside a yearly window, including one past New Year', () => {
		expect(inWindow('12-02', '12-01', '12-26')).toBe(true);
		expect(inWindow('12-27', '12-01', '12-26')).toBe(false);
		expect(inWindow('01-15', '12-27', '02-28')).toBe(true);
		expect(inWindow('12-30', '12-27', '02-28')).toBe(true);
		expect(inWindow('03-01', '12-27', '02-28')).toBe(false);
	});

	it('is always on without dates, and open-ended with one date', () => {
		expect(inWindow('07-04', null, null)).toBe(true);
		expect(inWindow('07-04', '06-01', null)).toBe(true);
		expect(inWindow('05-01', '06-01', null)).toBe(false);
		expect(inWindow('05-01', null, '06-01')).toBe(true);
	});
});
