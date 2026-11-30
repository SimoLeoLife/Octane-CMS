<script lang="ts">
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	/** The shop's tabs: buy, prepaid codes and top-ups, and (logged in) the history. */
	let { user }: { user: boolean } = $props();
	const t = useTranslator();
	const path = $derived(page.url.pathname);
	const tabs = $derived([
		{ href: '/shop', label: 'Buy', current: path !== '/shop/prepaid' && path !== '/shop/history' },
		{ href: '/shop/prepaid', label: 'Get prepaid', current: path === '/shop/prepaid' },
		...(user ? [{ href: '/shop/history', label: 'My history', current: path === '/shop/history' }] : [])
	]);
</script>

<nav class="hb-tabs hb-condensed col-span-12" aria-label={t()('Shop')}>
	{#each tabs as tab (tab.href)}
		<a href={tab.href} aria-current={tab.current ? 'page' : undefined}>{t()(tab.label)}</a>
	{/each}
</nav>
