import { describe, expect, it } from 'vitest';
import { assetPath } from './assets';

describe('assetPath', () => {
	it('maps /assets and /storage paths into their folder', () => {
		expect(assetPath('/srv/a', '/assets/images/x.png')).toBe('/srv/a/images/x.png');
		expect(assetPath('/srv/s', '/storage/articles/y.jpg', '/storage/')).toBe('/srv/s/articles/y.jpg');
	});

	it('refuses paths that leave the folder, hidden files and unknown types', () => {
		expect(assetPath('/srv/a', '/assets/..%2f..%2fetc%2fpasswd.png')).toBeNull();
		expect(assetPath('/srv/a', '/assets/../secret.png')).toBeNull();
		expect(assetPath('/srv/a', '/assets/.env')).toBeNull();
		expect(assetPath('/srv/a', '/assets/x.php')).toBeNull();
		expect(assetPath('/srv/a', '/assets/%00.png')).toBeNull();
		expect(assetPath('/srv/s', '/assets/x.png', '/storage/')).toBeNull();
		expect(assetPath('/srv/p', '/assets/index.php')).toBeNull();
		expect(assetPath('/srv/p', '/assets/client/nitro/index.html')).toBe('/srv/p/client/nitro/index.html');
	});
});
