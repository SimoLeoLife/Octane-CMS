import { sql } from 'kysely';
import { db } from './database';
import { settings } from './settings';

export interface OnlineFriend {
	username: string;
	look: string;
	motto: string;
	lastOnline: number;
}

/** Friends in the hotel now, most recently active first (AtomCMS' onlineFriends). */
export const onlineFriends = async (userId: number, limit = 10): Promise<OnlineFriend[]> => {
	const rows = await db()
		.selectFrom('users')
		.select(['username', 'look', 'motto', 'last_online'])
		.where('online', '=', '1')
		.where('id', 'in', db().selectFrom('messenger_friendships').select('user_two_id').where('user_one_id', '=', userId))
		.orderBy('last_online', 'desc')
		.limit(limit)
		.execute();

	return rows.map((row) => ({ username: row.username, look: row.look, motto: row.motto, lastOnline: row.last_online }));
};

export interface ReferralStatus {
	code: string;
	total: number;
	needed: number;
	reward: number;
}

export const referralStatus = async (userId: number): Promise<ReferralStatus> => {
	const [user, referrals, values] = await Promise.all([
		db().selectFrom('users').select('referral_code').where('id', '=', userId).executeTakeFirst(),
		db().selectFrom('user_referrals').select('referrals_total').where('user_id', '=', userId).executeTakeFirst(),
		settings()
	]);

	return {
		code: user?.referral_code ?? '',
		total: Number(referrals?.referrals_total ?? 0),
		needed: Number(values.get('referrals_needed')) || 0,
		reward: Number(values.get('referral_reward_amount')) || 0
	};
};

export type ClaimResult = 'claimed' | 'not-enough' | 'must-be-offline';

/**
 * Claims the referral reward (AtomCMS' ClaimReferralReward): takes referrals_needed referrals and gives
 * referral_reward_amount diamonds. The referrals are only taken once the diamonds are given.
 */
export const claimReferralReward = async (userId: number, ip: string): Promise<ClaimResult> => {
	const values = await settings();
	const needed = Number(values.get('referrals_needed')) || 0;
	const reward = Number(values.get('referral_reward_amount')) || 0;

	if (needed < 1 || reward < 1) return 'not-enough';

	const { giveCurrency, CurrencyGrantError } = await import('./currency');

	return db()
		.transaction()
		.execute(async (trx) => {
			const row = await trx.selectFrom('user_referrals').select(['id', 'referrals_total']).where('user_id', '=', userId).forUpdate().executeTakeFirst();

			if (!row || Number(row.referrals_total) < needed) return 'not-enough';

			try {
				await giveCurrency(userId, 5, reward);
			} catch (error) {
				if (error instanceof CurrencyGrantError) return 'must-be-offline';
				throw error;
			}

			const stamp = new Date();
			await trx.updateTable('user_referrals').set({ referrals_total: sql`referrals_total - ${needed}`, updated_at: stamp }).where('id', '=', row.id).execute();
			await trx.insertInto('claimed_referral_logs').values({ user_id: userId, ip_address: ip.slice(0, 255), created_at: stamp, updated_at: stamp }).execute();

			return 'claimed';
		});
};
