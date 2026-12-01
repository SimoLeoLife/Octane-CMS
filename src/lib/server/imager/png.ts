import { deflateSync, inflateSync } from 'node:zlib';

/**
 * A small PNG reader and writer for the avatar imager, so no image library (and nothing native) is needed. The reader
 * takes what sprite sheets are saved as: 8-bit RGBA, RGB, grey (with or without alpha) and palette images (1, 2, 4 or 8
 * bits, with tRNS), not interlaced. Anything else, and anything larger than the limits, is refused.
 */

export interface RgbaImage {
	width: number;
	height: number;
	/** Straight (not premultiplied) RGBA, 4 bytes a pixel, rows top to bottom. */
	data: Uint8Array;
}

/** The largest sprite sheet accepted, per side and in pixels. */
export const MAX_SIDE = 8192;
export const MAX_PIXELS = 16_777_216;

const SIGNATURE = Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]);

const CRC_TABLE = (() => {
	const table = new Uint32Array(256);
	for (let n = 0; n < 256; n++) {
		let c = n;
		for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
		table[n] = c >>> 0;
	}
	return table;
})();

const crc32 = (bytes: Uint8Array): number => {
	let crc = 0xffffffff;
	for (let i = 0; i < bytes.length; i++) crc = CRC_TABLE[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8);
	return (crc ^ 0xffffffff) >>> 0;
};

const paeth = (a: number, b: number, c: number): number => {
	const p = a + b - c;
	const pa = Math.abs(p - a);
	const pb = Math.abs(p - b);
	const pc = Math.abs(p - c);
	return pa <= pb && pa <= pc ? a : pb <= pc ? b : c;
};

export class PngError extends Error {}

export const decodePng = (bytes: Uint8Array): RgbaImage => {
	const buffer = Buffer.from(bytes.buffer, bytes.byteOffset, bytes.byteLength);
	if (buffer.length < 33 || !buffer.subarray(0, 8).equals(SIGNATURE)) throw new PngError('not a PNG');

	let width = 0;
	let height = 0;
	let depth = 0;
	let colorType = -1;
	let palette: Uint8Array | null = null;
	let transparency: Uint8Array | null = null;
	const idat: Buffer[] = [];
	let offset = 8;

	while (offset + 12 <= buffer.length) {
		const length = buffer.readUInt32BE(offset);
		const type = buffer.toString('latin1', offset + 4, offset + 8);
		const start = offset + 8;
		const end = start + length;
		if (end + 4 > buffer.length) throw new PngError('truncated chunk');

		if (type === 'IHDR') {
			width = buffer.readUInt32BE(start);
			height = buffer.readUInt32BE(start + 4);
			depth = buffer[start + 8];
			colorType = buffer[start + 9];
			if (buffer[start + 10] !== 0 || buffer[start + 11] !== 0) throw new PngError('unsupported compression or filter');
			if (buffer[start + 12] !== 0) throw new PngError('interlaced PNGs are not supported');
		} else if (type === 'PLTE') palette = buffer.subarray(start, end);
		else if (type === 'tRNS') transparency = buffer.subarray(start, end);
		else if (type === 'IDAT') idat.push(buffer.subarray(start, end));
		else if (type === 'IEND') break;

		offset = end + 4;
	}

	if (!width || !height || width > MAX_SIDE || height > MAX_SIDE || width * height > MAX_PIXELS) throw new PngError('bad or too large image size');

	const channels = { 0: 1, 2: 3, 3: 1, 4: 2, 6: 4 }[colorType as 0 | 2 | 3 | 4 | 6];
	if (!channels) throw new PngError('unsupported colour type');
	if (colorType === 3 ? ![1, 2, 4, 8].includes(depth) : depth !== 8) throw new PngError('unsupported bit depth');
	if (colorType === 3 && !palette) throw new PngError('palette missing');

	const bitsPerPixel = channels * depth;
	const stride = Math.ceil((width * bitsPerPixel) / 8);
	const bytesPerPixel = Math.max(1, bitsPerPixel >> 3);
	const expected = (stride + 1) * height;
	const raw = inflateSync(Buffer.concat(idat), { maxOutputLength: expected + 1024 });
	if (raw.length < expected) throw new PngError('image data too short');

	const pixels = new Uint8Array(stride * height);
	for (let y = 0; y < height; y++) {
		const filter = raw[y * (stride + 1)];
		const line = y * (stride + 1) + 1;
		const out = y * stride;
		for (let x = 0; x < stride; x++) {
			const value = raw[line + x];
			const left = x >= bytesPerPixel ? pixels[out + x - bytesPerPixel] : 0;
			const up = y > 0 ? pixels[out - stride + x] : 0;
			const upLeft = y > 0 && x >= bytesPerPixel ? pixels[out - stride + x - bytesPerPixel] : 0;
			let result: number;
			switch (filter) {
				case 0: result = value; break;
				case 1: result = value + left; break;
				case 2: result = value + up; break;
				case 3: result = value + ((left + up) >> 1); break;
				case 4: result = value + paeth(left, up, upLeft); break;
				default: throw new PngError('bad filter');
			}
			pixels[out + x] = result & 0xff;
		}
	}

	const data = new Uint8Array(width * height * 4);
	for (let y = 0; y < height; y++) {
		for (let x = 0; x < width; x++) {
			const target = (y * width + x) * 4;
			const row = y * stride;
			if (colorType === 6) {
				data.set(pixels.subarray(row + x * 4, row + x * 4 + 4), target);
			} else if (colorType === 2) {
				const source = row + x * 3;
				data[target] = pixels[source];
				data[target + 1] = pixels[source + 1];
				data[target + 2] = pixels[source + 2];
				data[target + 3] = 255;
			} else if (colorType === 0 || colorType === 4) {
				const grey = pixels[row + x * channels];
				data[target] = data[target + 1] = data[target + 2] = grey;
				data[target + 3] = colorType === 4 ? pixels[row + x * 2 + 1] : 255;
			} else {
				const bit = x * depth;
				const index = (pixels[row + (bit >> 3)] >> (8 - depth - (bit & 7))) & ((1 << depth) - 1);
				const entry = index * 3;
				if (palette && entry + 2 < palette.length) {
					data[target] = palette[entry];
					data[target + 1] = palette[entry + 1];
					data[target + 2] = palette[entry + 2];
					data[target + 3] = transparency && index < transparency.length ? transparency[index] : 255;
				}
			}
		}
	}

	return { width, height, data };
};

const chunk = (type: string, body: Uint8Array): Buffer => {
	const head = Buffer.alloc(8);
	head.writeUInt32BE(body.length, 0);
	head.write(type, 4, 'latin1');
	const crc = Buffer.alloc(4);
	crc.writeUInt32BE(crc32(Buffer.concat([head.subarray(4), body])), 0);
	return Buffer.concat([head, body, crc]);
};

/** An 8-bit RGBA PNG, every row with the filter that compresses best of none, sub and up. */
export const encodePng = (image: RgbaImage): Buffer => {
	const { width, height, data } = image;
	const stride = width * 4;
	const raw = Buffer.alloc((stride + 1) * height);

	for (let y = 0; y < height; y++) {
		const row = y * stride;
		const out = y * (stride + 1);
		let best = 0;
		let bestScore = Infinity;
		for (const filter of [0, 1, 2]) {
			let score = 0;
			for (let x = 0; x < stride; x++) {
				const value = data[row + x];
				const left = x >= 4 ? data[row + x - 4] : 0;
				const up = y > 0 ? data[row - stride + x] : 0;
				const filtered = (filter === 0 ? value : filter === 1 ? value - left : value - up) & 0xff;
				score += filtered < 128 ? filtered : 256 - filtered;
			}
			if (score < bestScore) {
				bestScore = score;
				best = filter;
			}
		}
		raw[out] = best;
		for (let x = 0; x < stride; x++) {
			const value = data[row + x];
			const left = x >= 4 ? data[row + x - 4] : 0;
			const up = y > 0 ? data[row - stride + x] : 0;
			raw[out + 1 + x] = (best === 0 ? value : best === 1 ? value - left : value - up) & 0xff;
		}
	}

	const header = Buffer.alloc(13);
	header.writeUInt32BE(width, 0);
	header.writeUInt32BE(height, 4);
	header[8] = 8;
	header[9] = 6;

	return Buffer.concat([SIGNATURE, chunk('IHDR', header), chunk('IDAT', deflateSync(raw, { level: 9 })), chunk('IEND', new Uint8Array(0))]);
};
