import { error, json } from '@sveltejs/kit';
import { cleanHtml } from '#lib/server/html.ts';
import type { RequestHandler } from './$types';

/**
 * The article editor's preview: the body cleaned exactly as the published article will be, so the preview shows
 * what players see and never runs anything typed into it. (The hook already checked the articles permission.)
 */
export const POST: RequestHandler = async ({ request }) => {
	if (!request.headers.get('content-type')?.startsWith('application/json')) error(415);
	const body = (await request.json().catch(() => null)) as { html?: unknown } | null;
	if (typeof body?.html !== 'string' || body.html.length > 200_000) error(400);
	return json({ html: cleanHtml(body.html) }, { headers: { 'cache-control': 'no-store' } });
};
