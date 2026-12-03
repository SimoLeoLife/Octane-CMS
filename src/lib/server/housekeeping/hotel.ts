import { sql } from 'kysely';
import { db } from '../database';
import { rconReachable, sendCommand } from '../rcon';

/**
 * Housekeeping hotel tools: how ranks look (name, badge, staff colours, chat prefix; never their rights, which
 * Polaris keeps and audits itself), and the emulator settings and texts. After a change the emulator is asked to
 * reload that part (RCON reloadcontent), so it takes effect without a restart.
 */
export type ReloadResult = 'reloaded' | 'offline' | 'refused';

export const reloadEmulator = async (target: 'config' | 'texts' | 'permissions' | 'achievements' | 'wordfilter' | 'calendar'): Promise<ReloadResult> => {
	if (!(await rconReachable())) return 'offline';

	try {
		const response = await sendCommand('reloadcontent', { target });
		return response.status === 0 ? 'reloaded' : 'refused';
	} catch {
		return 'offline';
	}
};

// ---------------------------------------------------------------- ranks

export interface RankLook {
	rank_name: string;
	badge: string;
	hidden_rank: number;
	job_description: string;
	staff_color: string;
	staff_background: string;
	prefix: string;
	prefix_color: string;
}

export const rankList = async () =>
	(
		await sql<RankLook & { id: number; players: number }>`
			SELECT p.id, p.rank_name, p.badge, p.hidden_rank, p.job_description, p.staff_color, p.staff_background, p.prefix, p.prefix_color,
				(SELECT COUNT(*) FROM users u WHERE u.rank = p.id) AS players
			FROM permissions p ORDER BY p.id`.execute(db())
	).rows.map((row) => ({ ...row, players: Number(row.players) }));

export class RankError extends Error {}

const COLOR = /^#[0-9a-fA-F]{6}$/;

/** Checks a rank's look; returns the values to write or the field errors. */
export const readRankLook = (form: FormData): { values: RankLook } | { errors: Record<string, string> } => {
	const text = (name: string) => String(form.get(name) ?? '').trim();
	const values: RankLook = {
		rank_name: text('rank_name'),
		badge: text('badge'),
		hidden_rank: form.has('hidden_rank') ? 1 : 0,
		job_description: text('job_description'),
		staff_color: text('staff_color') || '#327fa8',
		staff_background: text('staff_background') || 'staff-bg.png',
		prefix: text('prefix'),
		prefix_color: text('prefix_color')
	};
	const errors: Record<string, string> = {};

	if (values.rank_name.length < 1 || values.rank_name.length > 25) errors.rank_name = 'The name must be between 1 and 25 characters.';
	if (!/^[A-Za-z0-9_-]{0,12}$/.test(values.badge)) errors.badge = 'A badge code of up to 12 letters, digits, - or _.';
	if (values.job_description.length > 255) errors.job_description = 'At most 255 characters.';
	if (!COLOR.test(values.staff_color)) errors.staff_color = 'A colour like #327fa8.';
	if (!/^(?!.*\.\.)[A-Za-z0-9_-][A-Za-z0-9_./-]{0,254}$/.test(values.staff_background)) errors.staff_background = 'A file name under /assets/images, like staff-bg.png.';
	if (values.prefix.length > 5 || /[<>]/.test(values.prefix)) errors.prefix = 'Up to 5 characters, no < or >.';
	if (values.prefix_color && !COLOR.test(values.prefix_color)) errors.prefix_color = 'A colour like #327fa8, or empty.';

	return Object.keys(errors).length > 0 ? { errors } : { values };
};

/** Staff edit ranks up to their own (a moderator cannot rename the owner's rank). */
export const updateRankLook = async (actorRank: number, id: number, values: RankLook): Promise<void> => {
	if (id > actorRank) throw new RankError('You can only change ranks up to your own.');

	const result = await db().updateTable('permissions').set(values).where('id', '=', id).executeTakeFirst();

	if (Number(result.numUpdatedRows) === 0) throw new RankError('This rank does not exist.');
};

// ---------------------------------------------------------------- emulator settings and texts

const escapeLike = (value: string) => value.replace(/[\\%_]/g, (char) => `\\${char}`);

export const emulatorSettings = async (search: string) => {
	let query = db().selectFrom('emulator_settings').select(['key', 'value', 'comment']);

	if (search) query = query.where((eb) => eb.or([eb('key', 'like', `%${escapeLike(search)}%`), eb('value', 'like', `%${escapeLike(search)}%`), eb('comment', 'like', `%${escapeLike(search)}%`)]));

	return query.orderBy('key').limit(2000).execute();
};

export const emulatorTexts = async (search: string, page: number, perPage = 50) => {
	let query = db().selectFrom('emulator_texts').select(['key', 'value']);

	if (search) query = query.where((eb) => eb.or([eb('key', 'like', `%${escapeLike(search)}%`), eb('value', 'like', `%${escapeLike(search)}%`)]));

	const rows = await query.orderBy('key').limit(perPage + 1).offset((page - 1) * perPage).execute();

	return { rows: rows.slice(0, perPage), more: rows.length > perPage };
};

/** Changes existing keys only (a typo can never add a setting the emulator does not know); returns the keys changed. */
export const saveEmulatorValues = async (table: 'emulator_settings' | 'emulator_texts', changes: Map<string, string>, maxLength: number): Promise<{ key: string; from: string; to: string }[]> => {
	const keys = [...changes.keys()].slice(0, 500);

	if (keys.length === 0) return [];

	const current = new Map((await db().selectFrom(table).select(['key', 'value']).where('key', 'in', keys).execute()).map((row) => [row.key, row.value]));
	const changed: { key: string; from: string; to: string }[] = [];

	for (const [key, value] of changes) {
		const before = current.get(key);
		const after = value.slice(0, maxLength);

		if (before === undefined || before === after) continue;

		await db().updateTable(table).set({ value: after }).where('key', '=', key).execute();
		changed.push({ key, from: before, to: after });
	}

	return changed;
};
