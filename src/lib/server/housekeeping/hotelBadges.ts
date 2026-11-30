import { readdir, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { db } from '../database';
import { grantBadge, readExternalTexts, updateExternalTexts } from '../drawnBadges';
import { env } from '../env';
import { encodeGif } from '../gif';

/**
 * Hotel badges for staff: find a badge in the hotel's badge folder (DRAWN_BADGES_DIR), upload one (a GIF is kept as
 * it is, animation included; any other picture arrives as pixels and is written as a GIF here), set its name and
 * description in the client's ExternalTexts.json, and give it to a player.
 */
export const BADGE_CODE = /^[A-Za-z0-9_-]{1,32}$/;
const MAX_GIF_BYTES = 512 * 1024;
const MAX_SIDE = 200;

export class HotelBadgeError extends Error {}

const folder = () => (env.drawnBadgesDir ? resolve(env.drawnBadgesDir) : null);

let listing: { at: number; codes: string[] } | null = null;

const badgeCodes = async (): Promise<string[]> => {
	const directory = folder();
	if (!directory) return [];
	if (listing && Date.now() - listing.at < 60_000) return listing.codes;

	const files = await readdir(directory).catch(() => [] as string[]);
	listing = { at: Date.now(), codes: files.filter((file) => /\.gif$/i.test(file)).map((file) => file.slice(0, -4)).filter((code) => BADGE_CODE.test(code)).sort() };
	return listing.codes;
};

export interface HotelBadge {
	code: string;
	name: string;
	description: string;
}

/** Badges whose code contains the search (or whose name does), at most 60. */
export const searchBadges = async (search: string): Promise<{ badges: HotelBadge[]; total: number; folder: boolean; texts: boolean }> => {
	const [codes, texts] = await Promise.all([badgeCodes(), readExternalTexts()]);
	const needle = search.trim().toLowerCase();
	const text = (key: string) => (typeof texts?.[key] === 'string' ? (texts[key] as string) : '');
	const matches = codes.filter((code) => !needle || code.toLowerCase().includes(needle) || text(`badge_name_${code}`).toLowerCase().includes(needle));

	return {
		badges: matches.slice(0, 60).map((code) => ({ code, name: text(`badge_name_${code}`), description: text(`badge_desc_${code}`) })),
		total: matches.length,
		folder: folder() !== null,
		texts: texts !== null
	};
};

/** Width and height of a GIF from its header, or null when the bytes are not a GIF. */
export const gifSize = (bytes: Buffer): { width: number; height: number } | null =>
	bytes.length > 10 && (bytes.toString('ascii', 0, 6) === 'GIF87a' || bytes.toString('ascii', 0, 6) === 'GIF89a') ? { width: bytes.readUInt16LE(6), height: bytes.readUInt16LE(8) } : null;

export type BadgeImage = { gif: Buffer } | { pixels: Uint8Array; width: number; height: number };

/** Writes <code>.gif into the badge folder; an existing badge is only replaced when asked. */
export const uploadBadge = async (code: string, image: BadgeImage, replace: boolean): Promise<void> => {
	const directory = folder();

	if (!directory) throw new HotelBadgeError('Badges path not configured.');
	if (!BADGE_CODE.test(code)) throw new HotelBadgeError('A badge code is up to 32 letters, digits, - or _.');

	let bytes: Buffer;

	if ('gif' in image) {
		const size = gifSize(image.gif);
		if (!size || image.gif.length > MAX_GIF_BYTES) throw new HotelBadgeError('Badges are GIF, PNG or JPEG pictures of at most 200 x 200 pixels.');
		if (size.width < 1 || size.height < 1 || size.width > MAX_SIDE || size.height > MAX_SIDE) throw new HotelBadgeError('Badges are GIF, PNG or JPEG pictures of at most 200 x 200 pixels.');
		bytes = image.gif;
	} else {
		if (image.width < 1 || image.height < 1 || image.width > MAX_SIDE || image.height > MAX_SIDE || image.pixels.length !== image.width * image.height * 4) {
			throw new HotelBadgeError('Badges are GIF, PNG or JPEG pictures of at most 200 x 200 pixels.');
		}
		bytes = encodeGif(image.pixels, image.width, image.height);
	}

	try {
		await writeFile(join(directory, `${code}.gif`), bytes, { flag: replace ? 'w' : 'wx' });
	} catch (error) {
		const failure = (error as NodeJS.ErrnoException).code;
		if (failure === 'EEXIST') throw new HotelBadgeError('A badge with this code already exists; tick "Replace" to overwrite it.');
		throw new HotelBadgeError(`The badge could not be saved in the badge folder (${failure ?? 'error'}).`);
	}

	listing = null;
};

/** Sets (or, when both are empty, removes) the badge's name and description in the client texts. */
export const setBadgeTexts = async (code: string, name: string, description: string): Promise<'updated' | 'skipped' | 'failed'> => {
	if (!BADGE_CODE.test(code)) throw new HotelBadgeError('A badge code is up to 32 letters, digits, - or _.');

	const clean = (value: string, max: number) => value.replace(/[\u0000-\u001F\u007F<>]/g, '').trim().slice(0, max);
	const badgeName = clean(name, 100);
	const badgeDescription = clean(description, 255);

	return updateExternalTexts((texts) => {
		if (!badgeName && !badgeDescription) {
			delete texts[`badge_name_${code}`];
			delete texts[`badge_desc_${code}`];
			return;
		}
		texts[`badge_name_${code}`] = badgeName;
		texts[`badge_desc_${code}`] = badgeDescription;
	});
};

/** Gives a badge to a player (RCON givebadge, else users_badges); any code, as official badges need no file here. */
export const giveBadge = async (userId: number, code: string): Promise<'given' | 'owned'> => {
	if (!BADGE_CODE.test(code)) throw new HotelBadgeError('A badge code is up to 32 letters, digits, - or _.');

	const owned = await db().selectFrom('users_badges').select('id').where('user_id', '=', userId).where('badge_code', '=', code).executeTakeFirst();
	if (owned) return 'owned';

	await grantBadge(userId, code);
	return 'given';
};

export const takeBadge = (userId: number, code: string) => db().deleteFrom('users_badges').where('user_id', '=', userId).where('badge_code', '=', code).executeTakeFirst();

export const badgesOf = async (userId: number) => (await db().selectFrom('users_badges').select('badge_code').where('user_id', '=', userId).orderBy('id', 'desc').limit(200).execute()).map((row) => row.badge_code);
