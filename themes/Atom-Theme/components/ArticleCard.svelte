<script lang="ts">
	import type { ArticleCard } from '#lib/server/articles.ts';

	let { article, imager, hotelName }: { article: ArticleCard; imager: string; hotelName: string } = $props();
	let hover = $state(false);
</script>

<div
	role="group"
	class="relative h-[210px] w-full overflow-hidden rounded bg-white shadow-sm transition duration-200 ease-in-out hover:scale-[101%] dark:bg-gray-900"
	onmouseenter={() => (hover = true)}
	onmouseleave={() => (hover = false)}
>
	<a href={`/community/article/${encodeURIComponent(article.slug)}`}>
		<div class={['article-image', hover && 'article-image-slide']} style:background={`url(${JSON.stringify(`/storage/${article.image}`)})`}></div>
		<div class="mt-4 px-4">
			<p class="truncate text-lg font-semibold dark:text-gray-200">{article.title}</p>
			{#if article.tags?.length}
				<div class="mt-1 flex gap-1 overflow-hidden">
					{#each article.tags.slice(0, 3) as tag (tag.id)}<span class="truncate rounded px-1.5 text-xs text-white" style:background-color={tag.color}>{tag.name}</span>{/each}
				</div>
			{/if}
			<div class="flex items-center gap-x-2">
				<div class="mt-3 flex h-10 w-10 items-center justify-center overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
					<img src={`${imager}${article.author?.look ?? ''}&headonly=1`} alt="" />
				</div>
				<p class="mt-4 font-semibold dark:text-gray-400">{article.author?.username ?? hotelName}</p>
			</div>
		</div>
	</a>
</div>
