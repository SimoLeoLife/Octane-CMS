import { describe, expect, it } from 'vitest';
import { approvalUrl, minorDigits, toCents } from './paypal';

describe('toCents', () => {
	it('reads PayPal amounts exactly', () => {
		expect(toCents('12.50')).toBe(1250);
		expect(toCents('5')).toBe(500);
		expect(toCents('0.07')).toBe(7);
		expect(toCents('250.00')).toBe(25000);
	});

	it('refuses anything else', () => {
		for (const value of ['1.234', '-5.00', '1e3', ' 5', '', '5.', 5, null]) expect(toCents(value)).toBeNull();
	});
});

describe('approvalUrl', () => {
	it('takes the approve link on paypal.com over https only', () => {
		expect(approvalUrl([{ rel: 'self', href: 'https://api.paypal.com/x' }, { rel: 'approve', href: 'https://www.sandbox.paypal.com/checkoutnow?token=1' }])).toBe('https://www.sandbox.paypal.com/checkoutnow?token=1');
		expect(approvalUrl([{ rel: 'approve', href: 'https://paypal.com.evil.example/x' }])).toBeNull();
		expect(approvalUrl([{ rel: 'approve', href: 'http://www.paypal.com/x' }])).toBeNull();
		expect(approvalUrl([{ rel: 'approve', href: 'javascript:alert(1)' }])).toBeNull();
		expect(approvalUrl('nope')).toBeNull();
	});
});

describe('minorDigits', () => {
	it('knows which currencies have cents', () => {
		expect(minorDigits('EUR')).toBe(2);
		expect(minorDigits('JPY')).toBe(0);
	});
});
