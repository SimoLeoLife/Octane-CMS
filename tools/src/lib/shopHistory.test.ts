import { describe, expect, it } from 'vitest';
import { historyLabel } from './shopHistory';

const t = (text: string, replacements: Record<string, string | number> = {}) => text.replace(/:(\w+)/g, (match, key: string) => String(replacements[key] ?? match));

describe('shop history lines', () => {
	it('names what happened', () => {
		expect(historyLabel(t, { kind: 'purchase', name: 'Club', other: null, status: null })).toBe('Bought Club');
		expect(historyLabel(t, { kind: 'gift-sent', name: 'Club', other: 'anna', status: null })).toBe('Bought Club for anna');
		expect(historyLabel(t, { kind: 'gift-received', name: 'Club', other: 'bob', status: null })).toBe('bob gave you Club');
		expect(historyLabel(t, { kind: 'voucher', name: '', other: null, status: null })).toBe('Redeemed a voucher');
	});

	it('shows how far a top-up got', () => {
		expect(historyLabel(t, { kind: 'topup', name: '', other: null, status: 'COMPLETED' })).toBe('Top up (Completed)');
		expect(historyLabel(t, { kind: 'topup', name: '', other: null, status: 'CREATED' })).toBe('Top up (Not finished)');
		expect(historyLabel(t, { kind: 'topup', name: '', other: null, status: 'VOIDED' })).toBe('Top up (Cancelled)');
		expect(historyLabel(t, { kind: 'topup', name: '', other: null, status: 'REVIEW' })).toBe('Top up (In review)');
	});
});

describe('shop pages in every language', () => {
	/** The texts of the shop, prepaid and history pages and the login window. */
	const TEXTS = [
		':count left',
		':hotel is run by:',
		':username gave you :name',
		'A question about your account or a purchase?',
		'Add money to your website balance with PayPal, then spend it on packages in the shop.',
		'All packages',
		'All real ways to top up are shown here. Buying credits anywhere else can get you scammed and banned.',
		'Always ask your parents or whoever pays the bills for permission first.',
		'Amount',
		'Bought :name',
		'Bought :name for :username',
		'Buy :hotel credits and more',
		'Buy :name for :price?',
		'Buy as a gift',
		'Buy now',
		'Cancelled',
		'Choose an amount between 1 and :max.',
		'Choose how to buy',
		'Completed',
		'Get prepaid',
		'Got a voucher code? Enter it here and its value is added to your balance.',
		'In review',
		'Includes the following items:',
		'Info & help',
		'Log in to buy',
		'More',
		'My history',
		'Not finished',
		'Pay with PayPal',
		'Pay with your website balance',
		'Please remember',
		'Redeem',
		'Redeem a voucher',
		'Redeemed a voucher',
		'Something went wrong, please try again later',
		'The :hotel team',
		'There are no packages for sale right now.',
		'Too many attempts. Please wait a minute and try again.',
		'Top up',
		'Topping up online is not available right now. Vouchers still work.',
		'Transaction successful',
		'Username of the receiver',
		'Voucher code',
		'What you buy is delivered straight away, so it cannot be returned once the purchase is done.',
		'Wondering what everything for sale is? Open a package to see what is inside.',
		'You have canceled the transaction',
		'You have not bought anything yet.',
		'Your payment is still being verified. Your balance will update automatically.'
	];

	it('has every text in every lang file', async () => {
		const { readdirSync, readFileSync } = await import('node:fs');
		const dir = new URL('./server/i18n/lang/', import.meta.url);
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(TEXTS.filter((text) => !(text in messages)), file).toEqual([]);
		}
	});
});
