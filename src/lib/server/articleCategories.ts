import { sql } from 'kysely';
import { db } from './database';
import { memo } from './memo';

/**
 * Article categories: one per article (Updates, Events, ...), managed in the housekeeping. The news page filters on
 * them by their slug (?category=updates) and shows how many articles each has.
 */
export interface ArticleCategory {
	id: number;
	name: string;
	slug: string;
	color: string;
	/** A line about the category (plain text), or ''. */
	description: string;
	/** Published articles in the category. */
	count: number;
}

export const CATEGORY_SLUG = /^[a-z0-9-]{1,60}$/;

const safeColor = (value: string) => (/^#[0-9a-fA-F]{6}$/.test(value) ? value : '#327fa8');

/** Every category in its order, with its article count; kept a minute. */
export const allArticleCategories = (): Promise<ArticleCategory[]> =>
	memo('article-categories', 60_000, async () =>
		(
			await sql<{ id: number; name: string; slug: string; color: string; description: string | null; n: number }>`
				SELECT c.id, c.name, c.slug, c.color, c.description, COUNT(a.id) AS n FROM octane_cms_article_categories c
				LEFT JOIN website_articles a ON a.category_id = c.id AND a.deleted_at IS NULL
				GROUP BY c.id, c.name, c.slug, c.color, c.description, c.position ORDER BY c.position, c.name LIMIT 200`
				.execute(db())
				.catch(() => ({ rows: [] }))
		).rows.map((row) => ({ id: Number(row.id), name: row.name, slug: row.slug, color: safeColor(row.color), description: row.description ?? '', count: Number(row.n) }))
	);

/** The categories as housekeeping choices. */
export const articleCategoryOptions = async () =>
	(await db().selectFrom('octane_cms_article_categories').select(['id', 'name']).orderBy('position').orderBy('name').execute()).map((row) => ({ value: String(row.id), label: row.name }));

/** A category id the article may carry: an existing one, or null. */
export const validCategoryId = async (value: unknown): Promise<number | null> => {
	const id = Number(value);
	if (!Number.isSafeInteger(id) || id < 1) return null;
	return (await db().selectFrom('octane_cms_article_categories').select('id').where('id', '=', id).executeTakeFirst())?.id ?? null;
};
