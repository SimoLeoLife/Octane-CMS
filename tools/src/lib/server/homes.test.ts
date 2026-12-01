import { describe, expect, it } from 'vitest';
import { CANVAS, plainText, readLayout, widgetKind } from './homes';

describe('readLayout', () => {
	it('keeps known fields, clamps positions and cuts texts', () => {
		const layout = readLayout(
			JSON.stringify({
				background: 7,
				items: [
					{ id: 1, placed: true, x: -50, y: 99999, z: 3.6, reversed: true, theme: 'blue', text: '<b>hi</b> there', extra: 'dropped' },
					{ id: 2, placed: false }
				]
			})
		);

		expect(layout).toEqual({
			background: 7,
			items: [
				{ id: 1, placed: true, x: 0, y: CANVAS.height - 10, z: 4, reversed: true, theme: 'blue', text: 'hi there' },
				{ id: 2, placed: false, x: 0, y: 0, z: 0, reversed: false, theme: null, text: '' }
			]
		});
	});

	it('refuses broken or hostile input', () => {
		expect(readLayout('not json')).toBeNull();
		expect(readLayout('{"items":"x"}')).toBeNull();
		expect(readLayout('{"items":[{"id":"abc"}]}')).toBeNull();
		expect(readLayout('{"items":[{"id":1},{"id":1}]}')).toBeNull();
		expect(readLayout(JSON.stringify({ items: Array.from({ length: 501 }, (_, i) => ({ id: i + 1 })) }))).toBeNull();
	});

	it('drops a background that is not an id', () => {
		expect(readLayout('{"background":"1 OR 1=1","items":[]}')?.background).toBeNull();
		expect(readLayout('{"background":-3,"items":[]}')?.background).toBeNull();
	});
});

describe('plainText', () => {
	it('strips markup and control characters and cuts', () => {
		expect(plainText('<script>alert(1)</script>ok\u0007', 100)).toBe('alert(1)ok');
		expect(plainText('a\nb', 100)).toBe('a\nb');
		expect(plainText('x'.repeat(600), 500)).toHaveLength(500);
	});
});

describe('widgetKind', () => {
	it('picks the widget by item name', () => {
		expect(widgetKind('My Guestbook')).toBe('guestbook');
		expect(widgetKind('Something else')).toBeNull();
	});
});
