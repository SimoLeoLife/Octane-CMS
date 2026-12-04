import { describe, expect, it } from 'vitest';
import { designFor, IMAGE, inWindow, isLive } from './designs';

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

describe('when a site design is live', () => {
	const base = { enabled: 1, schedule: 'manual', starts_on: null, ends_on: null, starts_at: null, ends_at: null };
	const at = (iso: string) => new Date(iso);

	it('needs the switch on, whatever the schedule', () => {
		expect(isLive({ ...base, enabled: 0 }, at('2026-12-02T12:00:00'))).toBe(false);
		expect(isLive(base, at('2026-12-02T12:00:00'))).toBe(true);
	});

	it('follows the yearly window', () => {
		const christmas = { ...base, schedule: 'yearly', starts_on: '12-01', ends_on: '12-26' };
		expect(isLive(christmas, at('2026-12-02T12:00:00'))).toBe(true);
		expect(isLive(christmas, at('2026-12-27T12:00:00'))).toBe(false);
	});

	it('runs a one-off design from its start until its end, to the minute', () => {
		const event = { ...base, schedule: 'once', starts_at: at('2026-12-05T20:00:00'), ends_at: at('2026-12-05T23:30:00') };
		expect(isLive(event, at('2026-12-05T19:59:00'))).toBe(false);
		expect(isLive(event, at('2026-12-05T20:00:00'))).toBe(true);
		expect(isLive(event, at('2026-12-05T23:29:00'))).toBe(true);
		expect(isLive(event, at('2026-12-05T23:30:00'))).toBe(false);
		expect(isLive({ ...event, ends_at: null }, at('2027-01-01T00:00:00'))).toBe(true);
		expect(isLive({ ...event, starts_at: null, ends_at: null }, at('2026-12-05T21:00:00'))).toBe(false);
	});
});

describe('who sees the live design', () => {
	const design = { id: 1, name: 'Winter', slug: 'winter', description: 'Snow', accent: '#000000', secondary: '#000000', surface: '#000000', surfaceRaised: '#000000', surfaceDeep: '#000000', background: null, logo: null, offerTitle: 'Winter is here', offerText: '', offerKey: 'k1' };

	it('shows it to guests and to players who always follow the seasons', () => {
		expect(designFor(design, null)).toEqual({ design, offer: null });
		expect(designFor(design, { mode: 'always', offerKey: null, answer: null })).toEqual({ design, offer: null });
	});

	it('never shows it to players who never want it', () => {
		expect(designFor(design, { mode: 'never', offerKey: 'k1', answer: 'accepted' })).toEqual({ design: null, offer: null });
	});

	it('asks the others until they answer this offer', () => {
		expect(designFor(design, { mode: 'ask', offerKey: null, answer: null })).toEqual({ design: null, offer: design });
		expect(designFor(design, { mode: 'ask', offerKey: 'k1', answer: 'accepted' })).toEqual({ design, offer: null });
		expect(designFor(design, { mode: 'ask', offerKey: 'k1', answer: 'declined' })).toEqual({ design: null, offer: null });
		// A new offer (the design published again) asks again.
		expect(designFor(design, { mode: 'ask', offerKey: 'k0', answer: 'declined' })).toEqual({ design: null, offer: design });
	});

	it('asks with the name and description when the design has no message', () => {
		const plain = { ...design, offerTitle: '', offerText: '' };
		expect(designFor(plain, { mode: 'ask', offerKey: null, answer: null }).offer).toMatchObject({ offerTitle: 'Winter', offerText: 'Snow' });
	});
});

describe('IMAGE', () => {
	it('takes a full address or a path on this site', () => {
		expect(IMAGE.test('https://example.com/a.png')).toBe(true);
		expect(IMAGE.test('/storage/themes/a.png')).toBe(true);
	});

	it('refuses another site without a scheme, scripts and anything that could leave url("...")', () => {
		for (const bad of ['//evil.example/a.png', 'javascript:alert(1)', 'data:image/png;base64,AA', '/a.png")', "/a'.png", '/a b.png', '/a\\.png', '/a<b>.png']) expect(IMAGE.test(bad)).toBe(false);
	});
});
