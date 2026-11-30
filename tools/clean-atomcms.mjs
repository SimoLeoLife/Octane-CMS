#!/usr/bin/env node
// @ts-nocheck -- a plain Node script, run outside the app (no types needed).
// Removes what AtomCMS (Laravel) left in the hotel database, for a clean Octane CMS install:
//   node --env-file=.env tools/clean-atomcms.mjs          shows what would be removed (changes nothing)
//   node --env-file=.env tools/clean-atomcms.mjs --yes    removes it
// Only tables AtomCMS creates are touched, never the emulator's (Polaris') tables. Two-factor secrets AtomCMS stored
// are cleared (they were encrypted with AtomCMS' key). Octane CMS's own setup runs again at its next start.
// Make a backup first: mysqldump <database> > backup.sql
import mysql from 'mysql2/promise';

/** Every table AtomCMS' migrations create, minus the ones Polaris owns (password_resets). */
const ATOMCMS_TABLES = [
	'activity_log',
	'cache',
	'cache_locks',
	'claimed_referral_logs',
	'failed_jobs',
	'home_categories',
	'home_items',
	'personal_access_tokens',
	'radio_line_messages',
	'radio_line_settings',
	'radio_schedules',
	'referrals',
	'sessions',
	'taggables',
	'tags',
	'user_home_items',
	'user_home_messages',
	'user_home_ratings',
	'user_referrals',
	'users_session_logs',
	'website_ads',
	'website_api_idempotency_keys',
	'website_article_comments',
	'website_article_reactions',
	'website_articles',
	'website_badge_grant_locks',
	'website_badges',
	'website_beta_codes',
	'website_drawbadges',
	'website_help_center_categories',
	'website_help_center_ticket_replies',
	'website_help_center_tickets',
	'website_housekeeping_permissions',
	'website_installation',
	'website_ip_blacklist',
	'website_ip_whitelist',
	'website_languages',
	'website_maintenance_tasks',
	'website_open_positions',
	'website_password_resets',
	'website_paypal_transactions',
	'website_permissions',
	'website_player_payments',
	'website_rare_value_categories',
	'website_rare_values',
	'website_registration_locks',
	'website_rule_categories',
	'website_rules',
	'website_settings',
	'website_shop_article_features',
	'website_shop_articles',
	'website_shop_categories',
	'website_shop_items',
	'website_shop_package_items',
	'website_shop_packages',
	'website_shop_purchases',
	'website_shop_vouchers',
	'website_staff_applications',
	'website_teams',
	'website_used_shop_vouchers',
	'website_user_guestbooks',
	'website_wordfilter',
	// Laravel's own tables
	'migrations',
	'jobs',
	'job_batches',
	'notifications',
	'password_reset_tokens'
];

/** Octane CMS's own: removed too, so its setup starts over and creates every table fresh. */
const OCTANE_TABLES = ['octane_cms_migrations', 'octane_cms_sessions'];

const remove = process.argv.includes('--yes');
const connection = await mysql.createConnection({
	host: process.env.DB_HOST || '127.0.0.1',
	port: Number(process.env.DB_PORT || 3306),
	user: process.env.DB_USERNAME,
	password: process.env.DB_PASSWORD,
	database: process.env.DB_DATABASE
});

const [rows] = await connection.query('SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()');
const present = new Set(rows.map((row) => row.name ?? row.NAME ?? row.TABLE_NAME));
const tables = [...ATOMCMS_TABLES, ...OCTANE_TABLES].filter((table) => present.has(table));

// Laravel's "migrations" table only when it is Laravel's (columns migration + batch), never someone else's.
if (tables.includes('migrations')) {
	const [columns] = await connection.query("SELECT column_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'migrations'");
	const names = columns.map((column) => column.name ?? column.COLUMN_NAME);

	if (!names.includes('migration') || !names.includes('batch')) tables.splice(tables.indexOf('migrations'), 1);
}

const [twoFactorColumn] = await connection.query("SELECT COUNT(*) AS n FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'two_factor_secret'");
const [twoFactor] = Number(twoFactorColumn[0].n) > 0 ? await connection.query('SELECT COUNT(*) AS n FROM users WHERE two_factor_secret IS NOT NULL') : [[{ n: 0 }]];

console.log(`Database: ${process.env.DB_DATABASE}`);
console.log(tables.length ? `Tables to remove (${tables.length}):\n  ${tables.join('\n  ')}` : 'No AtomCMS tables found.');
console.log(`Players whose AtomCMS two-factor setup is cleared: ${twoFactor[0].n}`);

if (!remove) {
	console.log('\nNothing was changed. Run again with --yes to remove the above (make a backup first).');
	await connection.end();
	process.exit(0);
}

await connection.query('SET FOREIGN_KEY_CHECKS = 0');
for (const table of tables) {
	await connection.query(`DROP TABLE \`${table}\``);
	console.log(`removed ${table}`);
}
await connection.query('SET FOREIGN_KEY_CHECKS = 1');

if (Number(twoFactor[0].n) > 0) {
	await connection.query('UPDATE users SET two_factor_secret = NULL, two_factor_recovery_codes = NULL, two_factor_confirmed_at = NULL');
}

console.log('\nDone. Restart Octane CMS: its setup creates its tables fresh.');
await connection.end();
