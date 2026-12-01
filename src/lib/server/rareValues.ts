import { memo } from './memo';
import { db } from './database';
import { settings } from './settings';

/** AtomCMS' rare values: categories (by priority) with their furniture, and who holds an item. */
export interface RareValue {
	id: number;
	name: string;
	creditValue: string | null;
	currencyValue: string | null;
	currencyType: string;
	icon: string;
}

export interface RareCategory {
	id: number;
	name: string;
	badge: string;
	values: RareValue[];
}

const toValue = (row: { id: number; name: string; credit_value: string | null; currency_value: string | null; currency_type: string; furniture_icon: string }): RareValue => ({
	id: row.id,
	name: row.name,
	creditValue: row.credit_value,
	currencyValue: row.currency_value,
	currencyType: row.currency_type,
	icon: row.furniture_icon
});

export const rareCategories = async (options: { categoryId?: number; search?: string } = {}): Promise<RareCategory[]> => {
	let categoryQuery = db().selectFrom('website_rare_value_categories').select(['id', 'name', 'badge']).orderBy('priority');

	if (options.categoryId !== undefined) categoryQuery = categoryQuery.where('id', '=', options.categoryId);

	const categories = await categoryQuery.execute();

	if (categories.length === 0) return [];

	let valueQuery = db()
		.selectFrom('website_rare_values')
		.select(['id', 'category_id', 'name', 'credit_value', 'currency_value', 'currency_type', 'furniture_icon'])
		.where('category_id', 'in', categories.map((category) => category.id));

	if (options.search) valueQuery = valueQuery.where('name', 'like', `%${options.search.replace(/[\\%_]/g, (char) => `\\${char}`)}%`);

	const values = await valueQuery.orderBy('name').execute();
	const result = categories.map((category) => ({ ...category, values: values.filter((value) => value.category_id === category.id).map(toValue) }));

	return options.search ? result.filter((category) => category.values.length > 0) : result;
};

export const allRareCategories = () => db().selectFrom('website_rare_value_categories').select(['id', 'name']).orderBy('priority').execute();

const holdersCache = new Map<number, { at: number; rows: { username: string; look: string; count: number }[] }>();

/** One rare and its top 100 holders (counted in items), kept for cache_timer minutes when enable_caching is on. */
export const rareValue = async (id: number) => {
	const row = await db().selectFrom('website_rare_values').select(['id', 'category_id', 'item_id', 'name', 'credit_value', 'currency_value', 'currency_type', 'furniture_icon']).where('id', '=', id).executeTakeFirst();

	if (!row) return null;

	const values = await settings();
	// Counting holders reads the hotel's whole items table: never more than once every 2 minutes per rare.
	const ttl = Math.max(2 * 60_000, values.get('enable_caching') === '1' ? (Number(values.get('cache_timer')) || 5) * 60_000 : 0);
	const cached = holdersCache.get(id);
	let holders = cached && Date.now() - cached.at < ttl ? cached.rows : null;

	if (!holders) {
		const itemId = row.item_id;
		holders =
			itemId === null
				? []
				: await memo(`rare-holders:${id}`, 10_000, async () => (
						await db()
							.selectFrom('items as i')
							.innerJoin('users as u', 'u.id', 'i.user_id')
							.select(['u.username', 'u.look', (eb) => eb.fn.countAll<number>().as('count')])
							.where('i.item_id', '=', itemId)
							.groupBy(['u.id', 'u.username', 'u.look'])
							.orderBy('count', 'desc')
							.limit(100)
							.execute()
					).map((holder) => ({ username: holder.username, look: holder.look, count: Number(holder.count) })));
		holdersCache.set(id, { at: Date.now(), rows: holders });
	}

	return { value: toValue(row), holders };
};
