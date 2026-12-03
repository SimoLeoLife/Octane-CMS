<script lang="ts">
	import { formatDay } from '#lib/datetime.ts';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import Pagination from '#theme/components/Pagination.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PhotosData } from '#lib/theme.ts';

	let { data }: { data: PhotosData } = $props();
	const t = useTranslator();
	let open = $state<string | null>(null);
</script>

<svelte:head><title>{t()('Photos')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12">
	<ContentCard icon="camera-icon" title={t()('Photos')} subtitle={t()('Have a look at some of the great moments captured by users around the hotel.')}>
		<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
			{#each data.photos as photo (photo.id)}
				<figure class="overflow-hidden rounded bg-gray-50 shadow-sm dark:bg-gray-900">
					<button type="button" class="block w-full" onclick={() => (open = photo.url)} aria-label={t()('Open photo')}>
						<img src={photo.url} alt="" loading="lazy" class="h-48 w-full object-cover" />
					</button>
					<figcaption class="flex items-center gap-2 p-2 text-sm dark:text-gray-300">
						<img src={`${data.site.avatarImager}${photo.author?.look ?? ''}&headonly=1&size=s`} alt="" class="h-8 w-8" />
						<a href={`/home/${encodeURIComponent(photo.author?.username ?? '')}`} class="font-semibold hover:underline">{photo.author?.username ?? '?'}</a>
						<span class="ml-auto text-gray-500">{formatDay(new Date(photo.takenAt * 1000), data.locale)}</span>
					</figcaption>
				</figure>
			{:else}
				<p class="dark:text-gray-400">{t()('There is currently no photos')}</p>
			{/each}
		</div>
	</ContentCard>
</div>

<Pagination page={data.page} pages={data.pages} />

{#if open}
	<button type="button" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" onclick={() => (open = null)} aria-label={t()('Close')}>
		<img src={open} alt="" class="max-h-full max-w-full" />
	</button>
{/if}
