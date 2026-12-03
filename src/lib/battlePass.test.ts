import { describe, expect, it } from 'vitest';
import { levelOf, periodBounds, periodKey, tierCost, xpForTier } from './battlePass';

const curve = { tierXp: 100, tierGrowth: 10, maxTier: 5 };

describe('battle pass tiers', () => {
	it('costs more for each next tier', () => {
		expect([1, 2, 3].map((tier) => tierCost(curve, tier))).toEqual([100, 110, 120]);
		expect(xpForTier(curve, 3)).toBe(330);
	});

	it('finds the tier and the way into the next one', () => {
		expect(levelOf(curve, 0)).toEqual({ tier: 0, into: 0, needed: 100, max: false });
		expect(levelOf(curve, 99)).toEqual({ tier: 0, into: 99, needed: 100, max: false });
		expect(levelOf(curve, 100)).toEqual({ tier: 1, into: 0, needed: 110, max: false });
		expect(levelOf(curve, 245)).toEqual({ tier: 2, into: 35, needed: 120, max: false });
	});

	it('stops at the last tier', () => {
		expect(levelOf(curve, 1_000_000)).toEqual({ tier: 5, into: 0, needed: 0, max: true });
	});
});

describe('mission periods', () => {
	const now = new Date(2026, 11, 3, 15, 30); // Thursday 3 December 2026

	it('names days, ISO weeks and seasons', () => {
		expect(periodKey('daily', now, 1)).toBe('2026-12-03');
		expect(periodKey('weekly', now, 1)).toBe('2026-W49');
		expect(periodKey('weekly', new Date(2027, 0, 1), 1)).toBe('2026-W53');
		expect(periodKey('weekly', new Date(2027, 0, 4), 1)).toBe('2027-W01');
		expect(periodKey('season', now, 7)).toBe('s7');
	});

	it('knows when a period ends, never after the season', () => {
		const season = { startsAt: new Date(2026, 11, 1), endsAt: new Date(2026, 11, 5) };
		expect(periodBounds('daily', now, season)).toEqual({ start: new Date(2026, 11, 3), end: new Date(2026, 11, 4) });
		expect(periodBounds('weekly', now, season)).toEqual({ start: new Date(2026, 10, 30), end: new Date(2026, 11, 5) });
		expect(periodBounds('season', now, season)).toEqual({ start: season.startsAt, end: season.endsAt });
	});
});
