import { describe, expect, it } from 'vitest';
import { seasonMessage, tierUpText, type Season } from './battlePass';

const season: Season = {
	id: 3,
	name: 'Winter Wonderland',
	description: 'Snow, sleds and @everyone gifts.',
	startsAt: new Date('2026-12-01T12:00:00Z'),
	endsAt: new Date('2027-01-01T12:00:00Z'),
	curve: { tierXp: 100, tierGrowth: 10, maxTier: 30 },
	goldPrice: 250,
	goldCurrency: 'diamonds',
	banner: '/storage/battlepass/winter.png',
	accent: '#4fb3ff'
};

describe('battle pass alerts', () => {
	it('posts a new season as an embed in its accent colour, with its end as a Discord time stamp', () => {
		const message = seasonMessage(season, { hotel: 'Hotel', locale: 'en', mention: '' });
		const embed = message.embeds[0];
		expect(embed.author.name).toBe('New battle pass season');
		expect(embed.title).toBe('Winter Wonderland');
		expect(embed.url).toMatch(/\/battle-pass$/);
		expect(embed.color).toBe(0x4fb3ff);
		expect(embed.fields[0].value).toContain(`<t:${Date.UTC(2027, 0, 1, 12) / 1000}:F>`);
		expect(embed.fields[1].value).toBe('30');
		expect(embed.fields[2].value).toBe('250 Diamonds');
		expect(embed.image?.url).toMatch(/^https?:\/\/.+\/storage\/battlepass\/winter\.png$/);
		expect(message.allowed_mentions).toEqual({ parse: [], roles: [] });
		expect(seasonMessage(season, { hotel: 'Hotel', locale: 'en', mention: '<@&42>' }).allowed_mentions).toEqual({ parse: [], roles: ['42'] });
	});

	it('words the tier alert for a tier and for the last tier', () => {
		expect(tierUpText('en', 'Winter Wonderland', 4, false)).toBe('Battle pass: you reached tier 4 in Winter Wonderland! Claim your rewards on the website.');
		expect(tierUpText('en', 'Winter Wonderland', 30, true)).toBe('Battle pass: you reached the last tier (30) of Winter Wonderland! Claim your rewards on the website.');
	});
});
