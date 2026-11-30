import { unlink } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { db } from './database';
import { env } from './env';
import { forgetSettings, setting } from './settings';
import { imageType, storeImage, UploadError } from './uploads';

/**
 * The logo generator (AtomCMS' ReplaceGeneratedLogo): the browser lays the letters out and sends one PNG; it becomes
 * the site logo (cms_logo). The previous generated logo is removed; a logo set by hand is left alone.
 */
export const LOGO_FONTS = ['atom', 'sunrise', 'marine', 'danlie', 'habton', 'habton_capitalized', 'habbo_modern'];

const FOLDER = 'generated-logos';
const MAX_BYTES = 2 * 1024 * 1024;
const GENERATED = /^\/storage\/generated-logos\/([0-9a-f]{32}\.png)$/;

/** The logo a fresh hotel starts with (the cms_logo default, migration 15). */
export const DEFAULT_LOGO = '/assets/images/octane-cms-logo.png';

const removeGenerated = async (path: string) => {
	const old = GENERATED.exec(path)?.[1];
	if (old) await unlink(join(resolve(env.storageDir), FOLDER, old)).catch(() => undefined);
};

const setLogo = async (logo: string) => {
	await db().insertInto('website_settings').values({ key: 'cms_logo', value: logo, comment: 'Logo' }).onDuplicateKeyUpdate({ value: logo }).execute();
	forgetSettings();
};

/** Back to the default logo; a generated logo file is removed. */
export const resetLogo = async (): Promise<{ from: string; to: string }> => {
	const previous = await setting('cms_logo');
	await setLogo(DEFAULT_LOGO);
	await removeGenerated(previous);
	return { from: previous, to: DEFAULT_LOGO };
};

export const useGeneratedLogo = async (file: File): Promise<{ from: string; to: string }> => {
	if (file.size > MAX_BYTES) throw new UploadError('The image may be at most 2 MB.');
	if (imageType(Buffer.from(await file.slice(0, 16).arrayBuffer()))?.extension !== 'png') throw new UploadError('Only PNG images can be uploaded.');

	const previous = await setting('cms_logo');
	const logo = `/storage/${await storeImage(file, FOLDER)}`;

	await setLogo(logo);
	await removeGenerated(previous);

	return { from: previous, to: logo };
};
