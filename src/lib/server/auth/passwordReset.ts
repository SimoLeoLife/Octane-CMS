import { createHash, randomUUID } from 'node:crypto';
import { db } from '../database';
import { env } from '../env';
import { escapeHtml, sendMail } from '../mail';
import { hit } from '../ratelimit';
import { hashPassword } from './password';
import { endOtherSessions } from './session';

/** Stored hashed (as AtomCMS does), so reading the table never gives a working link. */
export const hashResetToken = (token: string): string => createHash('sha256').update(token).digest('hex');

/** The account with exactly this address (the column's collation may also match look-alike spellings). */
const accountFor = async (mail: string): Promise<{ id: number; mail: string } | null> => {
	const rows = await db().selectFrom('users').select(['id', 'mail']).where('mail', '=', mail).execute();
	const exact = rows.find((row) => row.mail === mail);
	const only = rows.length === 1 ? rows[0] : undefined;
	const match = exact ?? only;

	return match?.mail ? { id: match.id, mail: match.mail } : null;
};

export interface ResetMailTexts {
	subject: string;
	heading: string;
	body: string;
	button: string;
}

/**
 * Mails a reset link when the address belongs to a player. The answer is the same either way, so nobody can find
 * out which addresses have accounts; at most three mails per account per token lifetime.
 */
export const requestPasswordReset = async (mail: string, texts: ResetMailTexts): Promise<void> => {
	const user = await accountFor(mail);

	if (!user || !hit(`reset-mail:${user.id}`, 3, env.passwordResetMinutes * 60_000)) return;

	// At most one mail a minute per account, also after a restart (the limit above lives in memory).
	const last = await db().selectFrom('website_password_resets').select('created_at').where('email', '=', user.mail).executeTakeFirst();
	if (last?.created_at && Date.now() - new Date(last.created_at).getTime() < 60_000) return;

	const token = randomUUID();

	await db().deleteFrom('website_password_resets').where('email', '=', user.mail).execute();
	await db().insertInto('website_password_resets').values({ email: user.mail, token: hashResetToken(token), created_at: new Date() }).execute();

	const url = `${env.origin}/reset-password/${token}`;

	await sendMail({
		to: user.mail,
		subject: texts.subject,
		text: `${texts.heading}\n\n${texts.body}\n${url}\n`,
		html: `<h1>${escapeHtml(texts.heading)}</h1><p>${escapeHtml(texts.body)}</p><p><a href="${escapeHtml(url)}">${escapeHtml(texts.button)}</a></p>`
	});
};

/** The player a still-valid token belongs to, or null (an expired token is removed). */
export const resetTokenOwner = async (token: string): Promise<number | null> => {
	if (!/^[0-9a-f-]{36}$/i.test(token)) return null;

	const row = await db()
		.selectFrom('website_password_resets')
		.select(['email', 'token', 'created_at'])
		.where('token', '=', hashResetToken(token))
		.executeTakeFirst();

	if (!row) return null;

	const age = Date.now() - (row.created_at ? new Date(row.created_at).getTime() : 0);

	if (age > env.passwordResetMinutes * 60_000) {
		await db().deleteFrom('website_password_resets').where('token', '=', row.token).execute();
		return null;
	}

	return (await accountFor(row.email))?.id ?? null;
};

/** Sets the new password, uses up the token and signs the player out everywhere. */
export const resetPassword = async (token: string, password: string): Promise<boolean> => {
	const userId = await resetTokenOwner(token);

	if (userId === null) return false;

	await db().updateTable('users').set({ password: await hashPassword(password) }).where('id', '=', userId).execute();
	await db().deleteFrom('website_password_resets').where('token', '=', hashResetToken(token)).execute();
	await endOtherSessions(userId);
	// Whoever had the account may have connected a sign-in of their own: a reset removes them all (the owner can
	// connect theirs again in the account settings).
	await db().deleteFrom('website_social_logins').where('user_id', '=', userId).execute();

	return true;
};
