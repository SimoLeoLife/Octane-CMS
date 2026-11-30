<script lang="ts">
	import InlineText from '#lib/components/InlineText.svelte';
	import PlayingBox from '#theme/components/PlayingBox.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { FansitesData } from '#lib/theme.ts';

	/** The official fansites (website setting "fansites"), beside the hotel way box. */
	let { data }: { data: FansitesData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
</script>

<svelte:head><title>{t()('Official fansites')} - {hotel}</title></svelte:head>

<div class="hb-home hb-home-flat">
	<article class="hb-static hb-playing min-w-0">
		<h1 class="hb-condensed">{t()('Official fansites')}</h1>
		<p>{t()('Sites made by players, for players. Find news, guides, events and more about :hotel.', { hotel })}</p>
		<p><InlineText text={t()('Fansites are run by players, not by :hotel staff. Never give your password to anyone, and read the [safety tips](/safety) before you share anything about yourself.', { hotel })} /></p>

		{#if data.fansites.length}
			<ul class="hb-fansites">
				{#each data.fansites as site (site.url)}
					<li>
						<a href={site.url} target="_blank" rel="noopener noreferrer" class="hb-condensed">{site.name}</a>
						{#if site.description}<p>{site.description}</p>{/if}
					</li>
				{/each}
			</ul>
		{:else}
			<p class="hb-empty">{t()('There are no official fansites yet.')}</p>
		{/if}
	</article>

	<aside class="flex flex-col gap-6">
		<PlayingBox box="hotelWay" {hotel} />
		<PlayingBox box="safety" {hotel} />
	</aside>
</div>
