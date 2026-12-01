import { describe, expect, it } from 'vitest';
import { encodeGif } from './gif';

/** A minimal GIF reader (single frame, global table), written apart from the encoder to check it. */
const decode = (gif: Buffer) => {
	expect(gif.toString('ascii', 0, 6)).toBe('GIF89a');
	const width = gif.readUInt16LE(6);
	const height = gif.readUInt16LE(8);
	const tableSize = 2 << (gif[10] & 7);
	const table = gif.subarray(13, 13 + tableSize * 3);
	let at = 13 + tableSize * 3;
	let transparent = -1;
	while (gif[at] === 0x21) {
		if (gif[at + 1] === 0xf9 && gif[at + 3] & 1) transparent = gif[at + 6];
		at += 2;
		while (gif[at] !== 0) at += gif[at] + 1;
		at++;
	}
	expect(gif[at]).toBe(0x2c);
	at += 10;
	const minCodeSize = gif[at++];
	const data: number[] = [];
	while (gif[at] !== 0) {
		data.push(...gif.subarray(at + 1, at + 1 + gif[at]));
		at += gif[at] + 1;
	}
	expect(gif[at + 1]).toBe(0x3b);

	const clear = 1 << minCodeSize;
	const out: number[] = [];
	let size = minCodeSize + 1;
	let dict: number[][] = [];
	const reset = () => {
		dict = Array.from({ length: clear + 2 }, (_, i) => [i]);
		size = minCodeSize + 1;
	};
	reset();
	let bit = 0;
	let previous: number[] | null = null;
	for (;;) {
		let code = 0;
		for (let i = 0; i < size; i++, bit++) code |= ((data[bit >> 3] >> (bit & 7)) & 1) << i;
		if (code === clear) {
			reset();
			previous = null;
			continue;
		}
		if (code === clear + 1) break;
		const entry: number[] = code < dict.length ? dict[code] : [...previous!, previous![0]];
		out.push(...entry);
		if (previous) dict.push([...previous, entry[0]]);
		previous = entry;
		if (dict.length === 1 << size && size < 12) size++;
	}

	const rgba = new Uint8Array(width * height * 4);
	out.slice(0, width * height).forEach((index, p) => {
		if (index === transparent) return;
		rgba.set([table[index * 3], table[index * 3 + 1], table[index * 3 + 2], 255], p * 4);
	});
	return { width, height, rgba, pixels: out.length };
};

const pixels = (fill: (x: number, y: number) => [number, number, number, number]) => {
	const rgba = new Uint8Array(40 * 40 * 4);
	for (let y = 0; y < 40; y++) for (let x = 0; x < 40; x++) rgba.set(fill(x, y), (y * 40 + x) * 4);
	return rgba;
};

describe('encodeGif', () => {
	it('round-trips a drawing of up to 255 colours with transparency exactly', () => {
		const rgba = pixels((x, y) => ((x + y) % 3 === 0 ? [0, 0, 0, 0] : [((x * 7 + y) % 200) * 1, 255 - ((x * 7 + y) % 200), 17, 255]));
		const gif = decodeAndCheck(rgba);
		expect(gif.rgba).toEqual(rgba);
	});

	it('handles a single colour and a fully transparent badge', () => {
		const red = pixels(() => [255, 0, 0, 255]);
		expect(decodeAndCheck(red).rgba).toEqual(red);
		const empty = pixels(() => [0, 0, 0, 0]);
		expect(decodeAndCheck(empty).rgba).toEqual(empty);
	});

	it('reduces more than 255 colours', () => {
		const rgba = pixels((x, y) => [(x * 37 + y * 11) & 255, (x * 13 + y * 29) & 255, (x * y * 7) & 255, 255]);
		const gif = decodeAndCheck(rgba);
		for (let i = 0; i < rgba.length; i++) expect(Math.abs(gif.rgba[i] - rgba[i])).toBeLessThan(64);
	});

	it('starts a new LZW table when 4096 codes are used', () => {
		let seed = 7;
		const random = () => (seed = (seed * 1103515245 + 12345) & 0x7fffffff) % 200;
		const rgba = new Uint8Array(120 * 120 * 4);
		for (let p = 0; p < 120 * 120; p++) rgba.set([random(), 50, 90, 255], p * 4);
		const gif = decode(encodeGif(rgba, 120, 120));
		expect(gif.pixels).toBe(120 * 120);
		expect(gif.rgba).toEqual(rgba);
	});

	it('refuses data of the wrong size', () => {
		expect(() => encodeGif(new Uint8Array(10), 40, 40)).toThrow();
	});
});

function decodeAndCheck(rgba: Uint8Array) {
	const gif = decode(encodeGif(rgba, 40, 40));
	expect(gif.width).toBe(40);
	expect(gif.height).toBe(40);
	expect(gif.pixels).toBe(1600);
	return gif;
}
