<script lang="ts">
	import InlineText from '#lib/components/InlineText.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import { HELPLINES, HELPLINES_INTRO, PLAYING_BOXES, type BoxKey } from '#lib/playing.ts';

	/** One side box of the Playing pages; "helplines" lists the helplines per country. */
	let { box, hotel }: { box: BoxKey; hotel: string } = $props();
	const t = useTranslator();
</script>

<section class="hb-box">
	{#if box === 'helplines'}
		<h3 class="hb-condensed">{t()('Teen helplines')}</h3>
		<div class="hb-box-body hb-helplines">
			{#each HELPLINES_INTRO as line (line)}<p><InlineText text={t()(line, { hotel })} /></p>{/each}
			{#each HELPLINES as line (line.country)}
				<h4 class="hb-condensed">{line.country}</h4>
				<p><strong>{line.name}</strong><br />{line.phone} · <a href={line.site} target="_blank" rel="noopener noreferrer">{line.site.replace(/^https:\/\/(www\.)?/, '')}</a></p>
			{/each}
		</div>
	{:else}
		<h3 class="hb-condensed">{t()(PLAYING_BOXES[box].title, { hotel })}</h3>
		<p class="hb-box-body"><InlineText text={t()(PLAYING_BOXES[box].text, { hotel })} /></p>
	{/if}
</section>
