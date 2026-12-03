import { describe, expect, it } from 'vitest';
import { discordMessage, isDiscordWebhook } from './discordEvents';

const event = {
	id: 7,
	title: 'Snowball fight',
	description: 'Bring your gloves! @everyone',
	category: 'games',
	image: '/storage/events/snow.png',
	room_id: 12,
	host: 'DuckieTM',
	starts_at: new Date('2026-12-05T20:00:00Z'),
	ends_at: new Date('2026-12-05T22:00:00Z')
};

describe('Discord event announcements', () => {
	it('only takes a Discord webhook', () => {
		expect(isDiscordWebhook('https://discord.com/api/webhooks/123456789012345678/abcdefghijklmnopqrstuvwxyz_-0123')).toBe(true);
		expect(isDiscordWebhook('https://canary.discord.com/api/webhooks/123456789012345678/abcdefghijklmnopqrstuvwxyz')).toBe(true);
		for (const bad of ['', 'http://discord.com/api/webhooks/123456789012345678/abcdefghijklmnopqrstuvwxyz', 'https://evil.example/api/webhooks/123456789012345678/abcdefghijklmnopqrstuvwxyz', 'https://discord.com.evil.example/api/webhooks/1/abc']) {
			expect(isDiscordWebhook(bad), bad).toBe(false);
		}
	});

	it('writes the event as an embed with Discord time stamps', () => {
		const message = discordMessage(event, 'new', { hotel: 'Hotel', locale: 'en', mention: '' });
		const embed = message.embeds[0];
		expect(embed.author.name).toBe('New event');
		expect(embed.title).toBe('Snowball fight');
		expect(embed.url).toMatch(/\/community\/events\?month=2026-12#event-7$/);
		expect(embed.color).toBe(0xb07cff);
		expect(embed.fields[0].value).toContain(`<t:${Date.UTC(2026, 11, 5, 20) / 1000}:F>`);
		expect(embed.image?.url).toMatch(/^https?:\/\/.+\/storage\/events\/snow\.png$/);
		expect(message.content).toBeUndefined();
	});

	it('only pings the chosen mention, never one in the text', () => {
		expect(discordMessage(event, 'start', { hotel: 'Hotel', locale: 'en', mention: '' }).allowed_mentions).toEqual({ parse: [], roles: [] });
		expect(discordMessage(event, 'start', { hotel: 'Hotel', locale: 'en', mention: '@here' }).allowed_mentions).toEqual({ parse: ['everyone'], roles: [] });
		const role = discordMessage(event, 'start', { hotel: 'Hotel', locale: 'en', mention: '<@&998877>' });
		expect(role.content).toBe('<@&998877>');
		expect(role.allowed_mentions).toEqual({ parse: [], roles: ['998877'] });
		expect(role.embeds[0].author.name).toBe('Starting now');
	});
});
