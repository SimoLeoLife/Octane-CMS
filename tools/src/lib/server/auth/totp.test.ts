import { describe, expect, it } from 'vitest';
import { base32Decode, base32Encode, hotp, newTotpSecret, verifyTotp } from './totp';

describe('TOTP', () => {
	it('matches the RFC 4226 test vectors', () => {
		const secret = Buffer.from('12345678901234567890');
		expect([0, 1, 2, 9].map((counter) => hotp(secret, counter))).toEqual(['755224', '287082', '359152', '520489']);
	});

	it('round-trips base32', () => {
		const secret = newTotpSecret();
		expect(secret).toMatch(/^[A-Z2-7]{32}$/);
		expect(base32Encode(base32Decode(secret))).toBe(secret);
	});

	it('accepts the current code and one step of drift, nothing else', () => {
		const secret = base32Encode(Buffer.from('12345678901234567890'));
		const now = 59_000; // step 1
		expect(verifyTotp(secret, hotp(base32Decode(secret), 1), now)).toBe(1);
		expect(verifyTotp(secret, hotp(base32Decode(secret), 2), now)).toBe(2);
		expect(verifyTotp(secret, hotp(base32Decode(secret), 3), now)).toBeNull();
		expect(verifyTotp(secret, '12345', now)).toBeNull();
	});
});
