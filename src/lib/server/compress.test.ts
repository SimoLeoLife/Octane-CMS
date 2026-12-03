import { brotliDecompressSync, gunzipSync } from 'node:zlib';
import { describe, expect, it } from 'vitest';
import { encodingFor } from './assets';
import { compressed } from './compress';

const page = (text: string, headers: Record<string, string> = {}) => new Response(text, { headers: { 'content-type': 'text/html', ...headers } });
const ask = (accept: string | null, method = 'GET') => new Request('http://site.test/', { method, headers: accept ? { 'accept-encoding': accept } : {} });
const long = '<p>hello hotel</p>'.repeat(500);

describe('encodingFor', () => {
	it('prefers brotli, then gzip, and respects q=0', () => {
		expect(encodingFor('gzip, deflate, br')).toBe('br');
		expect(encodingFor('gzip, deflate')).toBe('gzip');
		expect(encodingFor('br;q=0, gzip')).toBe('gzip');
		expect(encodingFor('identity')).toBe(null);
		expect(encodingFor(null)).toBe(null);
	});
});

describe('compressed', () => {
	it('compresses a page for a browser that takes it', async () => {
		const br = compressed(ask('gzip, br'), '/community', page(long));
		expect(br.headers.get('content-encoding')).toBe('br');
		expect(br.headers.get('vary')).toMatch(/accept-encoding/i);
		expect(br.headers.has('content-length')).toBe(false);
		const bytes = Buffer.from(await br.arrayBuffer());
		expect(bytes.length).toBeLessThan(long.length / 5);
		expect(brotliDecompressSync(bytes).toString()).toBe(long);

		const gz = compressed(ask('gzip'), '/community', page(long));
		expect(gunzipSync(Buffer.from(await gz.arrayBuffer())).toString()).toBe(long);
	});

	it('leaves alone what must stay as it is', async () => {
		expect(compressed(ask(null), '/', page(long)).headers.has('content-encoding')).toBe(false);
		expect(compressed(ask('br'), '/', new Response(long, { headers: { 'content-type': 'image/png' } })).headers.has('content-encoding')).toBe(false);
		expect(compressed(ask('br'), '/', page('small', { 'content-length': '5' })).headers.has('content-encoding')).toBe(false);
		expect(compressed(ask('br'), '/', page(long, { 'content-encoding': 'gzip' })).headers.get('content-encoding')).toBe('gzip');
		expect(compressed(ask('br', 'HEAD'), '/', page(long)).headers.has('content-encoding')).toBe(false);
	});

	it('never compresses the pages that hold a secret', () => {
		for (const path of ['/game/nitro', '/user/settings/two-factor', '/two-factor-challenge']) expect(compressed(ask('br'), path, page(long)).headers.has('content-encoding')).toBe(false);
	});
});
