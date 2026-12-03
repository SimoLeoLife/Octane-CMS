<script lang="ts">
	import ArticleCard from '#theme/components/ArticleCard.svelte';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import Pagination from '#theme/components/Pagination.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ArticlesData } from '#lib/theme.ts';

	let { data }: { data: ArticlesData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Articles')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12">
	<ContentCard icon="article-icon" title={t()('Articles')} subtitle={t()('Keep up to date with the latest hotel gossip.')}>
		<form method="GET" class="flex gap-2">
			<input name="search" value={data.search} placeholder={t()('Search articles')} aria-label={t()('Search articles')} class="w-full rounded border-4 border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" />
			{#if data.tag}<input type="hidden" name="tag" value={data.tag.id} />{/if}
			<button class="rounded bg-[var(--atom-accent,#eeb425)] px-4 font-semibold text-white">{t()('Search')}</button>
		</form>
		{#if data.tags.length}
			<nav class="flex flex-wrap gap-2" aria-label={t()('Tags')}>
				<a href="/community/articles" class={['rounded px-2 py-0.5 text-sm', !data.tag ? 'bg-[var(--atom-accent,#eeb425)] text-white' : 'border dark:border-gray-700 dark:text-gray-300']}>{t()('All')}</a>
				{#each data.tags as tag (tag.id)}
					<a href={`/community/articles?tag=${tag.id}`} class={['rounded px-2 py-0.5 text-sm text-white', data.tag?.id === tag.id && 'ring-2 ring-[var(--atom-accent,#eeb425)] ring-offset-1']} style:background-color={tag.color}>{tag.name}</a>
				{/each}
			</nav>
		{/if}
		<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
			{#each data.articles as article (article.id)}
				<ArticleCard {article} imager={data.site.avatarImager} hotelName={data.site.hotelName} />
			{:else}
				<p class="dark:text-gray-400">{t()('There is currently no articles')}</p>
			{/each}
		</div>
	</ContentCard>
</div>

<Pagination page={data.page} pages={data.pages} />
