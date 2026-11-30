import { createHmac, timingSafeEqual } from 'node:crypto';
import { appKeyBytes } from './laravelCrypt';
import { env } from './env';

/** A key for Octane CMS's own signatures, derived from APP_KEY (never the key itself). */
const signingKey = (): Buffer => createHmac('sha256', appKeyBytes(env.appKey)).update('octane-cms-signed-v1').digest();

/** `data.signature`: the data is readable but cannot be changed or forged without APP_KEY. */
export const sign = (data: object, key = signingKey()): string => {
	const body = Buffer.from(JSON.stringify(data)).toString('base64url');

	return `${body}.${createHmac('sha256', key).update(body).digest('base64url')}`;
};

export const unsign = <T>(value: string | undefined, key = signingKey()): T | null => {
	if (!value) return null;

	const [body, signature, extra] = value.split('.');

	if (!body || !signature || extra !== undefined) return null;

	const expected = createHmac('sha256', key).update(body).digest();
	const given = Buffer.from(signature, 'base64url');

	if (given.length !== expected.length || !timingSafeEqual(given, expected)) return null;

	try {
		return JSON.parse(Buffer.from(body, 'base64url').toString('utf8')) as T;
	} catch {
		return null;
	}
};
