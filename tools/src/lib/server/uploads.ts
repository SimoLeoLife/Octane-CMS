import { randomBytes } from 'node:crypto';
import { mkdir, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { env } from './env';

/** Image types an upload may be, recognised by their first bytes (never by the file name the browser sends). */
const SIGNATURES: [type: string, extension: string, test: (bytes: Buffer) => boolean][] = [
	['image/png', 'png', (b) => b.length > 8 && b.readUInt32BE(0) === 0x89504e47],
	['image/jpeg', 'jpg', (b) => b.length > 3 && b[0] === 0xff && b[1] === 0xd8 && b[2] === 0xff],
	['image/gif', 'gif', (b) => b.length > 6 && b.toString('ascii', 0, 6).startsWith('GIF8')],
	['image/webp', 'webp', (b) => b.length > 12 && b.toString('ascii', 0, 4) === 'RIFF' && b.toString('ascii', 8, 12) === 'WEBP']
];

export const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

export class UploadError extends Error {}

export const imageType = (bytes: Buffer): { type: string; extension: string } | null => {
	const match = SIGNATURES.find(([, , test]) => test(bytes));

	return match ? { type: match[0], extension: match[1] } : null;
};

/**
 * Stores an uploaded image under STORAGE_DIR/<folder>/ with a random name and returns the path as /storage/ serves
 * it ("<folder>/<name>.<ext>"). Only PNG, JPEG, GIF and WebP up to 5 MB.
 */
export const storeImage = async (file: File, folder: string): Promise<string> => {
	if (!/^[a-z0-9_-]+$/.test(folder)) throw new UploadError('Invalid folder');
	if (file.size === 0) throw new UploadError('The file is empty.');
	if (file.size > MAX_UPLOAD_BYTES) throw new UploadError('The image may be at most 5 MB.');

	const bytes = Buffer.from(await file.arrayBuffer());
	const kind = imageType(bytes);

	if (!kind) throw new UploadError('Only PNG, JPEG, GIF and WebP images can be uploaded.');

	const name = `${randomBytes(16).toString('hex')}.${kind.extension}`;
	const directory = join(resolve(env.storageDir), folder);

	try {
		await mkdir(directory, { recursive: true });
		await writeFile(join(directory, name), bytes, { flag: 'wx' });
	} catch (error) {
		// Usually the folder belongs to another user than the one the website runs as.
		const code = (error as NodeJS.ErrnoException).code ?? 'error';
		console.error(`[octane-cms] could not save an upload in ${directory} (${code}); give the user the website runs as write access to STORAGE_DIR.`);
		throw new UploadError(`The website cannot save files in its upload folder (${directory}, ${code}). Give the user the website runs as write access to that folder (STORAGE_DIR).`);
	}

	return `${folder}/${name}`;
};
