import { sql } from 'kysely';
import { db } from '../database';
import { cleanHtml } from '../html';

export interface ArticleInput {
	title: string;
	slug: string;
	shortStory: string;
	body: string;
	canComment: boolean;
	image: string | null;
	/** An existing category, or null for none. */
	categoryId: number | null;
}

export const slugify = (title: string): string =>
	title
		.normalize('NFKD')
		.replace(/[̀-ͯ]/g, '')
		.toLowerCase()
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '')
		.slice(0, 100) || 'article';

export const validateArticle = (input: ArticleInput): Record<string, string> => {
	const errors: Record<string, string> = {};

	if (input.title.length < 2 || input.title.length > 255) errors.title = 'The title must be between 2 and 255 characters.';
	if (!/^[a-z0-9-]{1,100}$/.test(input.slug)) errors.slug = 'Lower-case letters, digits and dashes only.';
	if (input.shortStory.length < 2 || input.shortStory.length > 255) errors.short_story = 'The short story must be between 2 and 255 characters.';
	if (input.body.trim().length < 2) errors.full_story = 'The article needs some text.';

	return errors;
};

export const articleList = async () =>
	(
		await db()
			.selectFrom('website_articles as a')
			.leftJoin('users as u', (join) => join.on(sql`u.id`, '=', sql`CAST(a.user_id AS UNSIGNED)`))
			.select(['a.id', 'a.slug', 'a.title', 'a.created_at', 'a.deleted_at', 'u.username'])
			.orderBy('a.id', 'desc')
			.limit(200)
			.execute()
	).map((row) => ({ id: row.id, slug: row.slug, title: row.title, author: row.username, createdAt: row.created_at?.toISOString() ?? null, deleted: row.deleted_at !== null }));

export const articleForEdit = (id: number) =>
	db().selectFrom('website_articles').select(['id', 'slug', 'title', 'short_story', 'full_story', 'image', 'can_comment', 'category_id', 'deleted_at']).where('id', '=', id).executeTakeFirst();

const slugTaken = async (slug: string, exceptId?: number) => {
	let query = db().selectFrom('website_articles').select('id').where('slug', '=', slug);
	if (exceptId !== undefined) query = query.where('id', '!=', exceptId);
	return (await query.executeTakeFirst()) !== undefined;
};

/** Saves an article (the body cleaned before it is stored, as AtomCMS does); returns its id or the field errors. */
export const saveArticle = async (authorId: number, input: ArticleInput, id?: number): Promise<{ id: number } | { errors: Record<string, string> }> => {
	const errors = validateArticle(input);

	if (!errors.slug && (await slugTaken(input.slug, id))) errors.slug = 'Another article already has this address.';
	if (Object.keys(errors).length > 0) return { errors };

	const stamp = new Date();
	const values = { title: input.title, slug: input.slug, short_story: input.shortStory, full_story: cleanHtml(input.body), can_comment: input.canComment ? 1 : 0, category_id: input.categoryId, updated_at: stamp };

	if (id === undefined) {
		const result = await db()
			.insertInto('website_articles')
			.values({ ...values, user_id: String(authorId), image: input.image ?? 'website_news_images/default.png', created_at: stamp, deleted_at: null })
			.executeTakeFirstOrThrow();
		return { id: Number(result.insertId) };
	}

	await db().updateTable('website_articles').set({ ...values, ...(input.image ? { image: input.image } : {}) }).where('id', '=', id).execute();

	return { id };
};

/** Hidden from the site (deleted_at), as AtomCMS' soft delete; restoring clears it. */
export const setArticleDeleted = (id: number, deleted: boolean) =>
	db().updateTable('website_articles').set({ deleted_at: deleted ? new Date() : null }).where('id', '=', id).execute();
