import { Kysely, MysqlDialect } from 'kysely';
import { createPool } from 'mysql2';
import { env } from './env';
import type { Database } from './db/schema';

let instance: Kysely<Database> | null = null;
let schemaReady: Promise<void> | null = null;

/**
 * On stop (SIGTERM / SIGINT) adapter-node closes the HTTP server and then emits `sveltekit:shutdown`; the
 * process only ends once nothing else keeps it alive, and the database pool would. Closing it here lets
 * `systemctl stop` finish at once instead of waiting for systemd to kill the process.
 */
let shutdownHooked = false;

const closeOnShutdown = (): void => {
	if (shutdownHooked) return;

	shutdownHooked = true;
	process.once('sveltekit:shutdown', () => {
		const closing = instance;
		instance = null;
		void closing?.destroy().catch(() => undefined);
	});
};

/** The shared connection pool (created on first use). */
export const db = (): Kysely<Database> => {
	closeOnShutdown();
	instance ??= new Kysely<Database>({
		dialect: new MysqlDialect({
			pool: createPool({
				host: env.dbHost,
				port: env.dbPort,
				database: env.dbDatabase,
				user: env.dbUsername,
				password: env.dbPassword,
				connectionLimit: 10,
				// A flood waits in a short line and then fails fast, instead of piling up without end in memory.
				queueLimit: 200,
				connectTimeout: 10_000,
				charset: 'utf8mb4',
				supportBigNumbers: true,
				dateStrings: false
			})
		})
	});

	return instance;
};

/**
 * Brings the database up to date (src/lib/server/migrations.ts) once per process; every query path that needs the
 * website tables waits for it.
 */
export const ensureSchema = (): Promise<void> => {
	schemaReady ??= import('./migrations')
		.then(({ migrate }) => migrate(db()))
		// The keys the CMS and the game server share (Turnstile): an empty side gets the other side's value.
		.then(() => import('./sharedSettings'))
		.then(({ mirrorSharedSettings }) =>
			mirrorSharedSettings().catch((error) => {
				console.warn('[settings] Could not mirror the keys shared with the emulator:', error instanceof Error ? error.message : error);
				return [] as string[];
			})
		)
		.then((filled) => {
			if (filled.length > 0) console.info(`[settings] Filled in from the other side: ${filled.join(', ')}`);
		})
		.catch((error) => {
			schemaReady = null;
			throw error;
		});

	return schemaReady;
};

export const now = (): number => Math.floor(Date.now() / 1000);
