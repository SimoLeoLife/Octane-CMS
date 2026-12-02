import { describe, expect, it } from 'vitest';
import { imageType } from './uploads';

describe('imageType', () => {
	it('recognises images by their bytes', () => {
		expect(imageType(Buffer.from('89504e470d0a1a0a0000', 'hex'))?.extension).toBe('png');
		expect(imageType(Buffer.from('ffd8ffe000104a46', 'hex'))?.extension).toBe('jpg');
		expect(imageType(Buffer.from('GIF89a....', 'ascii'))?.extension).toBe('gif');
		expect(imageType(Buffer.from('RIFF0000WEBPVP8 ', 'ascii'))?.extension).toBe('webp');
	});

	it('refuses anything else, whatever its name', () => {
		expect(imageType(Buffer.from('<?php echo 1; ?>'))).toBeNull();
		expect(imageType(Buffer.from('<svg onload=alert(1)>'))).toBeNull();
		expect(imageType(Buffer.alloc(0))).toBeNull();
	});
});
