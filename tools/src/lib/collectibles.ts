import type { BoxKey, PlayingPage } from './playing';

/**
 * The Collectibles pages (the Collectors Guild and the collectible items) as data, like the Playing pages: English
 * text translated through the lang files, with **bold** and [links](/path). They describe the hotel's own
 * collectibles in the Collectors Guild, which need no wallet or outside site.
 */
export const COLLECTIBLES_TABS: { href: string; label: string }[] = [
	{ href: '/collectibles', label: 'Collectors Guild' },
	{ href: '/collectibles/items', label: 'Collectible items' }
];

const boxes: BoxKey[] = ['safety', 'hotelWay'];

export const COLLECTIBLES_PAGES: Record<string, PlayingPage> = {
	guild: {
		slug: 'guild',
		tab: 'Collectors Guild',
		title: 'Collectibles',
		blocks: [
			{ img: '/images/collectibles/collectibles.png', side: 'right' },
			{ p: 'Collectibles are special furni and clothing that you collect, trade and show off in :hotel. Each one has its own rarity and counts towards your collection.' },
			{ h: 2, text: 'The Collectors Guild' },
			{ p: 'Open the Collectors Guild in the hotel to see your Collector level, your collections and the rewards waiting for you. Every collectible you own gives you Collector XP: earn enough and you go up a level.' },
			{
				ul: [
					'**Collections**: complete a collection to claim its completion bonus before the time runs out.',
					'**Rewards**: claim your reward boxes and see what is inside.',
					'**Shop**: buy collectibles with your hotel currencies.',
					'**Mint**: use mint tokens to get new collectibles.',
					'**Transfer**: give a collectible to another player, straight from the Guild.'
				]
			},
			{ p: 'Collectibles live in :hotel itself: you do not need a wallet, an outside website or real money to collect them.' }
		],
		boxes
	},
	items: {
		slug: 'items',
		tab: 'Collectible items',
		title: 'Collectible items',
		blocks: [
			{ img: '/images/collectibles/collectibles.png', side: 'right' },
			{ p: 'Collectible furni and clothing look like normal items, but each one has a rarity and a score. Place them in your room, wear them, or keep them in your collection.' },
			{ h: 2, text: 'Rarity and score' },
			{ p: 'The rarer an item, the more score and Collector XP it gives. Check the rarity and type of an item in the Guild before you trade it.' },
			{ h: 2, text: 'Trade safely' },
			{ p: 'Only trade inside the hotel. Never give your password to anyone for a collectible, and report players who try to scam you. Read our [safety tips](/safety) to stay safe.' }
		],
		boxes
	}
};

/** Every text of the Collectibles pages (to check that the lang files have them). */
export const collectiblesTexts = (): string[] => {
	const texts = new Set<string>(['Collectibles']);
	for (const tab of COLLECTIBLES_TABS) texts.add(tab.label);
	for (const page of Object.values(COLLECTIBLES_PAGES)) {
		texts.add(page.title);
		for (const block of page.blocks) {
			if ('h' in block) texts.add(block.text);
			else if ('p' in block) texts.add(block.p);
			else if ('ul' in block) block.ul.forEach((line) => texts.add(line));
		}
	}
	return [...texts];
};
