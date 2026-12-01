import { describe, expect, it } from 'vitest';
import { encodeGif } from '../gif';
import { imageInfo, readFilterWord, readLevels } from './hotelContent';

const levelsForm = (levels: Record<number, [progress: string, reward: string, type: string, points: string]>) => {
	const form = new FormData();
	for (const [level, [progress, reward, type, points]] of Object.entries(levels)) {
		form.set(`progress_needed:${level}`, progress);
		form.set(`reward_amount:${level}`, reward);
		form.set(`reward_type:${level}`, type);
		form.set(`points:${level}`, points);
	}
	return form;
};

describe('achievement levels', () => {
	it('reads levels 1..n with growing progress', () => {
		expect(readLevels(levelsForm({ 1: ['1', '100', '0', '10'], 2: ['5', '200', '-1', '20'] }))).toEqual({
			levels: [
				{ level: 1, progress_needed: 1, reward_amount: 100, reward_type: 0, points: 10 },
				{ level: 2, progress_needed: 5, reward_amount: 200, reward_type: -1, points: 20 }
			]
		});
	});

	it('refuses gaps, shrinking progress, and values that are not whole numbers in range', () => {
		expect(readLevels(new FormData())).toHaveProperty('error');
		expect(readLevels(levelsForm({ 1: ['1', '1', '0', '1'], 3: ['2', '1', '0', '1'] }))).toHaveProperty('error');
		expect(readLevels(levelsForm({ 1: ['9', '1', '0', '1'], 2: ['2', '1', '0', '1'] }))).toHaveProperty('error');
		expect(readLevels(levelsForm({ 1: ['0', '1', '0', '1'] }))).toHaveProperty('error');
		expect(readLevels(levelsForm({ 1: ['1', '1.5', '0', '1'] }))).toHaveProperty('error');
		expect(readLevels(levelsForm({ 1: ['1', '1', '-2', '1'] }))).toHaveProperty('error');
		expect(readLevels(levelsForm({ 1: ['1', '1', '0', '999999'] }))).toHaveProperty('error');
	});
});

describe('hotel word filter', () => {
	const form = (fields: Record<string, string>) => {
		const data = new FormData();
		for (const [key, value] of Object.entries(fields)) data.set(key, value);
		return data;
	};

	it('reads a word', () => {
		expect(readFilterWord(form({ key: ' café ', replacement: 'bobba', mute: '60', hide: 'on' }))).toEqual({ word: { key: 'café', replacement: 'bobba', hide: true, report: false, mute: 60 } });
		expect(readFilterWord(form({ key: 'x', replacement: 'y', mute: '' }))).toMatchObject({ word: { mute: 0 } });
	});

	it('refuses what the latin1 table or the emulator cannot hold', () => {
		expect(readFilterWord(form({ key: '', replacement: 'y' }))).toHaveProperty('error');
		expect(readFilterWord(form({ key: 'x', replacement: 'a'.repeat(17) }))).toHaveProperty('error');
		expect(readFilterWord(form({ key: 'слово', replacement: 'y' }))).toHaveProperty('error');
		expect(readFilterWord(form({ key: 'x', replacement: 'y', mute: '-5' }))).toHaveProperty('error');
		expect(readFilterWord(form({ key: 'x', replacement: 'y', mute: '99999999' }))).toHaveProperty('error');
	});
});

describe('room ad pictures', () => {
	it('reads the size of PNG, GIF and JPEG from the header', () => {
		const png = Buffer.alloc(33);
		Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a, 0, 0, 0, 13]).copy(png);
		png.write('IHDR', 12, 'ascii');
		png.writeUInt32BE(300, 16);
		png.writeUInt32BE(150, 20);
		expect(imageInfo(png)).toEqual({ type: 'png', width: 300, height: 150 });

		expect(imageInfo(Buffer.from(encodeGif(new Uint8Array(4 * 4 * 4).fill(255), 4, 4)))).toEqual({ type: 'gif', width: 4, height: 4 });

		// SOI, an APP0 segment, then SOF0 with height 120 and width 640.
		const jpeg = Buffer.from([0xff, 0xd8, 0xff, 0xe0, 0x00, 0x04, 0x00, 0x00, 0xff, 0xc0, 0x00, 0x11, 0x08, 0x00, 0x78, 0x02, 0x80, 0x03, 0, 0, 0, 0, 0, 0]);
		expect(imageInfo(jpeg)).toEqual({ type: 'jpg', width: 640, height: 120 });
	});

	it('refuses anything else', () => {
		expect(imageInfo(Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"/>'))).toBeNull();
		expect(imageInfo(Buffer.from('<?php echo 1; ?>'))).toBeNull();
		expect(imageInfo(Buffer.from([0xff, 0xd8, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00, 0x00]))).toBeNull();
	});
});
