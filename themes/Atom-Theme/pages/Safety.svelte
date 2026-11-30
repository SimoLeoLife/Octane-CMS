<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import { SAFETY_TIPS } from '#lib/safety.ts';
	import type { LayoutData } from '#lib/theme.ts';

	/** The safety tips (habbo-template has its own version with pictures). */
	let { data }: { data: LayoutData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Safety tips')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12 rounded-lg bg-white p-6 shadow-sm dark:bg-gray-900 dark:text-gray-200">
	<h1 class="mb-2 text-2xl font-semibold">{t()('Safety tips')}</h1>
	<p class="mb-6 text-gray-600 dark:text-gray-400">{t()('These are our top 7 tips for staying safe and secure on the internet!')}</p>
	<ol class="flex flex-col gap-5">
		{#each SAFETY_TIPS as tip (tip.title)}
			<li>
				<h2 class="font-semibold">{t()(tip.title, { hotel: data.site.hotelName })}</h2>
				<p class="text-gray-700 dark:text-gray-300">{t()(tip.text, { hotel: data.site.hotelName })}</p>
			</li>
		{/each}
	</ol>
</div>
