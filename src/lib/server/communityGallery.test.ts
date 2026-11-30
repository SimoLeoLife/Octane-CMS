import { describe, expect, it } from 'vitest';
import { parseFansites, thumbnailUrl } from './communityGallery';

describe('community gallery', () => {
	it('fills in the room id like the client does', () => {
		expect(thumbnailUrl('https://cdn.test/thumbnails/%thumbnail%.png', 12)).toBe('https://cdn.test/thumbnails/12.png');
		expect(thumbnailUrl('/c_images/thumbnails/%thumbnail%.png', 3)).toBe('/c_images/thumbnails/3.png');
		expect(thumbnailUrl('', 3)).toBeNull();
		expect(thumbnailUrl('https://cdn.test/no-id.png', 3)).toBeNull();
		expect(thumbnailUrl('javascript:alert(1)//%thumbnail%', 3)).toBeNull();
	});

	it('reads the fansites list and leaves out lines without a web link', () => {
		expect(parseFansites('Hotel News | https://news.test | All the news\n\nbad line\nEvil | javascript:alert(1)\nShort|http://short.test')).toEqual([
			{ name: 'Hotel News', url: 'https://news.test', description: 'All the news' },
			{ name: 'Short', url: 'http://short.test', description: '' }
		]);
	});
});

describe('community pages in every language', () => {
	/** The texts of the Photos, Room Gallery, Fansites and News pages. */
	const TEXTS = [
		':count in the room',
		'All news',
		'By :name',
		'Community',
		'Everything',
		'Fansites',
		'Fansites are run by players, not by :hotel staff. Never give your password to anyone, and read the [safety tips](/safety) before you share anything about yourself.',
		'Go to :room',
		'Have a look at some of the great moments captured by players around the hotel.',
		'Like',
		'Photo not found',
		'Newer',
		'Official fansites',
		'Older',
		'Open photo',
		'Pages',
		'Photos from :hotel',
		'Photos taken by players with the in-game camera. Take a picture in a room and publish it to see it here!',
		'Room Gallery',
		'Rooms built by players, busiest first. Pick one and pay it a visit!',
		'Search articles',
		'Search results',
		'Show me news about:',
		'Sites made by players, for players. Find news, guides, events and more about :hotel.',
		'There are no official fansites yet.',
		'There are no rooms yet.',
		'There is currently no photos'
	];

	it('has every text in every lang file, translated outside English', async () => {
		const { readdirSync, readFileSync } = await import('node:fs');
		const dir = new URL('./i18n/lang/', import.meta.url);
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(TEXTS.filter((text) => !(text in messages)), file).toEqual([]);
			if (file !== 'en.json') expect(TEXTS.filter((text) => messages[text] === text && !/^(Fansites|Community|Pages)$/.test(text)), file).toEqual([]);
		}
	});
});

describe('leaderboard texts in every language', () => {
	const TEXTS = [
		'Highest achievement score',
		'Most credits',
		'Most diamonds',
		'Most duckets',
		'Most online time',
		'Most respects',
		'The best players of :hotel. Staff are not counted. Updated every minute.',
		'There is currently nothing to show here',
		'Top three',
		'hours'
	];

	it('has every text in every lang file, translated outside English', async () => {
		const { readdirSync, readFileSync } = await import('node:fs');
		const dir = new URL('./i18n/lang/', import.meta.url);
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(TEXTS.filter((text) => !(text in messages)), file).toEqual([]);
			if (file !== 'en.json') expect(TEXTS.filter((text) => messages[text] === text), file).toEqual([]);
		}
	});
});
