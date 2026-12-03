/**
 * How dates and times look, for the whole hotel (housekeeping: Website settings → date_format, time_format). The root
 * layout sets the hotel's choice once per page; every date on the site and in the housekeeping is formatted here.
 * The choice is the same for every visitor, so keeping it in this module is safe on the server too.
 */
export const DATE_FORMATS = {
	locale: "The visitor's language",
	'DD-MM-YYYY': 'DD-MM-YYYY (31-12-2026)',
	'DD/MM/YYYY': 'DD/MM/YYYY (31/12/2026)',
	'DD.MM.YYYY': 'DD.MM.YYYY (31.12.2026)',
	'MM-DD-YYYY': 'MM-DD-YYYY (12-31-2026)',
	'MM/DD/YYYY': 'MM/DD/YYYY (12/31/2026)',
	'YYYY-MM-DD': 'YYYY-MM-DD (2026-12-31)',
	'YYYY/MM/DD': 'YYYY/MM/DD (2026/12/31)',
	'DD-MONTH-YYYY': 'DD-MONTH-YYYY (31-December-2026)',
	'DD MONTH YYYY': 'DD MONTH YYYY (31 December 2026)',
	'MONTH-DD-YYYY': 'MONTH-DD-YYYY (December-31-2026)',
	'MONTH DD, YYYY': 'MONTH DD, YYYY (December 31, 2026)',
	'YYYY-MONTH-DD': 'YYYY-MONTH-DD (2026-December-31)',
	'DD-MON-YYYY': 'DD-MON-YYYY (31-Dec-2026)',
	'DD MON YYYY': 'DD MON YYYY (31 Dec 2026)',
	'MON-DD-YYYY': 'MON-DD-YYYY (Dec-31-2026)',
	'MON DD, YYYY': 'MON DD, YYYY (Dec 31, 2026)',
	'YYYY-MON-DD': 'YYYY-MON-DD (2026-Dec-31)'
} as const;

export const TIME_FORMATS = {
	'24': '24-hour (21:30)',
	'12': '12-hour (9:30 PM)'
} as const;

export type DateFormat = keyof typeof DATE_FORMATS;
export type TimeFormat = keyof typeof TIME_FORMATS;

export interface DateStyle {
	dateFormat: DateFormat;
	timeFormat: TimeFormat;
}

export const isDateFormat = (value: string): value is DateFormat => value in DATE_FORMATS;
export const isTimeFormat = (value: string): value is TimeFormat => value in TIME_FORMATS;

let style: DateStyle = { dateFormat: 'locale', timeFormat: '24' };

/** The hotel's choice (from the site settings); anything unknown falls back to the visitor's language and 24 hours. */
export const setDateStyle = (next: Partial<DateStyle> | null | undefined) => {
	style = {
		dateFormat: next?.dateFormat && isDateFormat(next.dateFormat) ? next.dateFormat : 'locale',
		timeFormat: next?.timeFormat && isTimeFormat(next.timeFormat) ? next.timeFormat : '24'
	};
};

export const dateStyle = (): DateStyle => style;

const toDate = (value: string | number | Date | null | undefined): Date | null => {
	if (value === null || value === undefined || value === '') return null;
	// A number below 10^11 is seconds (unix time), else milliseconds.
	const date = value instanceof Date ? value : new Date(typeof value === 'number' && value < 1e11 ? value * 1000 : value);
	return Number.isNaN(date.getTime()) ? null : date;
};

const pad = (n: number) => String(n).padStart(2, '0');

/**
 * A date in the hotel's date format: DD, MM and YYYY are numbers, MONTH and MON the month's name (long and short) in
 * the visitor's language; "locale" leaves the whole date to the visitor's language (numbers only).
 */
export const formatDay = (value: string | number | Date | null | undefined, locale: string): string => {
	const date = toDate(value);
	if (!date) return '';
	if (style.dateFormat === 'locale') return new Intl.DateTimeFormat(locale, { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date);
	const month = (form: 'long' | 'short') => new Intl.DateTimeFormat(locale, { month: form }).format(date).replace(/\.$/, '');
	return style.dateFormat.replace(/YYYY|MONTH|MON|MM|DD/g, (token) => {
		switch (token) {
			case 'YYYY':
				return String(date.getFullYear());
			case 'MONTH':
				return month('long');
			case 'MON':
				return month('short');
			case 'MM':
				return pad(date.getMonth() + 1);
			default:
				return pad(date.getDate());
		}
	});
};

/** The hour cycle the hotel chose, for Intl.DateTimeFormat. */
export const hourCycle = (): 'h23' | 'h12' => (style.timeFormat === '12' ? 'h12' : 'h23');

/** A time (21:30, or 9:30 PM). */
export const formatClock = (value: string | number | Date | null | undefined, locale: string, seconds = false): string => {
	const date = toDate(value);
	if (!date) return '';
	return new Intl.DateTimeFormat(locale, { hour: style.timeFormat === '12' ? 'numeric' : '2-digit', minute: '2-digit', ...(seconds ? { second: '2-digit' } : {}), hourCycle: hourCycle() }).format(date);
};

/** A date with its time (31-12-2026 21:30). */
export const formatDateTime = (value: string | number | Date | null | undefined, locale: string, seconds = false): string => {
	const date = toDate(value);
	return date ? `${formatDay(date, locale)} ${formatClock(date, locale, seconds)}` : '';
};

/**
 * Intl options with the hotel's hour cycle (for dates written out: "Sunday, 6 December · 21:30"). Only numeric
 * dates follow the date format; written-out ones follow the visitor's language.
 */
export const intlOptions = (options: Intl.DateTimeFormatOptions = {}): Intl.DateTimeFormatOptions => ({ ...options, hourCycle: hourCycle() });

/**
 * Any date the way a page asks for it: numeric day/month/year (with or without a time) follows the hotel's date
 * format; anything else written out (a weekday) follows the visitor's language. Times follow the time format.
 */
export const formatDate = (value: string | number | Date | null | undefined, locale: string, options: Intl.DateTimeFormatOptions = { day: '2-digit', month: '2-digit', year: 'numeric' }): string => {
	const date = toDate(value);
	if (!date) return '';
	const numeric = (part: unknown) => part === '2-digit' || part === 'numeric';
	if (numeric(options.day) && numeric(options.month) && options.year && !options.weekday) {
		return options.hour ? formatDateTime(date, locale, !!options.second) : formatDay(date, locale);
	}
	return new Intl.DateTimeFormat(locale, intlOptions(options)).format(date);
};
