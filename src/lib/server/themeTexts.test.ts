import { readdirSync, readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

/** Every text the habbo-template theme hands to the translator, read from its source files. */
const themeTexts = () => {
	const root = new URL('../../../themes/habbo-template/', import.meta.url);
	const files = readdirSync(root, { recursive: true, encoding: 'utf8' }).filter((name) => name.endsWith('.svelte'));
	const texts = new Set<string>();
	for (const file of files) {
		const source = readFileSync(new URL(file, root), 'utf8');
		for (const match of source.matchAll(/\bt\(\)\(\s*(['"])((?:\\.|(?!\1).)*)\1/g)) texts.add(match[2].replace(/\\(['"])/g, '$1'));
	}
	return [...texts];
};

describe('habbo-template texts', () => {
	it('finds the texts of the theme', () => {
		expect(themeTexts().length).toBeGreaterThan(300);
	});

	it('has every text of the theme in every lang file', () => {
		const texts = themeTexts();
		const dir = new URL('./i18n/lang/', import.meta.url);
		for (const file of readdirSync(dir).filter((name) => name.endsWith('.json'))) {
			const messages = JSON.parse(readFileSync(new URL(file, dir), 'utf8')) as Record<string, string>;
			expect(texts.filter((text) => !(text in messages)), file).toEqual([]);
		}
	});
});
