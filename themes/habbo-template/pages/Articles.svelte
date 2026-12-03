<script lang="ts">
	import { formatDate } from '#lib/datetime.ts';
	import Pager from '#theme/components/Pager.svelte';
	import PlayingBox from '#theme/components/PlayingBox.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ArticlesData } from '#lib/theme.ts';

	/** The news list: one row per article (picture, title, date and tags, summary), the tag filter and the safety box beside it. */
	let { data }: { data: ArticlesData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
	const href = (slug: string) => `/community/article/${encodeURIComponent(slug)}`;
	const image = (file: string) => (file ? `url(${JSON.stringify(`/storage/${file}`)})` : undefined);
	const day = (iso: string | null) => (iso ? formatDate(new Date(iso), data.locale, { year: 'numeric', month: 'short', day: 'numeric' }) : '');
</script>

<svelte:head><title>{data.tag ? data.tag.name : t()('News')} - {hotel}</title></svelte:head>

<div class="hb-home hb-home-flat">
	<section class="min-w-0">
		<h1 class="hb-title hb-condensed mb-5">{data.tag ? data.tag.name : data.search ? t()('Search results') : t()('All news')}</h1>
		<ul class="hb-news-list">
			{#each data.articles as article (article.id)}
				<li class="hb-card">
					<a href={href(article.slug)} class="hb-card-thumb" style:background-image={image(article.image)} aria-label={article.title}></a>
					<div class="min-w-0">
						<h3 class="hb-condensed"><a href={href(article.slug)}>{article.title}</a></h3>
						<p class="hb-meta">
							{day(article.createdAt)}{#if article.tags.length}<span>&nbsp;|&nbsp;</span>{#each article.tags as tag, index (tag.id)}<a href={`/community/articles?tag=${tag.id}`}><b>{tag.name}</b></a>{index < article.tags.length - 1 ? ', ' : ''}{/each}{/if}
						</p>
						{#if article.shortStory}<p class="hb-summary line-clamp-4">{article.shortStory}</p>{/if}
					</div>
				</li>
			{:else}
				<li class="hb-empty">{t()('There is currently no articles')}</li>
			{/each}
		</ul>
		<Pager page={data.page} pages={data.pages} />
	</section>

	<aside class="flex flex-col gap-6">
		<section class="hb-box">
			<h3 class="hb-condensed">{t()('Show me news about:')}</h3>
			<ul class="hb-box-body hb-topics">
				<li><a href="/community/articles" aria-current={!data.tag && !data.search ? 'page' : undefined}>{t()('Everything')}</a></li>
				{#each data.tags as tag (tag.id)}
					<li><a href={`/community/articles?tag=${tag.id}`} aria-current={data.tag?.id === tag.id ? 'page' : undefined}>{tag.name}</a></li>
				{/each}
			</ul>
			<form method="GET" class="hb-box-body hb-news-search">
				<input name="search" value={data.search} placeholder={t()('Search articles')} aria-label={t()('Search articles')} />
				{#if data.tag}<input type="hidden" name="tag" value={data.tag.id} />{/if}
				<button class="hb-btn hb-btn-blue">{t()('Search')}</button>
			</form>
		</section>
		<PlayingBox box="safety" {hotel} />
	</aside>
</div>
