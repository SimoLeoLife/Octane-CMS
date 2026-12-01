import { sql } from 'kysely';
import { db } from '#lib/server/database.ts';
import { setting } from '#lib/server/settings.ts';
import type { PageServerLoad } from './$types';

export const load: PageServerLoad = async () => {
	const tasks = await db()
		.selectFrom('website_maintenance_tasks as t')
		.leftJoin('users as u', (join) => join.on(sql`u.id`, '=', sql`t.user_id`))
		.select(['t.id', 't.task', 't.completed', 'u.username', 'u.look'])
		.orderBy('t.id')
		.limit(5)
		.execute()
		.catch(() => []);

	return {
		tasks: tasks.map((task) => ({ id: task.id, task: task.task, completed: task.completed === 1, username: task.username, look: task.look })),
		// Shown as text (line breaks kept), never as HTML.
		message: (await setting('maintenance_message')).replace(/<br\s*\/?>/gi, '\n').replace(/<[^>]*>/g, '')
	};
};
