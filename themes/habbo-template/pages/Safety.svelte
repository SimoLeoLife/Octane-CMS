<script lang="ts">
	import PlayingBox from '#theme/components/PlayingBox.svelte';
	import PlayingTabs from '#theme/components/PlayingTabs.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import { SAFETY_TIPS } from '#lib/safety.ts';
	import type { LayoutData } from '#lib/theme.ts';

	/** The safety tips: each with its picture at the right, then the parents' guide and help boxes. */
	let { data }: { data: LayoutData } = $props();
	const t = useTranslator();
	const hotel = $derived({ hotel: data.site.hotelName });
</script>

<svelte:head>
	<title>{t()('Safety tips')} - {data.site.hotelName}</title>
	<meta name="description" content={t()('These are our top 7 tips for staying safe and secure on the internet!')} />
</svelte:head>

<PlayingTabs hotel={data.site.hotelName} />

<div class="hb-home hb-home-flat">
	<article class="hb-static min-w-0">
		<h1 class="hb-condensed">{t()('Safety tips')}</h1>
		<p>{t()('These are our top 7 tips for staying safe and secure on the internet!')}</p>
		{#each SAFETY_TIPS as tip, index (tip.title)}
			{#if index > 0}<hr />{/if}
			<section class="hb-tip">
				<img src={`/themes/habbo-template/safety/tip${index + 1}.png`} alt="" loading="lazy" />
				<h3 class="hb-condensed">{t()(tip.title, hotel)}</h3>
				<p>{t()(tip.text, hotel)}</p>
			</section>
		{/each}
	</article>

	<aside class="flex flex-col gap-6">
		<PlayingBox box="parents" hotel={data.site.hotelName} />
		<PlayingBox box="needHelp" hotel={data.site.hotelName} />
	</aside>
</div>
