import { describe, expect, it } from 'vitest';
import { currencyList } from './wallet';

describe('hotel currencies', () => {
	it('lists credits and the emulator\'s types, named from its settings', () => {
		const list = currencyList([
			{ key: 'seasonal.types', value: '0;1;2;3;4;5;101;102' },
			{ key: 'seasonal.currency.names', value: 'ducket;pixel;shell;diamond' },
			{ key: 'seasonal.currency.ducket', value: '0' },
			{ key: 'seasonal.currency.pixel', value: '0' },
			{ key: 'seasonal.currency.shell', value: '4' },
			{ key: 'seasonal.currency.diamond', value: '5' },
			{ key: 'seasonal.currency.event_coins', value: '102' }
		]);
		expect(list).toEqual([
			{ type: -1, name: 'Credits' },
			{ type: 0, name: 'Duckets' },
			{ type: 1, name: 'Currency 1' },
			{ type: 2, name: 'Currency 2' },
			{ type: 3, name: 'Currency 3' },
			{ type: 4, name: 'Shell' },
			{ type: 5, name: 'Diamonds' },
			{ type: 101, name: 'Points' },
			{ type: 102, name: 'Event coins' }
		]);
	});

	it('falls back to duckets, diamonds and points, and skips nonsense', () => {
		expect(currencyList([]).map((currency) => currency.type)).toEqual([-1, 0, 5, 101]);
		expect(currencyList([{ key: 'seasonal.types', value: '5;x;-3;5;99999;0' }]).map((currency) => currency.type)).toEqual([-1, 5, 0]);
	});
});
