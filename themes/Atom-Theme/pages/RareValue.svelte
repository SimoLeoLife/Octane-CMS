<script lang="ts">
	import ContentCard from '#theme/components/ContentCard.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { RareValueData } from '#lib/theme.ts';

	let { data }: { data: RareValueData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{data.value.name} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12 md:col-span-4">
	<section class="flex flex-col items-center gap-2 rounded-lg bg-white p-6 text-center shadow-sm dark:bg-gray-800 dark:text-gray-200">
		<img src={data.value.icon} alt="" class="h-16" style="image-rendering: pixelated" />
		<h1 class="text-xl font-semibold">{data.value.name}</h1>
		{#if data.value.creditValue}<p>{t()('Credits')}: {data.value.creditValue}</p>{/if}
		{#if data.value.currencyValue}<p>{t()(data.value.currencyType.charAt(0).toUpperCase() + data.value.currencyType.slice(1))}: {data.value.currencyValue}</p>{/if}
		<a href="/values" class="text-sm hover:underline">&laquo; {t()('All values')}</a>
	</section>
</div>

<div class="col-span-12 md:col-span-8">
	<ContentCard icon="friends-icon" title={t()('Who owns it')} subtitle={t()(':count players own this rare', { count: data.holders.length })}>
		<ul class="grid grid-cols-1 gap-2 sm:grid-cols-2">
			{#each data.holders as holder (holder.username)}
				<li class="flex items-center gap-2 rounded bg-gray-50 p-2 dark:bg-gray-900 dark:text-gray-200">
					<img src={`${data.site.avatarImager}${holder.look}&headonly=1&size=s`} alt="" class="h-8 w-8" />
					<a href={`/home/${encodeURIComponent(holder.username)}`} class="flex-1 truncate font-semibold hover:underline">{holder.username}</a>
					<span class="text-sm text-gray-500">x{holder.count}</span>
				</li>
			{:else}
				<li class="text-gray-500">{t()('Nobody owns this rare yet')}</li>
			{/each}
		</ul>
	</ContentCard>
</div>
