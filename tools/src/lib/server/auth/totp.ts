import { createHmac, randomBytes } from 'node:crypto';

const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

export const base32Decode = (input: string): Buffer => {
	const clean = input.toUpperCase().replace(/[\s=]/g, '');
	let bits = 0;
	let value = 0;
	const out: number[] = [];

	for (const char of clean) {
		const index = ALPHABET.indexOf(char);

		if (index < 0) throw new Error('Invalid base32');

		value = (value << 5) | index;
		bits += 5;

		if (bits >= 8) {
			out.push((value >>> (bits - 8)) & 0xff);
			bits -= 8;
		}
	}

	return Buffer.from(out);
};

export const base32Encode = (bytes: Buffer): string => {
	let bits = 0;
	let value = 0;
	let out = '';

	for (const byte of bytes) {
		value = (value << 8) | byte;
		bits += 8;

		while (bits >= 5) {
			out += ALPHABET[(value >>> (bits - 5)) & 31];
			bits -= 5;
		}
	}

	return bits > 0 ? out + ALPHABET[(value << (5 - bits)) & 31] : out;
};

/** RFC 4226 HOTP, 6 digits, SHA-1 (what Fortify / Google Authenticator use). */
export const hotp = (secret: Buffer, counter: number): string => {
	const message = Buffer.alloc(8);
	message.writeBigUInt64BE(BigInt(counter));
	const digest = createHmac('sha1', secret).update(message).digest();
	const offset = digest[digest.length - 1] & 0x0f;
	const code = (digest.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;

	return code.toString().padStart(6, '0');
};

/**
 * The time step a code belongs to, or null. Codes of one step before and after are accepted (clock drift), as
 * Fortify's window. The caller refuses a step it already accepted, so a code cannot be used twice.
 */
export const verifyTotp = (secretBase32: string, code: string, nowMs = Date.now(), window = 1): number | null => {
	if (!/^\d{6}$/.test(code)) return null;

	const secret = base32Decode(secretBase32);
	const step = Math.floor(nowMs / 30_000);

	for (let offset = -window; offset <= window; offset++) {
		if (hotp(secret, step + offset) === code) return step + offset;
	}

	return null;
};

/** A new 160-bit secret in base32, as Fortify generates. */
export const newTotpSecret = (): string => base32Encode(randomBytes(20));
