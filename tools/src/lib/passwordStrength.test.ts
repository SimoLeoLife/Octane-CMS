import { describe, expect, it } from 'vitest';
import { passwordProblems, passwordStrength } from './passwordStrength';

describe('password strength', () => {
	it('is weak while a rule is unmet, and grows with each rule', () => {
		const short = passwordStrength('abc');
		const better = passwordStrength('abcdefghijkL');
		expect(short.rating).toBe('weak');
		expect(better.rating).toBe('weak');
		expect(better.score).toBeGreaterThan(short.score);
		expect(passwordStrength('Abcdefghijk1').problems).toEqual(['The password field must contain at least one symbol.']);
	});

	it('is ok once the server would take it, strong from 18 characters', () => {
		expect(passwordStrength('Abcdefghij1!')).toEqual({ score: 70, rating: 'ok', problems: [] });
		expect(passwordStrength('Abcdefghijklmnop1!').rating).toBe('strong');
		expect(passwordStrength('Abcdefghijklmnop1!').score).toBe(100);
	});

	it('uses the same rules as the server', () => {
		for (const password of ['', 'short', 'alllowercase1!', 'Abcdefghij1!', 'ÄÖÜäöü12345€']) {
			expect(passwordStrength(password).problems).toEqual(passwordProblems(password));
		}
	});
});
