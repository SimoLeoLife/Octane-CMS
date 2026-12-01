import { describe, expect, it } from 'vitest';
import { checkTypeValue } from './shop';

describe('shop item values', () => {
	it('accepts what fulfilment understands', () => {
		expect(checkTypeValue('currency', 'credits:100')).toBeNull();
		expect(checkTypeValue('currency', 'diamonds:25')).toBeNull();
		expect(checkTypeValue('furniture', '202')).toBeNull();
		expect(checkTypeValue('badge', 'ADM; VIP1')).toBeNull();
		expect(checkTypeValue('rank', '2')).toBeNull();
	});

	it('refuses anything else', () => {
		expect(checkTypeValue('currency', 'gold:5')).not.toBeNull();
		expect(checkTypeValue('currency', 'credits:-5')).not.toBeNull();
		expect(checkTypeValue('furniture', '1;DROP')).not.toBeNull();
		expect(checkTypeValue('badge', '')).not.toBeNull();
		expect(checkTypeValue('badge', '<b>')).not.toBeNull();
		expect(checkTypeValue('rank', '0')).not.toBeNull();
		expect(checkTypeValue('wish', '1')).not.toBeNull();
	});
});
