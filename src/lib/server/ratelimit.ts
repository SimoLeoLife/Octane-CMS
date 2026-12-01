/**
 * A small in-memory limiter (one Node process): at most `limit` hits per key in `windowMs`. Enough for one site
 * process; several processes behind a balancer each count on their own.
 *
 * Memory stays bounded whatever a script sends: each key keeps at most `limit` timestamps, keys whose window has
 * passed are dropped, and past MAX_KEYS the oldest keys go first (a flood of new addresses cannot grow it).
 *
 * Every kind of limit (the key's text before the first ":": page, login, two-factor, ...) has its own table, so a
 * flood of one kind (pages from many addresses) cannot push out the counters of another (wrong two-factor codes).
 */
const tables = new Map<string, Map<string, number[]>>();
const MAX_KEYS = 50_000;

const tableOf = (key: string): Map<string, number[]> => {
	const kind = key.slice(0, Math.max(0, key.indexOf(':')));
	let table = tables.get(kind);
	if (!table) tables.set(kind, (table = new Map()));
	return table;
};

export const hit = (key: string, limit: number, windowMs: number, nowMs = Date.now()): boolean => {
	const buckets = tableOf(key);
	const recent = (buckets.get(key) ?? []).filter((at) => nowMs - at < windowMs);

	if (recent.length >= limit) {
		buckets.set(key, recent);
		return false;
	}

	recent.push(nowMs);
	// Re-inserted, so the Map's order is "least recently hit first" for the trimming below.
	buckets.delete(key);
	buckets.set(key, recent);

	if (buckets.size > MAX_KEYS) {
		for (const [name, times] of buckets) {
			if (times.every((at) => nowMs - at >= windowMs)) buckets.delete(name);
		}
		for (const name of buckets.keys()) {
			if (buckets.size <= MAX_KEYS * 0.9) break;
			buckets.delete(name);
		}
	}

	return true;
};

/**
 * The part of an address a limit should count: an IPv4 address as it is, an IPv6 address by its /64 network (one
 * home or server gets a whole /64, so counting single addresses would let a script rotate through millions).
 */
export const ipBucket = (ip: string): string => {
	if (!ip.includes(':')) return ip;
	const mapped = /^::ffff:(\d+\.\d+\.\d+\.\d+)$/i.exec(ip);
	if (mapped) return mapped[1];

	const [head, tail = ''] = ip.toLowerCase().split('::');
	const left = head ? head.split(':') : [];
	const right = tail ? tail.split(':') : [];
	const groups = [...left, ...Array(Math.max(0, 8 - left.length - right.length)).fill('0'), ...right];
	return `${groups.slice(0, 4).map((group) => group.replace(/^0+(?=.)/, '')).join(':')}::/64`;
};

/** How many hits a key has had in the window, without counting one more. */
export const hitsOf = (key: string, windowMs: number, nowMs = Date.now()): number => (tableOf(key).get(key) ?? []).filter((at) => nowMs - at < windowMs).length;

export const resetLimits = (): void => tables.clear();
