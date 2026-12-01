import { createCipheriv, createHmac, randomBytes } from 'node:crypto';
import { describe, expect, it } from 'vitest';
import { laravelDecrypt, laravelEncrypt, phpUnserializeString } from './laravelCrypt';

const key = randomBytes(32);
const appKey = `base64:${key.toString('base64')}`;

/** What PHP's encrypt('JBSWY3DPEHPK3PXP') produces, built by hand. */
const phpEncrypt = (plain: string) => {
	const iv = randomBytes(16);
	const cipher = createCipheriv('aes-256-cbc', key, iv);
	const value = Buffer.concat([cipher.update(plain, 'utf8'), cipher.final()]).toString('base64');
	const ivText = iv.toString('base64');
	const mac = createHmac('sha256', key).update(ivText + value).digest('hex');
	return Buffer.from(JSON.stringify({ iv: ivText, value, mac, tag: '' })).toString('base64');
};

describe('Laravel Crypt', () => {
	it('takes the key with or without the base64: prefix', () => {
		const bare = key.toString('base64');
		expect(laravelDecrypt(laravelEncrypt('x', bare), appKey)).toBe('x');
		expect(() => laravelEncrypt('x', 'too-short')).toThrow('APP_KEY');
	});

	it('reads a value Laravel encrypted (serialized string)', () => {
		expect(laravelDecrypt(phpEncrypt('s:16:"JBSWY3DPEHPK3PXP";'), appKey)).toBe('JBSWY3DPEHPK3PXP');
	});

	it('round-trips its own values', () => {
		const text = JSON.stringify(['ab12-cd34', 'éé']);
		expect(laravelDecrypt(laravelEncrypt(text, appKey), appKey)).toBe(text);
	});

	it('refuses a tampered payload or another key', () => {
		const payload = JSON.parse(Buffer.from(laravelEncrypt('x', appKey), 'base64').toString());
		payload.value = Buffer.from('tampered').toString('base64');
		const tampered = Buffer.from(JSON.stringify(payload)).toString('base64');

		expect(() => laravelDecrypt(tampered, appKey)).toThrow('MAC');
		expect(() => laravelDecrypt(laravelEncrypt('x', appKey), `base64:${randomBytes(32).toString('base64')}`)).toThrow();
	});

	it('only unserializes strings with the right length', () => {
		expect(phpUnserializeString('s:2:"éa";'.replace('2', '3'))).toBe('éa');
		expect(() => phpUnserializeString('s:5:"abc";')).toThrow();
		expect(() => phpUnserializeString('i:5;')).toThrow();
	});
});
