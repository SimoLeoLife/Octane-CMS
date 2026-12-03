<script lang="ts">
	import { onMount } from 'svelte';
	import { isPrivateHost } from '#lib/privateHost.ts';

	/**
	 * Fetches the game client's code and gamedata in the background while a player is on the website, so entering the
	 * hotel takes them from the browser's cache. It waits until the page has loaded and the browser is idle, uses the
	 * browser's lowest priority (prefetch), skips data-saving and slow connections, and runs once per client build and
	 * day.
	 */
	let { preload }: { preload: { version: string; origins: string[]; files: string[]; data: string[] } | null } = $props();

	const STORAGE_KEY = 'octane-client-prefetch';

	/** Whether an address may be fetched from this page: always on a private site itself, else only public hosts. */
	const allowed = (href: string): boolean => {
		try {
			return isPrivateHost(location.hostname) || !isPrivateHost(new URL(href, location.href).hostname);
		} catch {
			return false;
		}
	};
	const DAY_MS = 24 * 60 * 60 * 1000;

	const slowOrSaving = (): boolean => {
		const connection = (navigator as Navigator & { connection?: { saveData?: boolean; effectiveType?: string } }).connection;
		return !!connection && (connection.saveData === true || /(^|-)2g$|^3g$/.test(connection.effectiveType ?? ''));
	};

	const alreadyFetched = (version: string): boolean => {
		try {
			const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null') as { version?: string; at?: number } | null;
			return stored?.version === version && typeof stored.at === 'number' && Date.now() - stored.at < DAY_MS;
		} catch {
			return false;
		}
	};

	const remember = (version: string) => {
		try {
			localStorage.setItem(STORAGE_KEY, JSON.stringify({ version, at: Date.now() }));
		} catch {
			// Private mode: it simply runs again on the next page.
		}
	};

	const add = (rel: string, href: string, as?: 'script' | 'fetch') => {
		if (!allowed(href)) return;
		if (document.head.querySelector(`link[rel="${rel}"][href="${CSS.escape(href)}"]`)) return;
		const link = document.createElement('link');
		link.rel = rel;
		link.href = href;
		// The client loads these as modules and with fetch() (CORS requests): the early copy is fetched the same way.
		link.crossOrigin = 'anonymous';
		if (as) link.as = as;
		document.head.appendChild(link);
	};

	onMount(() => {
		if (!preload || preload.files.length + preload.data.length === 0 || slowOrSaving()) return;
		const current = preload;
		for (const origin of current.origins) add('preconnect', origin);
		if (alreadyFetched(current.version)) return;

		let cancelled = false;
		const start = () => {
			if (cancelled) return;
			for (const file of current.files) add('prefetch', file, 'script');
			for (const file of current.data) add('prefetch', file, 'fetch');
			remember(current.version);
		};
		// After the page itself has loaded, when the browser has nothing else to do (or after 5 seconds at most).
		const idle = () => {
			if (typeof window.requestIdleCallback === 'function') window.requestIdleCallback(start, { timeout: 5000 });
			else window.setTimeout(start, 2000);
		};
		const timer = window.setTimeout(() => (document.readyState === 'complete' ? idle() : window.addEventListener('load', idle, { once: true })), 1500);

		return () => {
			cancelled = true;
			window.clearTimeout(timer);
		};
	});
</script>
