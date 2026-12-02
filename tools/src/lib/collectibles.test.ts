import { describe, expect, it } from 'vitest';
import { COLLECTIBLES_PAGES, COLLECTIBLES_TABS, collectiblesTexts } from './collectibles';

describe('collectibles pages', () => {
	it('has a page behind every tab', () => {
		expect(COLLECTIBLES_TABS.map((tab) => tab.href)).toEqual(['/collectibles', '/collectibles/items']);
		expect(Object.keys(COLLECTIBLES_PAGES)).toEqual(['guild', 'items']);
	});

	it('has every text in every lang file', async () => {
		const { readdirSync, readFileSync } = await import('node:fs');
		const dir = new URL('./server/i18n/lang/', import.meta.url);
		const texts = [...collectiblesTexts(), 'Start collecting', 'Open the Collectors Guild from the menu in the hotel.'];
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(texts.filter((text) => !(text in messages)), file).toEqual([]);
		}
	});
});

describe('register page in every language', () => {
	it('has every text in every lang file', async () => {
		const { readdirSync, readFileSync } = await import('node:fs');
		const dir = new URL('./server/i18n/lang/', import.meta.url);
		const texts = [
			'Or use one-click signup:',
			'You need this email address if you ever forget your password. Please use a real address.',
			'Choose your look',
			"Done! Let's go!",
			'Already have an account?',
			'I accept the [:hotel terms & rules](/help-center/rules).',
			'Welcome to :hotel! Have fun and [stay safe](/safety)!',
			'Password strength:',
			'Weak',
			'OK',
			'Strong',
			'Show password',
			'Hide password',
			'The passwords match.',
			'The passwords are not the same.'
		];
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(texts.filter((text) => !(text in messages)), file).toEqual([]);
		}
	});
});
