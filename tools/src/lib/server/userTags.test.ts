import { describe, expect, it } from 'vitest';
import { normalizeTag } from './userTags';

describe('normalizeTag', () => {
	it('lower-cases, trims and drops a leading #', () => {
		expect(normalizeTag('  #Pixel_Art ')).toBe('pixel_art');
		expect(normalizeTag('rock-n-roll')).toBe('rock-n-roll');
	});

	it('refuses spaces, markup, other characters and odd lengths', () => {
		for (const value of ['a', 'two words', '<b>x</b>', 'café', 'x'.repeat(26), '', '##ab']) expect(normalizeTag(value)).toBeNull();
	});
});
