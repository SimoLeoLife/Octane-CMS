<script lang="ts">
	import ArticleCard from '#theme/components/ArticleCard.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { HomeData } from '#lib/theme.ts';

	let { data }: { data: HomeData } = $props();
	const t = useTranslator();
</script>

<svelte:head>
	<title>{t()('Welcome to the best hotel on the web!')} - {data.site.hotelName}</title>
</svelte:head>

<div class="col-span-12 space-y-14">
	<div class="flex w-full flex-col gap-y-4 overflow-hidden rounded-lg p-3">
		<div class="flex gap-x-2">
			<div class="hotel-icon relative flex max-h-[50px] min-h-[50px] max-w-[50px] min-w-[50px] items-center justify-center rounded-full"></div>
			<div class="flex flex-col">
				<p class="font-semibold text-black dark:text-gray-200">{t()('Latest news')}</p>
				<p class="dark:text-gray-500">{t()('Keep up to date with the latest hotel gossip.')}</p>
			</div>
		</div>

		<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
			{#each data.articles.slice(0, 4) as article (article.id)}
				<ArticleCard {article} imager={data.site.avatarImager} hotelName={data.site.hotelName} />
			{:else}
				<div class="flex h-[210px] items-center justify-center rounded bg-white p-4 text-center text-gray-500 shadow-sm dark:bg-gray-900">
					{t()('There is currently no articles')}
				</div>
			{/each}
		</div>
	</div>
</div>
