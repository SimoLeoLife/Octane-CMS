import { describe, expect, it } from 'vitest';
import { areaSlug } from './changelog';

describe('changelog areas', () => {
	it('turns an area name into its filter value', () => {
		expect(areaSlug('Help center')).toBe('help-center');
		expect(areaSlug('Qualität')).toBe('qualitat');
		expect(areaSlug('Housekeeping-hotfix')).toBe('housekeeping-hotfix');
		expect(areaSlug('  ')).toBe('general');
	});
});
