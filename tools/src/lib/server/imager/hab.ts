import { inflateRawSync, inflateSync } from 'node:zlib';

/**
 * Habbo's .hab asset bundle, as the renderer reads it (Octane-Renderer packages/utils/src/HabBundle.ts):
 *
 * | offset | size | field                                  |
 * |--------|------|----------------------------------------|
 * | 0      | 4    | magic "HAB\0"                          |
 * | 4      | 2    | version (u16 LE), 1                    |
 * | 6      | 2    | flags (u16 LE)                         |
 * | 8      | 4    | compressed index length (u32 LE)       |
 * | 12     | 4    | uncompressed index length (u32 LE)     |
 * | 16     | 4    | data section length (u32 LE)           |
 * | 20     | ...  | zlib JSON index, then the data section |
 *
 * Every length and offset is checked before it is used, and nothing inflates past its declared size, so a damaged
 * or hostile file fails instead of eating memory.
 */

export interface HabEntry {
	name: string;
	mimeType: string;
	bytes: Buffer;
}

const HEADER_LENGTH = 20;
const MAX_INDEX_LENGTH = 4 * 1024 * 1024;
const MAX_ENTRIES = 64;
/** The largest single entry (a sprite sheet PNG or the JSON manifest), inflated. */
const MAX_ENTRY_LENGTH = 64 * 1024 * 1024;

export class HabError extends Error {}

const inflate = (stored: Buffer, limit: number): Buffer => {
	try {
		return inflateSync(stored, { maxOutputLength: limit });
	} catch {
		return inflateRawSync(stored, { maxOutputLength: limit });
	}
};

export const readHab = (buffer: Buffer): { name: string; entries: HabEntry[] } => {
	if (buffer.length < HEADER_LENGTH || buffer.readUInt32BE(0) !== 0x48414200) throw new HabError('not a .hab bundle');

	const version = buffer.readUInt16LE(4);
	const indexLength = buffer.readUInt32LE(8);
	const indexRawLength = buffer.readUInt32LE(12);
	const dataLength = buffer.readUInt32LE(16);
	const dataStart = HEADER_LENGTH + indexLength;

	if (version !== 1) throw new HabError(`.hab version ${version} is not supported`);
	if (indexLength > MAX_INDEX_LENGTH || indexRawLength > MAX_INDEX_LENGTH) throw new HabError('.hab index too large');
	if (dataStart + dataLength > buffer.length) throw new HabError('.hab shorter than its header says');

	let index: { format?: string; name?: string; entries?: { name?: unknown; mimeType?: unknown; offset?: unknown; storedLength?: unknown; originalLength?: unknown; compression?: unknown }[] };
	try {
		const raw = inflate(buffer.subarray(HEADER_LENGTH, dataStart), MAX_INDEX_LENGTH);
		if (indexRawLength && raw.length !== indexRawLength) throw new HabError('.hab index has the wrong length');
		index = JSON.parse(raw.toString('utf8'));
	} catch (error) {
		throw error instanceof HabError ? error : new HabError('.hab index unreadable');
	}

	if (index?.format !== 'hab' || !Array.isArray(index.entries) || index.entries.length > MAX_ENTRIES) throw new HabError('not a "hab" index');

	const names = new Set<string>();
	const entries: HabEntry[] = [];

	for (const entry of index.entries) {
		const { name, offset, storedLength, originalLength, compression } = entry ?? {};
		if (typeof name !== 'string' || names.has(name)) throw new HabError('.hab entry missing or listed twice');
		if (!Number.isSafeInteger(offset) || !Number.isSafeInteger(storedLength)) throw new HabError(`.hab entry ${name} has no place`);
		if ((offset as number) < 0 || (storedLength as number) < 0 || (offset as number) + (storedLength as number) > dataLength) throw new HabError(`.hab entry ${name} lies outside the data`);
		if (compression !== undefined && compression !== 'deflate' && compression !== 'none') throw new HabError(`.hab entry ${name} uses unknown compression`);
		if (originalLength !== undefined && (!Number.isSafeInteger(originalLength) || (originalLength as number) > MAX_ENTRY_LENGTH)) throw new HabError(`.hab entry ${name} too large`);

		names.add(name);
		const stored = buffer.subarray(dataStart + (offset as number), dataStart + (offset as number) + (storedLength as number));
		const bytes = compression === 'deflate' ? inflate(stored, (originalLength as number | undefined) ?? MAX_ENTRY_LENGTH) : Buffer.from(stored);
		if (originalLength !== undefined && bytes.length !== originalLength) throw new HabError(`.hab entry ${name} has the wrong length`);

		entries.push({ name, mimeType: typeof entry.mimeType === 'string' ? entry.mimeType : '', bytes });
	}

	return { name: typeof index.name === 'string' ? index.name : '', entries };
};
