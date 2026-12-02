import { createCipheriv, createDecipheriv, createHmac, randomBytes, timingSafeEqual } from 'node:crypto';

/**
 * Laravel's Crypt (AES-256-CBC + HMAC-SHA256, the AtomCMS default) so values AtomCMS encrypted, such as the
 * two-factor secrets Fortify stores, can be read and written with the same APP_KEY.
 */
export const appKeyBytes = (appKey: string): Buffer => {
	const value = appKey.trim();
	let key: Buffer;

	if (value.startsWith('base64:')) {
		key = Buffer.from(value.slice(7), 'base64');
	} else if (/^[A-Za-z0-9+/]{43}=$/.test(value)) {
		// The base64 key without its "base64:" prefix: an easy slip when copying it into .env.
		key = Buffer.from(value, 'base64');
	} else {
		key = Buffer.from(value, 'utf8');
	}

	if (key.length !== 32) {
		throw new Error('APP_KEY must be the 32-byte AES-256 key of AtomCMS ("base64:...")');
	}

	return key;
};

interface Payload {
	iv: string;
	value: string;
	mac: string;
	tag?: string;
}

/** PHP's serialize() of a string, which Laravel's encrypt() applies by default. */
export const phpSerializeString = (value: string): string => `s:${Buffer.byteLength(value, 'utf8')}:"${value}";`;

/** Reads a serialized PHP string back (other serialized types are refused). */
export const phpUnserializeString = (value: string): string => {
	const match = /^s:(\d+):"([\s\S]*)";$/.exec(value);

	if (!match || Buffer.byteLength(match[2], 'utf8') !== Number(match[1])) {
		throw new Error('Not a serialized PHP string');
	}

	return match[2];
};

const mac = (key: Buffer, iv: string, value: string): Buffer => createHmac('sha256', key).update(iv + value).digest();

export const laravelDecrypt = (encrypted: string, appKey: string, unserialize = true): string => {
	const key = appKeyBytes(appKey);
	let payload: Payload;

	try {
		payload = JSON.parse(Buffer.from(encrypted, 'base64').toString('utf8')) as Payload;
	} catch {
		throw new Error('The payload is invalid');
	}

	if (typeof payload?.iv !== 'string' || typeof payload.value !== 'string' || typeof payload.mac !== 'string') {
		throw new Error('The payload is invalid');
	}

	const expected = mac(key, payload.iv, payload.value);
	const given = Buffer.from(payload.mac, 'hex');

	if (given.length !== expected.length || !timingSafeEqual(given, expected)) {
		throw new Error('The MAC is invalid');
	}

	const decipher = createDecipheriv('aes-256-cbc', key, Buffer.from(payload.iv, 'base64'));
	const plain = Buffer.concat([decipher.update(Buffer.from(payload.value, 'base64')), decipher.final()]).toString('utf8');

	return unserialize ? phpUnserializeString(plain) : plain;
};

export const laravelEncrypt = (value: string, appKey: string, serialize = true): string => {
	const key = appKeyBytes(appKey);
	const ivBytes = randomBytes(16);
	const cipher = createCipheriv('aes-256-cbc', key, ivBytes);
	const encrypted = Buffer.concat([cipher.update(serialize ? phpSerializeString(value) : value, 'utf8'), cipher.final()]);
	const iv = ivBytes.toString('base64');
	const body = encrypted.toString('base64');
	const payload: Payload = { iv, value: body, mac: mac(key, iv, body).toString('hex'), tag: '' };

	return Buffer.from(JSON.stringify(payload), 'utf8').toString('base64');
};
