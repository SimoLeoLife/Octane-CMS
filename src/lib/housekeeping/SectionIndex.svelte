<script lang="ts">
	import { page } from '$app/state';
	import Icon, { type IconName } from './Icon.svelte';
	import PageHead from './PageHead.svelte';
	import { useTranslator } from '#lib/i18n.ts';

	/** A section's start page: one tile per editor in it (plus any extra links). */
	let { title, subtitle = '', icon, resources, extra = [] }: { title: string; subtitle?: string; icon: IconName; resources: { key: string; title: string }[]; extra?: { href: string; title: string }[] } = $props();
	const t = useTranslator();
</script>

<PageHead {title} {subtitle} />
<div class="hk-tiles">
	{#each resources as item (item.key)}
		<a href={`${page.url.pathname}/${item.key}`} class="hk-tile"><Icon name={icon} />{t()(item.title)}<span class="hk-tile-arrow"><Icon name="chevron" class="h-4 w-4" /></span></a>
	{/each}
	{#each extra as item (item.href)}
		<a href={item.href} class="hk-tile"><Icon name={icon} />{t()(item.title)}<span class="hk-tile-arrow"><Icon name="chevron" class="h-4 w-4" /></span></a>
	{/each}
</div>
