import { sql } from 'kysely';
import { db } from './database';
import { memo } from './memo';

export interface ArticleCard {
	id: number;
	slug: string;
	title: string;
	image: string;
	author: { username: string; look: string } | null;
	/** Article tags, when the list has them. */
	tags?: { id: number; name: string; color: string }[];
	/** The short story as plain text (front pages). */
	summary?: string;
	/** ISO date the article was written. */
	date?: string | null;
}

/** HTML of a short story to one line of plain text. */
const plain = (html: string) =>
	html.replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/\s+/g, ' ').trim();

/**
 * The newest articles that have an author, as AtomCMS' ArticleService::latestWithAuthor. The same list for every
 * visitor (front page, Me, Community), so it is read at most once every 20 seconds: a new article shows within that.
 */
export const latestArticles = async (limit: number): Promise<ArticleCard[]> => {
	const rows = await memo(`articles-latest:${limit}`, 20_000, () => db()
		.selectFrom('website_articles as a')
		.innerJoin('users as u', (join) => join.on(sql`u.id`, '=', sql`CAST(a.user_id AS UNSIGNED)`))
		.select(['a.id', 'a.slug', 'a.title', 'a.image', 'a.short_story', 'a.created_at', 'u.username', 'u.look'])
		.where('a.deleted_at', 'is', null)
		.orderBy('a.created_at', 'desc')
		.orderBy('a.id', 'desc')
		.limit(limit)
		.execute());

	return rows.map((row) => ({
		id: row.id,
		slug: row.slug,
		title: row.title,
		image: row.image,
		author: { username: row.username, look: row.look },
		summary: plain(row.short_story ?? '').slice(0, 220),
		date: row.created_at ? new Date(row.created_at).toISOString() : null
	}));
};
