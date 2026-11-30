import { describe, expect, it } from 'vitest';
import { badgeCodeOf, readPixels } from './drawnBadges';

const drawing = (alpha: number) => {
	const pixels = Buffer.alloc(40 * 40 * 4);
	pixels[3] = alpha;
	return pixels.toString('base64');
};

describe('readPixels', () => {
	it('accepts exactly 40x40 RGBA with something drawn', () => {
		expect(readPixels(drawing(255))).toHaveLength(6400);
	});

	it('refuses empty drawings, other sizes and non-base64', () => {
		expect(readPixels(drawing(0))).toBeNull();
		expect(readPixels(Buffer.alloc(6404, 255).toString('base64'))).toBeNull();
		expect(readPixels('GIF89a<script>')).toBeNull();
		expect(readPixels('A'.repeat(20_000))).toBeNull();
	});
});

describe('badgeCodeOf', () => {
	it('is the file name without .gif', () => {
		expect(badgeCodeOf('/var/badges/12_ABCDEF012345.gif')).toBe('12_ABCDEF012345');
	});
});
