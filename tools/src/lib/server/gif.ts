/**
 * A small GIF89a encoder for drawn badges. The browser sends raw RGBA pixels and the server builds the GIF itself,
 * so no uploaded image file is ever decoded. Pixels with alpha below 128 become transparent; more than 255 colours
 * are reduced by dropping low bits until they fit.
 */

const MAX_CODES = 4096;

/** Standard GIF LZW (variable code size, clear code when the table is full), packed into 255-byte sub-blocks. */
const lzw = (indices: Uint8Array, minCodeSize: number): Buffer => {
	const clear = 1 << minCodeSize;
	const end = clear + 1;
	const bytes: number[] = [];
	let codeSize = minCodeSize + 1;
	let next = end + 1;
	let table = new Map<number, number>();
	let buffer = 0;
	let bits = 0;

	const emit = (code: number) => {
		buffer |= code << bits;
		bits += codeSize;
		while (bits >= 8) {
			bytes.push(buffer & 0xff);
			buffer >>>= 8;
			bits -= 8;
		}
	};

	emit(clear);
	let prefix = indices[0];

	for (let i = 1; i < indices.length; i++) {
		const pixel = indices[i];
		const key = (prefix << 8) | pixel;
		const found = table.get(key);

		if (found !== undefined) {
			prefix = found;
			continue;
		}

		emit(prefix);

		if (next === MAX_CODES) {
			emit(clear);
			table = new Map();
			next = end + 1;
			codeSize = minCodeSize + 1;
		} else {
			if (next >= 1 << codeSize) codeSize++;
			table.set(key, next++);
		}

		prefix = pixel;
	}

	emit(prefix);
	emit(end);
	if (bits > 0) bytes.push(buffer & 0xff);

	const blocks: number[] = [];
	for (let i = 0; i < bytes.length; i += 255) {
		const chunk = bytes.slice(i, i + 255);
		blocks.push(chunk.length, ...chunk);
	}
	blocks.push(0);

	return Buffer.from(blocks);
};

/** The colours of the opaque pixels, reduced until at most 255 remain (index 0 is transparent). */
const palette = (rgba: Uint8Array): { colours: number[]; reduce: (value: number) => number } => {
	for (let drop = 0; drop < 8; drop++) {
		const mask = (0xff << drop) & 0xff;
		const half = drop === 0 ? 0 : 1 << (drop - 1);
		const reduce = (value: number) => (value & mask) | half;
		const unique = new Set<number>();

		for (let i = 0; i < rgba.length; i += 4) {
			if (rgba[i + 3] < 128) continue;
			unique.add((reduce(rgba[i]) << 16) | (reduce(rgba[i + 1]) << 8) | reduce(rgba[i + 2]));
			if (unique.size > 255) break;
		}

		if (unique.size <= 255) return { colours: [...unique], reduce };
	}

	throw new Error('unreachable');
};

export const encodeGif = (rgba: Uint8Array, width: number, height: number): Buffer => {
	if (rgba.length !== width * height * 4) throw new Error('Pixel data does not match the size.');

	const { colours, reduce } = palette(rgba);
	const indexOf = new Map(colours.map((colour, index) => [colour, index + 1]));
	const tableBits = Math.max(1, Math.ceil(Math.log2(colours.length + 1)));
	const tableSize = 1 << tableBits;
	const indices = new Uint8Array(width * height);

	for (let p = 0; p < indices.length; p++) {
		const i = p * 4;
		indices[p] = rgba[i + 3] < 128 ? 0 : indexOf.get((reduce(rgba[i]) << 16) | (reduce(rgba[i + 1]) << 8) | reduce(rgba[i + 2]))!;
	}

	const table = Buffer.alloc(tableSize * 3);
	colours.forEach((colour, index) => {
		table[(index + 1) * 3] = colour >> 16;
		table[(index + 1) * 3 + 1] = (colour >> 8) & 0xff;
		table[(index + 1) * 3 + 2] = colour & 0xff;
	});

	const header = Buffer.alloc(13);
	header.write('GIF89a', 0, 'ascii');
	header.writeUInt16LE(width, 6);
	header.writeUInt16LE(height, 8);
	header[10] = 0x80 | ((tableBits - 1) << 4) | (tableBits - 1);

	// Graphic control extension: transparent colour index 0.
	const control = Buffer.from([0x21, 0xf9, 0x04, 0x01, 0x00, 0x00, 0x00, 0x00]);
	const descriptor = Buffer.alloc(10);
	descriptor[0] = 0x2c;
	descriptor.writeUInt16LE(width, 5);
	descriptor.writeUInt16LE(height, 7);

	const minCodeSize = Math.max(2, tableBits);

	return Buffer.concat([header, table, control, descriptor, Buffer.from([minCodeSize]), lzw(indices, minCodeSize), Buffer.from([0x3b])]);
};
