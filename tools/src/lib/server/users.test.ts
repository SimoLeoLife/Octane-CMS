import { afterEach, describe, expect, it, vi } from 'vitest';

const counted = vi.fn(async () => ({ count: 7 }));
vi.mock('./database', () => ({
	db: () => ({ selectFrom: () => ({ select: () => ({ where: () => ({ executeTakeFirst: counted }) }) }) })
}));

const { onlineCount } = await import('./users');

afterEach(() => vi.useRealTimers());

describe('online counter', () => {
	it('asks the database at most every 15 seconds, however many pages are loaded', async () => {
		vi.useFakeTimers();
		const answers = await Promise.all(Array.from({ length: 500 }, () => onlineCount()));
		expect(new Set(answers)).toEqual(new Set([7]));
		expect(counted).toHaveBeenCalledTimes(1);

		vi.advanceTimersByTime(16_000);
		await onlineCount();
		expect(counted).toHaveBeenCalledTimes(2);
	});
});
