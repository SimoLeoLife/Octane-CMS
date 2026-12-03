import { afterEach, describe, expect, it } from 'vitest';
import { formatClock, formatDate, formatDateTime, formatDay, setDateStyle } from './datetime';

describe('the hotel date and time format', () => {
	const evening = new Date(2026, 11, 31, 21, 5);
	afterEach(() => setDateStyle(null));

	it('writes dates in the chosen order', () => {
		const formats = { 'DD-MM-YYYY': '31-12-2026', 'DD/MM/YYYY': '31/12/2026', 'DD.MM.YYYY': '31.12.2026', 'MM/DD/YYYY': '12/31/2026', 'YYYY-MM-DD': '2026-12-31' } as const;
		for (const [format, expected] of Object.entries(formats)) {
			setDateStyle({ dateFormat: format as keyof typeof formats });
			expect(formatDay(evening, 'en'), format).toBe(expected);
		}
	});

	it('writes the month name in the visitor\'s language', () => {
		const formats = {
			'DD-MONTH-YYYY': '31-December-2026',
			'DD MONTH YYYY': '31 December 2026',
			'MONTH-DD-YYYY': 'December-31-2026',
			'MONTH DD, YYYY': 'December 31, 2026',
			'YYYY-MONTH-DD': '2026-December-31',
			'DD-MON-YYYY': '31-Dec-2026',
			'MON DD, YYYY': 'Dec 31, 2026',
			'YYYY-MON-DD': '2026-Dec-31',
			'MM-DD-YYYY': '12-31-2026',
			'YYYY/MM/DD': '2026/12/31'
		} as const;
		for (const [format, expected] of Object.entries(formats)) {
			setDateStyle({ dateFormat: format as keyof typeof formats });
			expect(formatDay(evening, 'en'), format).toBe(expected);
		}
		setDateStyle({ dateFormat: 'DD MONTH YYYY' });
		expect(formatDay(evening, 'de')).toBe('31 Dezember 2026');
		expect(formatDay(evening, 'nl')).toBe('31 december 2026');
		setDateStyle({ dateFormat: 'DD-MON-YYYY' });
		expect(formatDay(evening, 'de')).toBe('31-Dez-2026');
	});

	it("keeps the visitor's language by default", () => {
		expect(formatDay(evening, 'nl')).toBe('31-12-2026');
		expect(formatDay(evening, 'en-US')).toBe('12/31/2026');
	});

	it('writes times on the 24- or 12-hour clock', () => {
		expect(formatClock(evening, 'en-US')).toBe('21:05');
		setDateStyle({ timeFormat: '12' });
		expect(formatClock(evening, 'en-US')).toMatch(/^9:05\sPM$/);
		setDateStyle({ dateFormat: 'YYYY-MM-DD', timeFormat: '24' });
		expect(formatDateTime(evening, 'en')).toBe('2026-12-31 21:05');
	});

	it('takes seconds (unix time), milliseconds, ISO text and dates', () => {
		setDateStyle({ dateFormat: 'DD-MM-YYYY' });
		const seconds = Math.floor(evening.getTime() / 1000);
		for (const value of [seconds, evening.getTime(), evening.toISOString(), evening]) expect(formatDay(value, 'en')).toBe('31-12-2026');
		expect(formatDay(null, 'en')).toBe('');
		expect(formatDay('not a date', 'en')).toBe('');
	});

	it('uses the date format for numeric dates only', () => {
		setDateStyle({ dateFormat: 'DD.MM.YYYY', timeFormat: '24' });
		expect(formatDate(evening, 'en')).toBe('31.12.2026');
		expect(formatDate(evening, 'en', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })).toBe('31.12.2026 21:05');
		expect(formatDate(evening, 'en', { month: 'long', year: 'numeric' })).toBe('December 2026');
	});

	it('ignores an unknown choice', () => {
		setDateStyle({ dateFormat: 'nonsense' as never, timeFormat: '99' as never });
		expect(formatClock(evening, 'en-US')).toBe('21:05');
	});
});
