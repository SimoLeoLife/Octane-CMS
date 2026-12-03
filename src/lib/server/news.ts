import { sql } from 'kysely';
import { db } from './database';
import { translate } from './i18n/translate';
import { memo } from './memo';

/**
 * The hotel news as the Octane client's login screen reads it (login.news.url: `{ news: [...] }`), from the site's
 * articles: the newest first, with or without a known author (a news item stays when its writer's account is gone).
 */
export interface NewsItem {
	id: number;
	/** The article's address name, for /api/news/<slug>. */
	slug: string;
	title: string;
	body: string;
	image: string | null;
	linkText: string;
	linkUrl: string;
}

const plain = (html: string) =>
	html.replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/\s+/g, ' ').replace(/ ([.,!?;:])/g, '$1').trim();

export const NEWS_LIMIT = 5;

/** The latest articles, read at most once every 30 seconds: /api/news is public, so a flood must not reach the database. */
export const hotelNews = async (locale: string, limit = NEWS_LIMIT): Promise<NewsItem[]> => {
	const rows = await memo(`hotel-news:${limit}`, 30_000, () => db()
		.selectFrom('website_articles')
		.select(['id', 'slug', 'title', 'image', 'short_story'])
		.where('deleted_at', 'is', null)
		.orderBy(sql`created_at`, 'desc')
		.orderBy('id', 'desc')
		.limit(limit)
		.execute());

	return rows.map((row) => ({
		id: Number(row.id),
		slug: row.slug,
		title: row.title,
		body: plain(row.short_story ?? '').slice(0, 220),
		// Article images are uploads (served from /storage) or full addresses.
		image: row.image ? (/^(https?:)?\/\//.test(row.image) || row.image.startsWith('/') ? row.image : `/storage/${row.image}`) : null,
		linkText: translate(locale, 'Read more'),
		linkUrl: `/community/article/${encodeURIComponent(row.slug)}`
	}));
};
