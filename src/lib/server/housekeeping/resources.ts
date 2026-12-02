import { CATEGORY_SLUG } from '../articleCategories';
import { randomBytes } from 'node:crypto';
import { sql } from 'kysely';
import { db } from '../database';
import { checkTypeValue, ITEM_TYPES } from '../shop';
import { HOME_CURRENCIES } from '../homes';

const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
/** A random code of easily read characters (no 0/O or 1/I), equally likely each. */
const randomCode = (length: number): string => [...randomBytes(length)].map((byte) => CODE_ALPHABET[byte % CODE_ALPHABET.length]).join('');

/** A beta code: HABBO-BETA-XXXX-XXXX (two groups of 4 easily read letters and digits, 32^8 possibilities). */
export const betaCode = (): string => `HABBO-BETA-${randomCode(4)}-${randomCode(4)}`;

/**
 * The housekeeping's simple tables, described once: one editor (list, add, edit, remove) serves them all. Each
 * field says how it is shown and checked; values are written as checked here, never as sent.
 */
export type FieldType = 'text' | 'textarea' | 'number' | 'checkbox' | 'select' | 'color' | 'datetime';

export interface Field {
	name: string;
	label: string;
	type: FieldType;
	required?: boolean;
	max?: number;
	min?: number;
	pattern?: RegExp;
	patternHint?: string;
	/** For select: the choices, read when the form is shown and checked again when it is saved. */
	options?: () => Promise<{ value: string; label: string }[]>;
	help?: string;
	/** The value a new row's form starts with (a random voucher code). */
	initial?: () => string;
}

export interface Resource {
	key: string;
	section: 'community' | 'security' | 'shop' | 'homes' | 'themes';
	table: string;
	title: string;
	singular: string;
	fields: Field[];
	/** Columns shown in the list (field names). */
	list: string[];
	orderBy: string;
	timestamps: boolean;
	/** Checks that need several fields together. */
	check?: (values: Values) => Record<string, string>;
	/** Runs after a row is deleted (rows elsewhere that point at it). */
	onDelete?: (id: number) => Promise<void>;
	/** A "generate" button on the list: makes `max` or fewer new rows at once, `field` filled by `make` (unique codes). */
	generator?: { field: string; make: () => string; max: number };
}

const ranks = async () => (await db().selectFrom('permissions').select(['id', 'rank_name']).orderBy('id').execute()).map((rank) => ({ value: String(rank.id), label: `${rank.id} - ${rank.rank_name}` }));
const teams = async () => (await db().selectFrom('website_teams').select(['id', 'rank_name']).orderBy('rank_name').execute()).map((team) => ({ value: String(team.id), label: team.rank_name }));
const ruleCategories = async () => (await db().selectFrom('website_rule_categories').select(['id', 'name']).orderBy('name').execute()).map((row) => ({ value: String(row.id), label: row.name }));
const rareCategories = async () => (await db().selectFrom('website_rare_value_categories').select(['id', 'name']).orderBy('name').execute()).map((row) => ({ value: String(row.id), label: row.name }));

const shopCategories = async () => (await db().selectFrom('website_shop_categories').select(['id', 'name']).orderBy('sort_order').execute()).map((row) => ({ value: String(row.id), label: row.name }));
const shopPackages = async () => (await db().selectFrom('website_shop_packages').select(['id', 'name']).orderBy('sort_order').execute()).map((row) => ({ value: String(row.id), label: row.name }));
const shopItems = async () => (await db().selectFrom('website_shop_items').select(['id', 'name', 'type']).orderBy('name').execute()).map((row) => ({ value: String(row.id), label: `${row.name} (${row.type})` }));

const homeCategories = async () => (await db().selectFrom('home_categories').select(['id', 'name']).orderBy('order').execute()).map((row) => ({ value: String(row.id), label: row.name }));

const BADGE = { pattern: /^[A-Za-z0-9_-]{1,50}$/, patternHint: 'A badge code like ADM.' };
const PATH_OR_URL = { pattern: /^(https?:\/\/|\/)[^\s"'<>()]*$/, patternHint: 'A URL or a path on this site.' };

export const RESOURCES: Resource[] = [
	{
		key: 'teams',
		section: 'community',
		table: 'website_teams',
		title: 'Teams',
		singular: 'team',
		orderBy: 'id',
		timestamps: true,
		list: ['rank_name', 'badge', 'hidden_rank'],
		fields: [
			{ name: 'rank_name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'job_description', label: 'Description', type: 'text', max: 255 },
			{ name: 'badge', label: 'Badge', type: 'text', max: 50, ...BADGE },
			{ name: 'staff_color', label: 'Colour', type: 'color', required: true },
			{ name: 'staff_background', label: 'Background image', type: 'text', required: true, max: 255, pattern: /^(?!.*\.\.)[A-Za-z0-9_-][A-Za-z0-9_./-]*$/, patternHint: 'A file name under /assets/images, like staff-bg.png.' },
			{ name: 'hidden_rank', label: 'Hidden from the teams page', type: 'checkbox' }
		]
	},
	{
		key: 'rule-categories',
		section: 'community',
		table: 'website_rule_categories',
		title: 'Rule categories',
		singular: 'rule category',
		orderBy: 'id',
		timestamps: true,
		list: ['name', 'badge'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'description', label: 'Description', type: 'text', required: true, max: 255 },
			{ name: 'badge', label: 'Badge', type: 'text', required: true, max: 50, ...BADGE }
		]
	},
	{
		key: 'rules',
		section: 'community',
		table: 'website_rules',
		title: 'Rules',
		singular: 'rule',
		orderBy: 'paragraph',
		timestamps: true,
		list: ['paragraph', 'rule', 'category_id'],
		fields: [
			{ name: 'category_id', label: 'Category', type: 'select', required: true, options: ruleCategories },
			{ name: 'paragraph', label: 'Paragraph', type: 'text', required: true, max: 8, help: 'Like 1.2' },
			{ name: 'rule', label: 'Rule', type: 'textarea', required: true, max: 5000 }
		]
	},
	{
		key: 'positions',
		section: 'community',
		table: 'website_open_positions',
		title: 'Open positions',
		singular: 'open position',
		orderBy: 'id',
		timestamps: true,
		list: ['position_kind', 'permission_id', 'team_id', 'apply_to'],
		fields: [
			{ name: 'position_kind', label: 'Kind', type: 'select', required: true, options: async () => [{ value: 'rank', label: 'Staff rank' }, { value: 'team', label: 'Team' }] },
			{ name: 'permission_id', label: 'Rank (for a staff rank)', type: 'select', options: ranks },
			{ name: 'team_id', label: 'Team (for a team)', type: 'select', options: teams },
			{ name: 'description', label: 'Description', type: 'text', required: true, max: 255 },
			{ name: 'apply_from', label: 'Open from', type: 'datetime', help: 'Empty: open now' },
			{ name: 'apply_to', label: 'Open until', type: 'datetime', help: 'Empty: no end' }
		]
	},
	{
		key: 'rare-categories',
		section: 'community',
		table: 'website_rare_value_categories',
		title: 'Rare value categories',
		singular: 'rare category',
		orderBy: 'priority',
		timestamps: true,
		list: ['name', 'priority'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'badge', label: 'Badge', type: 'text', required: true, max: 50, ...BADGE },
			{ name: 'priority', label: 'Order (low first)', type: 'number', required: true, min: 0, max: 100000 }
		]
	},
	{
		key: 'rare-values',
		section: 'community',
		table: 'website_rare_values',
		title: 'Rare values',
		singular: 'rare value',
		orderBy: 'name',
		timestamps: true,
		list: ['name', 'category_id', 'credit_value', 'currency_value'],
		fields: [
			{ name: 'category_id', label: 'Category', type: 'select', required: true, options: rareCategories },
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'item_id', label: 'Furniture id (items_base)', type: 'number', min: 1, max: 2147483647, help: 'Used to show who owns it' },
			{ name: 'credit_value', label: 'Value in credits', type: 'text', max: 255 },
			{ name: 'currency_value', label: 'Value in the other currency', type: 'text', max: 255 },
			{ name: 'currency_type', label: 'Other currency', type: 'select', required: true, options: async () => ['diamonds', 'duckets', 'points'].map((value) => ({ value, label: value })) },
			{ name: 'furniture_icon', label: 'Icon', type: 'text', required: true, max: 255, ...PATH_OR_URL }
		]
	},
	{
		key: 'help-categories',
		section: 'community',
		table: 'website_help_center_categories',
		title: 'Help center boxes',
		singular: 'help center box',
		orderBy: 'position',
		timestamps: true,
		list: ['name', 'position', 'small_box'],
		fields: [
			{ name: 'name', label: 'Title', type: 'text', required: true, max: 255 },
			{ name: 'content', label: 'Text (HTML)', type: 'textarea', required: true, max: 20000, help: 'Cleaned before it is shown' },
			{ name: 'position', label: 'Order (low first)', type: 'number', required: true, min: 0, max: 100000 },
			{ name: 'image_url', label: 'Image', type: 'text', max: 255, ...PATH_OR_URL },
			{ name: 'button_text', label: 'Button text', type: 'text', max: 255 },
			{ name: 'button_url', label: 'Button link', type: 'text', max: 255, ...PATH_OR_URL },
			{ name: 'button_color', label: 'Button colour', type: 'color', required: true },
			{ name: 'button_border_color', label: 'Button border colour', type: 'color', required: true },
			{ name: 'small_box', label: 'Small box (right column)', type: 'checkbox' }
		]
	},
	{
		key: 'article-categories',
		section: 'community',
		table: 'website_article_categories',
		title: 'Article categories',
		singular: 'article category',
		orderBy: 'position',
		timestamps: true,
		list: ['name', 'slug', 'color', 'position'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 50 },
			{ name: 'slug', label: 'Address', type: 'text', required: true, max: 60, pattern: CATEGORY_SLUG, patternHint: 'Lower case letters, digits and dashes (updates, events).', help: 'The news page filters with it: /community/articles?category=updates' },
			{ name: 'description', label: 'Description', type: 'textarea', max: 255, help: 'Shown on the news page when this category is chosen.' },
			{ name: 'color', label: 'Colour', type: 'color', required: true },
			{ name: 'position', label: 'Position', type: 'number', min: 0, max: 1000, help: 'Lower comes first.' }
		],
		onDelete: async (id) => {
			// Its articles stay, without a category.
			await db().updateTable('website_articles').set({ category_id: null }).where('category_id', '=', id).execute();
		}
	},
	{
		key: 'article-tags',
		section: 'community',
		table: 'tags',
		title: 'Article tags',
		singular: 'article tag',
		orderBy: 'name',
		timestamps: true,
		list: ['name', 'background_color'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 50 },
			{ name: 'background_color', label: 'Colour', type: 'color', required: true }
		],
		onDelete: async (id) => {
			await db().deleteFrom('taggables').where('tag_id', '=', id).execute();
		}
	},
	{
		key: 'maintenance-tasks',
		section: 'community',
		table: 'website_maintenance_tasks',
		title: 'Maintenance tasks',
		singular: 'maintenance task',
		orderBy: 'id',
		timestamps: true,
		list: ['task', 'completed'],
		fields: [
			{ name: 'task', label: 'Task', type: 'text', required: true, max: 255 },
			{ name: 'completed', label: 'Done', type: 'checkbox' }
		]
	},
	{
		key: 'wordfilter',
		section: 'security',
		table: 'website_wordfilter',
		title: 'Word filter',
		singular: 'word',
		orderBy: 'word',
		timestamps: true,
		list: ['word'],
		fields: [{ name: 'word', label: 'Word', type: 'text', required: true, max: 255 }]
	},
	{
		key: 'designs',
		section: 'themes',
		table: 'website_theme_designs',
		title: 'Site designs',
		singular: 'site design',
		orderBy: 'priority',
		timestamps: true,
		list: ['name', 'enabled', 'starts_on', 'ends_on', 'priority', 'accent'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 100 },
			{ name: 'slug', label: 'Key', type: 'text', required: true, max: 64, pattern: /^[a-z0-9_-]{2,64}$/, patternHint: 'Lower case letters, digits, - or _ (christmas, my_event).', help: 'The seasons of the Prime theme have their own effects by key: prime_opening, pride, hubbo_festival, neon_nights.' },
			{ name: 'enabled', label: 'Enabled', type: 'checkbox', help: 'Only enabled designs are shown. Of those whose dates include today, the one with the highest priority wins.' },
			{ name: 'starts_on', label: 'From (MM-DD)', type: 'text', max: 5, pattern: /^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/, patternHint: 'Month and day, like 12-01.', help: 'Every year from this day. Empty (and no end): the design is on all year while enabled.' },
			{ name: 'ends_on', label: 'Until (MM-DD)', type: 'text', max: 5, pattern: /^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/, patternHint: 'Month and day, like 12-26.', help: 'The last day. It may be earlier than the start: then the design runs past New Year (12-27 until 02-28).' },
			{ name: 'priority', label: 'Priority', type: 'number', min: -1000, max: 1000, help: 'Higher wins when several designs apply on the same day (Christmas over Winter).' },
			{ name: 'accent', label: 'Accent colour', type: 'color', required: true, pattern: /^#[0-9a-fA-F]{6}$/ },
			{ name: 'secondary', label: 'Second colour', type: 'color', required: true, pattern: /^#[0-9a-fA-F]{6}$/ },
			{ name: 'surface', label: 'Card colour', type: 'color', required: true, pattern: /^#[0-9a-fA-F]{6}$/ },
			{ name: 'surface_raised', label: 'Raised card colour', type: 'color', required: true, pattern: /^#[0-9a-fA-F]{6}$/ },
			{ name: 'surface_deep', label: 'Page colour', type: 'color', required: true, pattern: /^#[0-9a-fA-F]{6}$/ },
			{ name: 'background', label: 'Background picture', type: 'text', max: 255, pattern: /^(https?:\/\/|\/)[^\s"'<>()\\]*$/, patternHint: 'An address (https://...) or a path on this site.' },
			{ name: 'logo', label: 'Logo', type: 'text', max: 255, pattern: /^(https?:\/\/|\/)[^\s"'<>()\\]*$/, patternHint: 'An address (https://...) or a path on this site.', help: 'Empty: the normal logo.' }
		]
	},
	{
		key: 'beta-codes',
		section: 'security',
		table: 'website_beta_codes',
		title: 'Beta codes',
		singular: 'beta code',
		orderBy: 'id',
		timestamps: true,
		list: ['code', 'user_id'],
		generator: { field: 'code', make: betaCode, max: 100 },
		fields: [
			{ name: 'code', label: 'Code', type: 'text', required: true, max: 255, pattern: /^[A-Za-z0-9_-]{4,255}$/, patternHint: 'At least 4 letters, digits, - or _.', initial: betaCode },
			{
				name: 'user_id',
				label: 'Player ID',
				type: 'number',
				min: 1,
				max: 2147483647,
				help: 'Empty: the code is free to use (at sign-up, or on the maintenance page). A player ID: that player holds the code and may log in during maintenance (setting maintenance_beta_access).'
			}
		]
	},
	{
		key: 'categories',
		section: 'shop',
		table: 'website_shop_categories',
		title: 'Shop categories',
		singular: 'shop category',
		orderBy: 'sort_order',
		timestamps: true,
		list: ['name', 'slug', 'is_active'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'slug', label: 'Address', type: 'text', required: true, max: 100, pattern: /^[a-z0-9-]+$/, patternHint: 'Lower-case letters, digits and dashes.', help: '/shop/...' },
			{ name: 'icon', label: 'Icon', type: 'text', max: 255, ...PATH_OR_URL },
			{ name: 'sort_order', label: 'Order (low first)', type: 'number', required: true, min: 0, max: 100000 },
			{ name: 'is_active', label: 'Shown', type: 'checkbox' }
		]
	},
	{
		key: 'items',
		section: 'shop',
		table: 'website_shop_items',
		title: 'Shop items',
		singular: 'shop item',
		orderBy: 'name',
		timestamps: true,
		list: ['name', 'type', 'type_value', 'is_active'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'image', label: 'Image', type: 'text', max: 255, ...PATH_OR_URL },
			{ name: 'type', label: 'Type', type: 'select', required: true, options: async () => ITEM_TYPES.map((value) => ({ value, label: value })) },
			{ name: 'type_value', label: 'Value', type: 'text', required: true, max: 255, help: 'currency: credits:100 / duckets:50 / diamonds:25 / points:10 · furniture: items_base id · badge: CODE;CODE2 · rank: rank id (not a staff rank)' },
			{ name: 'is_active', label: 'Active', type: 'checkbox' }
		],
		check: (values): Record<string, string> => {
			const problem = checkTypeValue(String(values.type ?? ''), String(values.type_value ?? ''));
			return problem ? { type_value: problem } : {};
		}
	},
	{
		key: 'packages',
		section: 'shop',
		table: 'website_shop_packages',
		title: 'Shop packages',
		singular: 'shop package',
		orderBy: 'sort_order',
		timestamps: true,
		list: ['name', 'price', 'website_shop_category_id', 'stock'],
		fields: [
			{ name: 'website_shop_category_id', label: 'Category', type: 'select', options: shopCategories },
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'description', label: 'Description', type: 'textarea', max: 5000 },
			{ name: 'image', label: 'Image', type: 'text', max: 255, ...PATH_OR_URL, help: 'A banner of 800 x 186 px; the habbo-template theme shows its right end on the tile. Ready to use: /images/shop/offer_HC_31d.png, offer_HC_6m, offer_HC_12m, offer_BC_14d, offer_BC_31d, offer_BC_3m, offer_BC_HC_CR_combo, offer_credits2, offer_credits4, offer_credits6, offer_silver, offer_silver2, offer_sc_500_mar26, offer_sc_1000_mar26 (.png)' },
			{ name: 'price', label: 'Price in cents', type: 'number', required: true, min: 0, max: 100000000, help: '500 = 5.00' },
			{ name: 'min_rank', label: 'Lowest rank', type: 'number', min: 1, max: 1000 },
			{ name: 'max_rank', label: 'Highest rank', type: 'number', min: 1, max: 1000 },
			{ name: 'limit_per_user', label: 'Times one player may buy it', type: 'number', min: 1, max: 100000 },
			{ name: 'stock', label: 'Stock', type: 'number', min: 0, max: 100000000, help: 'Empty: unlimited' },
			{ name: 'is_giftable', label: 'May be bought for someone else', type: 'checkbox' },
			{ name: 'available_from', label: 'For sale from', type: 'datetime' },
			{ name: 'available_to', label: 'For sale until', type: 'datetime' },
			{ name: 'sort_order', label: 'Order (low first)', type: 'number', required: true, min: 0, max: 100000 }
		]
	},
	{
		key: 'package-items',
		section: 'shop',
		table: 'website_shop_package_items',
		title: 'Package contents',
		singular: 'package content',
		orderBy: 'website_shop_package_id',
		timestamps: true,
		list: ['website_shop_package_id', 'website_shop_item_id', 'quantity'],
		fields: [
			{ name: 'website_shop_package_id', label: 'Package', type: 'select', required: true, options: shopPackages },
			{ name: 'website_shop_item_id', label: 'Item', type: 'select', required: true, options: shopItems },
			{ name: 'quantity', label: 'Quantity', type: 'number', required: true, min: 1, max: 1000 }
		]
	},
	{
		key: 'vouchers',
		section: 'shop',
		table: 'website_shop_vouchers',
		title: 'Shop vouchers',
		singular: 'shop voucher',
		orderBy: 'id',
		timestamps: true,
		list: ['code', 'amount', 'use_count', 'max_uses', 'expires_at'],
		fields: [
			// A new voucher starts with a random 16-character code (about 95 bits): nobody guesses that one.
			{ name: 'code', label: 'Code', type: 'text', required: true, max: 255, pattern: /^[A-Za-z0-9_-]{4,255}$/, patternHint: 'At least 4 letters, digits, - or _.', initial: () => randomCode(16) },
			{ name: 'amount', label: 'Adds to the balance (cents)', type: 'number', required: true, min: 1, max: 100000000 },
			{ name: 'max_uses', label: 'Uses in total', type: 'number', required: true, min: 1, max: 1000000 },
			{ name: 'use_count', label: 'Used so far', type: 'number', min: 0, max: 1000000 },
			{ name: 'expires_at', label: 'Expires', type: 'datetime' }
		]
	},
	{
		key: 'categories',
		section: 'homes',
		table: 'home_categories',
		title: 'Sticker categories',
		singular: 'sticker category',
		orderBy: 'order',
		timestamps: true,
		list: ['name', 'order'],
		fields: [
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255 },
			{ name: 'icon', label: 'Icon', type: 'text', max: 255, ...PATH_OR_URL },
			{ name: 'order', label: 'Order (low first)', type: 'number', required: true, min: 0, max: 100000 }
		],
		// Its stickers stay, without a category (as AtomCMS).
		onDelete: async (id) => {
			await db().updateTable('home_items').set({ home_category_id: null }).where('home_category_id', '=', id).execute();
		}
	},
	{
		key: 'items',
		section: 'homes',
		table: 'home_items',
		title: 'Home items',
		singular: 'home item',
		orderBy: 'type',
		timestamps: true,
		list: ['name', 'type', 'home_category_id', 'price', 'currency_type', 'enabled'],
		fields: [
			{ name: 'type', label: 'Type', type: 'select', required: true, options: async () => [{ value: 's', label: 'Sticker' }, { value: 'n', label: 'Note' }, { value: 'w', label: 'Widget' }, { value: 'b', label: 'Background' }] },
			{ name: 'home_category_id', label: 'Sticker category', type: 'select', options: homeCategories, help: 'Stickers only.' },
			{ name: 'name', label: 'Name', type: 'text', required: true, max: 255, help: 'A widget is picked by its name: My Profile, My Friends, My Guestbook, My Badges, My Rooms, My Groups or My Rating.' },
			{ name: 'image', label: 'Image', type: 'text', required: true, max: 255, ...PATH_OR_URL },
			{ name: 'price', label: 'Price', type: 'number', required: true, min: 0, max: 100000000 },
			{ name: 'currency_type', label: 'Currency', type: 'select', required: true, options: async () => [-1, 0, 5, 101].map((value) => ({ value: String(value), label: HOME_CURRENCIES[value] })) },
			{ name: 'limit', label: 'Sold at most (in total)', type: 'number', min: 1, max: 100000000, help: 'Empty: unlimited' },
			{ name: 'total_bought', label: 'Sold so far', type: 'number', min: 0, max: 100000000 },
			{ name: 'order', label: 'Order (low first)', type: 'number', required: true, min: 0, max: 100000 },
			{ name: 'enabled', label: 'For sale', type: 'checkbox' }
		],
		check: (values): Record<string, string> => (values.type !== 's' && values.home_category_id !== null ? { home_category_id: 'Only stickers have a category.' } : {}),
		// Players' copies of a deleted item go with it (as AtomCMS).
		onDelete: async (id) => {
			await db().deleteFrom('user_home_items').where('home_item_id', '=', id).execute();
		}
	}
];

export const resource = (key: string, section: string): Resource | null => RESOURCES.find((item) => item.key === key && item.section === section) ?? null;

export type Values = Record<string, string | number | null | Date>;

/** Checks and converts the submitted fields; returns the row values or the field errors. */
export const readForm = async (item: Resource, form: FormData): Promise<{ values: Values } | { errors: Record<string, string> }> => {
	const values: Values = {};
	const errors: Record<string, string> = {};

	for (const field of item.fields) {
		const raw = String(form.get(field.name) ?? '').trim();

		if (field.type === 'checkbox') {
			values[field.name] = form.has(field.name) ? 1 : 0;
			continue;
		}

		if (raw === '') {
			if (field.required) errors[field.name] = 'This field is required.';
			values[field.name] = null;
			continue;
		}

		if (field.max !== undefined && field.type !== 'number' && raw.length > field.max) errors[field.name] = `At most ${field.max} characters.`;
		else if (field.pattern && !field.pattern.test(raw)) errors[field.name] = field.patternHint ?? 'This value is not allowed.';
		else if (field.type === 'number') {
			const number = Number(raw);
			if (!Number.isInteger(number) || (field.min !== undefined && number < field.min) || (field.max !== undefined && number > field.max)) errors[field.name] = 'A whole number in range.';
			else values[field.name] = number;
			continue;
		} else if (field.type === 'color' && !/^#[0-9a-fA-F]{6}$/.test(raw)) errors[field.name] = 'A colour like #327fa8.';
		else if (field.type === 'datetime') {
			const date = new Date(raw);
			if (Number.isNaN(date.getTime())) errors[field.name] = 'A date and time.';
			else values[field.name] = date;
			continue;
		} else if (field.type === 'select' && field.options && !(await field.options()).some((option) => option.value === raw)) errors[field.name] = 'Choose one of the options.';

		values[field.name] = field.type === 'select' && /^\d+$/.test(raw) && field.name.endsWith('_id') ? Number(raw) : raw;
	}

	if (item.check && Object.keys(errors).length === 0) Object.assign(errors, item.check(values));

	// A position is for a rank or for a team, never both.
	if (item.key === 'positions') {
		const kind = values.position_kind;
		if (kind === 'rank' && values.permission_id === null) errors.permission_id = 'Choose the rank.';
		if (kind === 'team' && values.team_id === null) errors.team_id = 'Choose the team.';
		if (kind === 'rank') values.team_id = null;
		if (kind === 'team') values.permission_id = null;
	}

	return Object.keys(errors).length > 0 ? { errors } : { values };
};

// The table name comes from RESOURCES above (never from the request), so building the statements is safe.
const table = (item: Resource) => sql.table(item.table);

export const listRows = async (item: Resource): Promise<Values[]> =>
	(await sql<Values>`SELECT * FROM ${table(item)} ORDER BY ${sql.ref(item.orderBy)}, id LIMIT 2000`.execute(db())).rows;

export const getRow = async (item: Resource, id: number): Promise<Values | null> =>
	(await sql<Values>`SELECT * FROM ${table(item)} WHERE id = ${id}`.execute(db())).rows[0] ?? null;

const columns = (item: Resource, values: Values) => Object.keys(values).filter((name) => item.fields.some((field) => field.name === name));

export const insertRow = async (item: Resource, values: Values): Promise<number> => {
	// An empty optional field is left out, so the table's own default applies.
	const names = columns(item, values).filter((name) => values[name] !== null);
	const data: Values = Object.fromEntries(names.map((name) => [name, values[name]]));

	if (item.timestamps) {
		data.created_at = new Date();
		data.updated_at = new Date();
	}

	const keys = Object.keys(data);
	const result = await sql`INSERT INTO ${table(item)} (${sql.join(keys.map((key) => sql.ref(key)))}) VALUES (${sql.join(keys.map((key) => data[key]))})`.execute(db());

	return Number(result.insertId);
};

export const updateRow = async (item: Resource, id: number, values: Values): Promise<void> => {
	const names = columns(item, values);
	const assignments = names.map((name) => sql`${sql.ref(name)} = ${values[name]}`);

	if (item.timestamps) assignments.push(sql`updated_at = ${new Date()}`);

	await sql`UPDATE ${table(item)} SET ${sql.join(assignments)} WHERE id = ${id}`.execute(db());
};

export const deleteRow = async (item: Resource, id: number): Promise<void> => {
	await sql`DELETE FROM ${table(item)} WHERE id = ${id}`.execute(db());
	await item.onDelete?.(id);
};

/** Field definitions without their functions, with the select options read now (for the page). */
export const formFields = async (item: Resource) =>
	Promise.all(item.fields.map(async ({ options, pattern, initial, ...field }) => ({ ...field, options: options ? await options() : null })));
