import { timingSafeEqual } from 'node:crypto';
import bcrypt from 'bcryptjs';

/** Laravel's default bcrypt cost; AtomCMS and Polaris read these hashes too. */
const COST = 12;

/** A hash of nothing anyone types, compared against for unknown names. */
const DUMMY_HASH = '$2b$12$.diCq0epy8yV/1xzVslCJunEf7EPRlVKokhijON0HIGy4OpOwD7Cu';

const BCRYPT = /^\$2[abxy]\$(\d{2})\$/;

/** A new hash in PHP's $2y$ form, so AtomCMS keeps accepting it. */
export const hashPassword = async (password: string): Promise<string> =>
	(await bcrypt.hash(password, COST)).replace(/^\$2[ab]\$/, '$2y$');

export interface PasswordCheck {
	valid: boolean;
	/** The password should be stored again (plain text, or bcrypt of another cost). */
	rehash: boolean;
}

/**
 * Checks a password the way AtomCMS' PasswordVerifier does: bcrypt hashes are verified ($2y$ is the same
 * algorithm as $2a$/$2b$), and a plain-text password (an old PlusEMU database) is compared in constant time and
 * then replaced by a hash. Other hash kinds (argon2) are not supported here and never match.
 */
export const checkPassword = async (password: string, stored: string | null | undefined): Promise<PasswordCheck> => {
	if (!stored) {
		// As long as a real check, so the answer time does not tell whether the name exists.
		await bcrypt.compare(password, DUMMY_HASH);
		return { valid: false, rehash: false };
	}

	const match = BCRYPT.exec(stored);

	if (match) {
		const valid = await bcrypt.compare(password, stored.replace(/^\$2[xy]\$/, '$2b$'));

		return { valid, rehash: valid && Number(match[1]) !== COST };
	}

	if (stored.startsWith('$')) {
		return { valid: false, rehash: false };
	}

	const a = Buffer.from(stored);
	const b = Buffer.from(password);

	return a.length === b.length && timingSafeEqual(a, b) ? { valid: true, rehash: true } : { valid: false, rehash: false };
};
