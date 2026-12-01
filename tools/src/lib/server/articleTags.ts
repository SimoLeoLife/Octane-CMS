import { db } from './database';

/**
 * AtomCMS' article tags: `tags` (name + colour) linked to articles through the polymorphic `taggables` table, with
 * AtomCMS' own morph name for articles so its data keeps working.
 */
export const ARTICLE_MORPH = 'App\\Models\\Articles\\WebsiteArticle';

export interface ArticleTag {
	id: number;
	name: string;
	color: string;
}

const safeColor = (value: string) => (/^#[0-9a-fA-F]{3,8}$/.test(value) ? value : '#327fa8');

export const allArticleTags = async (): Promise<ArticleTag[]> =>
	(await db().selectFrom('tags').select(['id', 'name', 'background_color']).orderBy('name').limit(500).execute()).map((row) => ({ id: row.id, name: row.name, color: safeColor(row.background_color) }));

/** Tags per article, for a list of articles. */
export const tagsForArticles = async (articleIds: number[]): Promise<Map<number, ArticleTag[]>> => {
	const map = new Map<number, ArticleTag[]>();

	if (articleIds.length === 0) return map;

	const rows = await db()
		.selectFrom('taggables as x')
		.innerJoin('tags as t', 't.id', 'x.tag_id')
		.select(['x.taggable_id', 't.id', 't.name', 't.background_color'])
		.where('x.taggable_type', '=', ARTICLE_MORPH)
		.where('x.taggable_id', 'in', articleIds)
		.orderBy('t.name')
		.execute();

	for (const row of rows) {
		const list = map.get(Number(row.taggable_id)) ?? [];
		list.push({ id: row.id, name: row.name, color: safeColor(row.background_color) });
		map.set(Number(row.taggable_id), list);
	}

	return map;
};

/** Replaces an article's tags with these (ids that are not tags are ignored). */
export const setArticleTags = async (articleId: number, tagIds: number[]): Promise<void> => {
	const wanted = [...new Set(tagIds.filter((id) => Number.isSafeInteger(id) && id > 0))].slice(0, 50);
	const existing = wanted.length === 0 ? [] : (await db().selectFrom('tags').select('id').where('id', 'in', wanted).execute()).map((row) => row.id);

	await db()
		.transaction()
		.execute(async (trx) => {
			await trx.deleteFrom('taggables').where('taggable_type', '=', ARTICLE_MORPH).where('taggable_id', '=', articleId).execute();
			if (existing.length > 0) await trx.insertInto('taggables').values(existing.map((tag_id) => ({ tag_id, taggable_type: ARTICLE_MORPH, taggable_id: articleId }))).execute();
		});
};

/** Ids of the articles carrying a tag (for the article list filter). */
export const articleIdsWithTag = (tagId: number) => db().selectFrom('taggables').select('taggable_id').where('taggable_type', '=', ARTICLE_MORPH).where('tag_id', '=', tagId);
