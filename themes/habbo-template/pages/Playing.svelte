<script lang="ts">
	import PlayingBox from '#theme/components/PlayingBox.svelte';
	import PlayingTabs from '#theme/components/PlayingTabs.svelte';
	import TextBlocks from '#theme/components/TextBlocks.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import { PLAYING_PAGES } from '#lib/playing.ts';
	import type { PlayingData } from '#lib/theme.ts';

	/** A page of the Playing section: its blocks of text and pictures, and its side boxes. */
	let { data }: { data: PlayingData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
	const page = $derived(PLAYING_PAGES[data.slug]);
</script>

<svelte:head><title>{t()(page.title, { hotel })} - {hotel}</title></svelte:head>

<PlayingTabs {hotel} />

<div class="hb-home hb-home-flat">
	<article class="hb-static hb-playing min-w-0">
		<h1 class="hb-condensed">{t()(page.title, { hotel })}</h1>
		<TextBlocks blocks={page.blocks} {hotel} />
	</article>

	<aside class="flex flex-col gap-6">
		{#each page.boxes as box (box)}<PlayingBox {box} {hotel} />{/each}
	</aside>
</div>
