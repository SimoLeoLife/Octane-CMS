import { describe, expect, it } from 'vitest';
import { assetPath, notModified } from './assets';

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

describe('notModified', () => {
	const etag = 'W/"1a-abc"';
	const request = (headers: Record<string, string>, method = 'GET') => new Request('http://hotel.test/client/x.js', { method, headers });

	it('answers 304 for the same ETag, or a date no older than the file', () => {
		expect(notModified(request({ 'if-none-match': etag }), etag, 1_000_000)).toBe(true);
		expect(notModified(request({ 'if-none-match': '"1a-abc"' }), etag, 1_000_000)).toBe(true);
		expect(notModified(request({ 'if-modified-since': new Date(1_000_000).toUTCString() }), etag, 1_000_400)).toBe(true);
	});

	it('sends the file when it changed, when nothing is asked, or for other methods', () => {
		expect(notModified(request({ 'if-none-match': 'W/"1b-abd"' }), etag, 1_000_000)).toBe(false);
		// An ETag that does not match decides, whatever the date says.
		expect(notModified(request({ 'if-none-match': 'W/"1b-abd"', 'if-modified-since': new Date(9_000_000).toUTCString() }), etag, 1_000_000)).toBe(false);
		expect(notModified(request({ 'if-modified-since': new Date(1_000_000).toUTCString() }), etag, 5_000_000)).toBe(false);
		expect(notModified(request({}), etag, 1_000_000)).toBe(false);
		expect(notModified(request({ 'if-none-match': etag }, 'POST'), etag, 1_000_000)).toBe(false);
	});
});
