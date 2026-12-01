import { randomBytes, timingSafeEqual } from 'node:crypto';
import { db } from '../database';
import { env } from '../env';
import { laravelDecrypt, laravelEncrypt } from '../laravelCrypt';
import { verifyTotp } from './totp';

/** The last accepted time step per player: a code is never accepted twice (Fortify does the same). */
const lastStep = new Map<number, number>();

const recoveryCode = (): string => {
	const part = () => randomBytes(10).toString('base64url').replace(/[^A-Za-z0-9]/g, '').padEnd(10, 'x').slice(0, 10);
	return `${part()}-${part()}`;
};

const same = (a: string, b: string): boolean => {
	const x = Buffer.from(a);
	const y = Buffer.from(b);
	return x.length === y.length && timingSafeEqual(x, y);
};

/**
 * Checks a two-factor code (six digits from the app) or a recovery code for a player, with the secrets AtomCMS
 * stored (Laravel-encrypted with APP_KEY). A used recovery code is replaced by a new one, as Fortify does.
 */
export const verifyTwoFactor = async (userId: number, input: { code?: string; recoveryCode?: string }): Promise<boolean> => {
	const user = await db()
		.selectFrom('users')
		.select(['two_factor_secret', 'two_factor_recovery_codes'])
		.where('id', '=', userId)
		.executeTakeFirst();

	if (!user?.two_factor_secret) return false;

	const code = input.code?.replace(/\s/g, '') ?? '';

	if (code) {
		const step = verifyTotp(laravelDecrypt(user.two_factor_secret, env.appKey), code);

		if (step === null || step <= (lastStep.get(userId) ?? -1)) return false;

		lastStep.set(userId, step);

		return true;
	}

	const recovery = input.recoveryCode?.trim() ?? '';

	if (!recovery || !user.two_factor_recovery_codes) return false;

	const codes = JSON.parse(laravelDecrypt(user.two_factor_recovery_codes, env.appKey)) as unknown;

	if (!Array.isArray(codes)) return false;

	const index = codes.findIndex((stored) => typeof stored === 'string' && same(stored, recovery));

	if (index < 0) return false;

	codes[index] = recoveryCode();
	await db()
		.updateTable('users')
		.set({ two_factor_recovery_codes: laravelEncrypt(JSON.stringify(codes), env.appKey) })
		.where('id', '=', userId)
		.execute();

	return true;
};
