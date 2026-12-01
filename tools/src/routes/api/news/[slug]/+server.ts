import { error, json } from '@sveltejs/kit';
import { articleBySlug } from '#lib/server/community.ts';
import type { RequestHandler } from './$types';

/** One news article for a login screen window (simple-theme's "Read more"): its text is the cleaned article HTML. */
export const GET: RequestHandler = async ({ params }) => {
	const article = await articleBySlug(params.slug);
	if (!article) error(404, 'Article not found');

	const image = article.image ? (/^(https?:)?\/\//.test(article.image) || article.image.startsWith('/') ? article.image : `/storage/${article.image}`) : null;

	return json(
		{ slug: article.slug, title: article.title, body: article.body, image, date: article.createdAt, author: article.author ? { username: article.author.username, look: article.author.look } : null },
		{ headers: { 'cache-control': 'public, max-age=60' } }
	);
};
