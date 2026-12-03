import { Readable } from 'node:stream';
import { constants as zlib, createBrotliCompress, createGzip } from 'node:zlib';
import { encodingFor } from './assets';

/** Pages and data shrink to a fifth or less; anything else (pictures, already compressed files) is left alone. */
const TEXT = /^(text\/(html|plain|css|javascript|xml)|application\/(json|javascript|xml|manifest\+json)|image\/svg\+xml)/;
const MIN_BYTES = 1024;

/**
 * Pages whose text holds a secret next to text a visitor can choose (the game page's login ticket, the two-factor
 * secret): they are sent uncompressed, because the size of a compressed page can leak such a secret (BREACH).
 */
const SECRET_PAGES = /^\/(game\/|user\/settings\/two-factor|two-factor-challenge)/;

/**
 * The response compressed (brotli, else gzip) for a browser that takes it; the response itself when it is not text,
 * is small, is already encoded, or must stay as it is. Every piece is flushed as it comes, so streamed pages keep
 * streaming.
 */
export const compressed = (request: Request, pathname: string, response: Response): Response => {
	if (!response.body || request.method === 'HEAD' || response.status === 204 || response.status === 304 || response.status === 206) return response;
	if (response.headers.has('content-encoding') || !TEXT.test(response.headers.get('content-type') ?? '')) return response;
	if (/\bno-transform\b/.test(response.headers.get('cache-control') ?? '') || SECRET_PAGES.test(pathname)) return response;
	const length = Number(response.headers.get('content-length') ?? NaN);
	if (Number.isFinite(length) && length < MIN_BYTES) return response;
	const encoding = encodingFor(request.headers.get('accept-encoding'));
	if (!encoding) return response;

	const compress =
		encoding === 'br'
			? createBrotliCompress({ flush: zlib.BROTLI_OPERATION_FLUSH, params: { [zlib.BROTLI_PARAM_QUALITY]: 4 } })
			: createGzip({ flush: zlib.Z_SYNC_FLUSH, level: 6 });
	const source = Readable.fromWeb(response.body as Parameters<typeof Readable.fromWeb>[0]);
	// A visitor who leaves mid-page ends both streams instead of leaving them open.
	source.on('error', (error) => compress.destroy(error));
	compress.on('close', () => source.destroy());

	const headers = new Headers(response.headers);
	headers.set('content-encoding', encoding);
	headers.delete('content-length');
	const vary = headers.get('vary');
	if (!/\baccept-encoding\b/i.test(vary ?? '')) headers.set('vary', vary ? `${vary}, Accept-Encoding` : 'Accept-Encoding');

	return new Response(Readable.toWeb(source.pipe(compress)) as ReadableStream, { status: response.status, statusText: response.statusText, headers });
};
