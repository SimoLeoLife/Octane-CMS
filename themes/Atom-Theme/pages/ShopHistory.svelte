<script lang="ts">
	import { formatDateTime } from '#lib/datetime.ts';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ShopHistoryData } from '#lib/theme.ts';
	import { historyLabel } from '#lib/shopHistory.ts';

	/** What the player bought, was given, redeemed and topped up (habbo-template has its own version). */
	let { data }: { data: ShopHistoryData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('My history')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12">
	<ContentCard icon="currency-icon" title={t()('My history')} subtitle={data.balance ?? ''}>
		<ul class="divide-y divide-gray-200 dark:divide-gray-700 dark:text-gray-300">
			{#each data.history as entry, index (index)}
				<li class="flex flex-wrap gap-x-4 py-2">
					<span class="text-gray-500">{entry.at ? formatDateTime(new Date(entry.at), data.locale) : ''}</span>
					<span class="flex-1">{historyLabel(t(), entry)}</span>
					{#if entry.price}<span class="font-semibold">{entry.price}</span>{/if}
				</li>
			{:else}
				<li class="py-2">{t()('You have not bought anything yet.')}</li>
			{/each}
		</ul>
	</ContentCard>
</div>
