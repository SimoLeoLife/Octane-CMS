import type { Transaction } from 'kysely';
import type { Database } from './db/schema';
import { db } from './database';

/** Polaris' users_currency types, as AtomCMS' CurrencyTypes. */
export const CURRENCY_TYPE = { duckets: 0, diamonds: 5, points: 101 } as const;

export interface Balances {
	credits: number;
	duckets: number;
	diamonds: number;
	points: number;
}

export const balances = async (userId: number, credits: number): Promise<Balances> => {
	const rows = await db()
		.selectFrom('users_currency')
		.select(['type', 'amount'])
		.where('user_id', '=', userId)
		.where('type', 'in', Object.values(CURRENCY_TYPE))
		.execute();
	const amount = (type: number) => rows.find((row) => row.type === type)?.amount ?? 0;

	return {
		credits,
		duckets: amount(CURRENCY_TYPE.duckets),
		diamonds: amount(CURRENCY_TYPE.diamonds),
		points: amount(CURRENCY_TYPE.points)
	};
};

export class CurrencyGrantError extends Error {}

/**
 * Gives (or takes, with a negative amount) currency as AtomCMS' SendCurrency: live through RCON when the emulator
 * answers, else straight in the database, but never for a player who is in the hotel (the emulator would write
 * its own balance back over it).
 */
export const giveCurrency = async (userId: number, type: -1 | 0 | 5 | 101, amount: number): Promise<void> => {
	if (amount === 0) return;

	const { adjustCurrencyNow, rconReachable } = await import('./rcon');

	if (await rconReachable()) {
		await adjustCurrencyNow(userId, type, amount, false);
		return;
	}

	const user = await db().selectFrom('users').select('online').where('id', '=', userId).executeTakeFirst();

	if (!user || user.online !== '0') {
		throw new CurrencyGrantError(`Cannot change currency ${type} of online player ${userId} without a connected RCON.`);
	}

	if (type === -1) {
		await db().updateTable('users').set((eb) => ({ credits: eb('credits', '+', amount) })).where('id', '=', userId).execute();
		return;
	}

	const updated = await db()
		.updateTable('users_currency')
		.set((eb) => ({ amount: eb('amount', '+', amount) }))
		.where('user_id', '=', userId)
		.where('type', '=', type)
		.executeTakeFirst();

	if (Number(updated.numUpdatedRows) === 0) {
		await db().insertInto('users_currency').values({ user_id: userId, type, amount }).execute();
	}
};

export class SpendError extends Error {
	constructor(public readonly reason: 'online' | 'funds') {
		super(reason);
	}
}

/**
 * Takes a price from an offline player inside the caller's transaction (home shop, badge drawer). The player row
 * and the currency row are locked; a player in the hotel is refused, since the emulator keeps their balance in memory
 * and would write it back over this change.
 */
export const spendOffline = async (trx: Transaction<Database>, userId: number, type: -1 | 0 | 5 | 101, amount: number): Promise<void> => {
	const user = await trx.selectFrom('users').select(['online', 'credits']).where('id', '=', userId).forUpdate().executeTakeFirst();

	if (!user || user.online !== '0') throw new SpendError('online');
	if (amount <= 0) return;

	if (type === -1) {
		if (user.credits < amount) throw new SpendError('funds');
		await trx.updateTable('users').set((eb) => ({ credits: eb('credits', '-', amount) })).where('id', '=', userId).execute();
		return;
	}

	const row = await trx.selectFrom('users_currency').select('amount').where('user_id', '=', userId).where('type', '=', type).forUpdate().executeTakeFirst();

	if ((row?.amount ?? 0) < amount) throw new SpendError('funds');
	await trx.updateTable('users_currency').set((eb) => ({ amount: eb('amount', '-', amount) })).where('user_id', '=', userId).where('type', '=', type).execute();
};

/** credits / duckets / diamonds / points -> currency type. */
export const currencyTypeOf = (name: string): -1 | 0 | 5 | 101 | null =>
	({ credits: -1, duckets: 0, diamonds: 5, points: 101 } as const)[name.trim().toLowerCase() as 'credits'] ?? null;
