import { describe, expect, it } from 'vitest';
import { themeManifests, validThemeValue } from './themeSettings';

describe('theme settings', () => {
	it('reads every theme and its settings from theme.json', () => {
		const themes = Object.fromEntries(themeManifests().map((theme) => [theme.name, theme.settings.map((setting) => setting.key)]));
		expect(themes['simple-theme']).toEqual(['background', 'drape', 'left', 'right', 'background_colour']);
		expect(themes['habbo-template']).toContain('hero_image');
		expect(themes['Atom-Theme']).toContain('background_light');
	});

	it('takes only values that cannot break out of a CSS url() or an attribute', () => {
		for (const good of ['', '/storage/themes/a.png', 'https://example.com/b.png']) expect(validThemeValue('image', good), good).toBe(true);
		for (const bad of ['javascript:alert(1)', '//evil.example/x.png', '/x.png") ; background:red', "/a'b.png", 'data:image/png;base64,xx', '/a b.png']) {
			expect(validThemeValue('image', bad), bad).toBe(false);
		}
		expect(validThemeValue('color', '#6eadc8')).toBe(true);
		for (const bad of ['red', '#fff', '#6eadc8; x', 'url(x)']) expect(validThemeValue('color', bad), bad).toBe(false);
		expect(validThemeValue('text', 'Hello')).toBe(true);
		expect(validThemeValue('text', '<script>')).toBe(false);
	});
});
