import { describe, expect, it } from 'vitest';
import { inline, PLAYING_PAGES, PLAYING_TABS, playingTexts } from './playing';

describe('playing pages', () => {
	it('splits bold and links, and makes only links inside the site', () => {
		expect(inline('Read **the rules** in our [help center](/help-center)!')).toEqual([
			{ kind: 'text', value: 'Read ' },
			{ kind: 'bold', value: 'the rules' },
			{ kind: 'text', value: ' in our ' },
			{ kind: 'link', value: 'help center', href: '/help-center' },
			{ kind: 'text', value: '!' }
		]);
		expect(inline('[evil](https://evil.test) [x](//evil.test) [y](javascript:alert(1))').filter((part) => part.kind === 'link')).toEqual([]);
		expect(inline('plain')).toEqual([{ kind: 'text', value: 'plain' }]);
	});

	it('has a page for every tab except safety, and texts for all of them', () => {
		for (const tab of PLAYING_TABS) if (tab.href.startsWith('/playing/')) expect(PLAYING_PAGES[tab.href.slice(9)]).toBeDefined();
		expect(playingTexts().length).toBeGreaterThan(100);
	});
});

describe('playing pages in every language', () => {
	it('has every text in every lang file', async () => {
		const { readdirSync, readFileSync } = await import('node:fs');
		const dir = new URL('./server/i18n/lang/', import.meta.url);
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(playingTexts().filter((text) => !(text in messages)), file).toEqual([]);
		}
	});
});
