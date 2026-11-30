<script lang="ts">
	import { page as current } from '$app/state';
	import PlayingBox from '#theme/components/PlayingBox.svelte';
	import TextBlocks from '#theme/components/TextBlocks.svelte';
	import { COLLECTIBLES_PAGES, COLLECTIBLES_TABS } from '#lib/collectibles.ts';
	import { useTranslator } from '#lib/i18n.ts';
	import type { CollectiblesData } from '#lib/theme.ts';

	/** The Collectibles section: the Collectors Guild and the collectible items, with the way into the hotel beside them. */
	let { data }: { data: CollectiblesData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
	const page = $derived(COLLECTIBLES_PAGES[data.slug]);
</script>

<svelte:head><title>{t()(page.title, { hotel })} - {hotel}</title></svelte:head>

<nav class="hb-tabs hb-condensed col-span-12" aria-label={t()('Collectibles')}>
	{#each COLLECTIBLES_TABS as tab (tab.href)}
		<a href={tab.href} aria-current={current.url.pathname === tab.href ? 'page' : undefined}>{t()(tab.label, { hotel })}</a>
	{/each}
</nav>

<div class="hb-home hb-home-flat">
	<article class="hb-static hb-playing min-w-0">
		<h1 class="hb-condensed">{t()(page.title, { hotel })}</h1>
		<TextBlocks blocks={page.blocks} {hotel} />
	</article>

	<aside class="flex flex-col gap-6">
		<section class="hb-box">
			<h3 class="hb-condensed">{t()('Start collecting')}</h3>
			<div class="hb-box-body">
				<p class="mb-3">{t()('Open the Collectors Guild from the menu in the hotel.')}</p>
				{#if data.user}
					<a href="/game/nitro" target="hotel-client" data-sveltekit-reload class="hb-btn hb-btn-green">{t()('Enter :hotel', { hotel })}</a>
				{:else}
					<a href="/register" class="hb-btn hb-btn-green">{t()('Join for free!')}</a>
				{/if}
			</div>
		</section>
		{#each page.boxes as box (box)}<PlayingBox {box} {hotel} />{/each}
	</aside>
</div>
