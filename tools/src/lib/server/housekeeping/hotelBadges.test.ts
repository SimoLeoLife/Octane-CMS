import { describe, expect, it } from 'vitest';
import { encodeGif } from '../gif';
import { BADGE_CODE, gifSize } from './hotelBadges';

describe('gifSize', () => {
	it('reads the size of a GIF and refuses anything else', () => {
		expect(gifSize(encodeGif(new Uint8Array(40 * 30 * 4), 40, 30))).toEqual({ width: 40, height: 30 });
		expect(gifSize(Buffer.from('\x89PNG\r\n\x1a\n0000000000', 'latin1'))).toBeNull();
		expect(gifSize(Buffer.from('GIF89a'))).toBeNull();
	});
});

describe('BADGE_CODE', () => {
	it('allows codes as files can be named, nothing that walks out of the folder', () => {
		expect(BADGE_CODE.test('EVT_01-a')).toBe(true);
		for (const code of ['../x', 'a/b', 'a.gif', '', 'x'.repeat(33)]) expect(BADGE_CODE.test(code)).toBe(false);
	});
});
