import bcrypt from 'bcryptjs';
import { describe, expect, it } from 'vitest';
import { checkPassword, hashPassword } from './password';

describe('passwords', () => {
	it('stores new hashes in the $2y$ form PHP writes', async () => {
		const hash = await hashPassword('secret123');

		expect(hash.startsWith('$2y$12$')).toBe(true);
		expect(await checkPassword('secret123', hash)).toEqual({ valid: true, rehash: false });
		expect((await checkPassword('wrong', hash)).valid).toBe(false);
	});

	it('accepts a hash PHP made ($2y$) and asks to rehash another cost', async () => {
		const php = (await bcrypt.hash('hunter22', 10)).replace(/^\$2[ab]\$/, '$2y$');

		expect(await checkPassword('hunter22', php)).toEqual({ valid: true, rehash: true });
	});

	it('compares an old plain-text password and asks to hash it', async () => {
		expect(await checkPassword('plain', 'plain')).toEqual({ valid: true, rehash: true });
		expect((await checkPassword('plain', 'Plain')).valid).toBe(false);
		expect((await checkPassword('', '')).valid).toBe(false);
	});

	it('never matches hash kinds it cannot check', async () => {
		expect((await checkPassword('x', '$argon2id$v=19$m=65536,t=4,p=1$abc$def')).valid).toBe(false);
	});
});
