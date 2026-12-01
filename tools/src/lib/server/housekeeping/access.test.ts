import { describe, expect, it } from 'vitest';
import { sectionOf } from './access';

describe('sectionOf', () => {
	it('maps housekeeping paths to their section', () => {
		expect(sectionOf('/housekeeping')).toBe('dashboard');
		expect(sectionOf('/housekeeping/')).toBe('dashboard');
		expect(sectionOf('/housekeeping/articles/5')).toBe('articles');
		expect(sectionOf('/housekeeping/users')).toBe('users');
		expect(sectionOf('/housekeeping/unknown')).toBeNull();
	});
});
