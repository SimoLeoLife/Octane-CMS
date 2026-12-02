<script lang="ts">
	import '../css/hubbo-news.css';
	import { page as current } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ArticlesData } from '#lib/theme.ts';
	import { backgroundImage, formatDate } from '../components/prime';
	import { articleHref, displayTitle, NEWS_ARTWORK, newsImage, pageHref, pageWindow } from '../components/community-1';

	/**
	 * The Prime newsroom (community/articles.blade.php): the hero, the tag chips, the top story with two more beside it,
	 * search and filter in the sidebar and every article of the page below, with the page numbers.
	 */
	let { data }: { data: ArticlesData } = $props();

	const translate = useTranslator();
	const t = $derived(translate());
	const hotel = $derived(data.site.hotelName);
	const day = (iso: string | null) => formatDate(data.locale, iso);
	const featured = $derived(data.articles[0] ?? null);
	const side = $derived(data.articles.slice(1, 3));
	const pages = $derived(pageWindow(data.page, data.pages));
	const href = (target: number) => pageHref(current.url, target);
	const tagHref = (id: number | null) => {
		const params = new URLSearchParams();
		if (data.search) params.set('search', data.search);
		if (id !== null) params.set('tag', String(id));
		const query = params.toString();
		return `/community/articles${query ? `?${query}` : ''}`;
	};
	const submitOnChange = (event: Event) => (event.currentTarget as HTMLSelectElement).form?.requestSubmit();
</script>

<svelte:head><title>{t('News')} - {hotel}</title></svelte:head>

<div class="hp-news-bg"></div>
<div class="hp-news-wrap hp-news-stack hp-prime-page">
	<section class="hp-news-hero hp-news-card-shell">
		<div class="hp-news-hero__image" style:background-image={backgroundImage(NEWS_ARTWORK)}></div>
		<div class="hp-news-hero__content">
			<div class="hp-kicker">{t(':hotel Newsroom', { hotel })}</div>
			<h1>{t('News from the hotel')}</h1>
			<p>{t('Updates, events, community news and important announcements in one central place.')}</p>
		</div>
	</section>

	{#if data.tags.length}
		<nav class="hp-news-chips hp-news-card-shell" aria-label={t('News categories')}>
			<a href={tagHref(null)} class={['hp-news-chip', !data.tag && 'is-active']}>{t('All')}</a>
			{#each data.tags as tag (tag.id)}
				<a href={tagHref(tag.id)} class={['hp-news-chip', data.tag?.id === tag.id && 'is-active']}>{tag.name}</a>
			{/each}
		</nav>
	{/if}

	{#if featured}
		<section class="hp-news-feature-grid">
			<a class="hp-news-feature" href={articleHref(featured.slug)}>
				<div class="hp-news-feature__bg" style:background-image={backgroundImage(newsImage(featured.image))}></div>
				<div class="hp-news-feature__body">
					<span class="hp-label">{t('Top news')}</span>
					<h2>{displayTitle(featured.title)}</h2>
					<p>{featured.shortStory}</p>
					<div class="hp-meta">
						<span>▣ {day(featured.createdAt)}</span>
						<span>♟ {featured.author?.username ?? '[SYSTEM]'}</span>
						{#each featured.tags.slice(0, 2) as tag (tag.id)}<span>◆ {tag.name}</span>{/each}
					</div>
					<span class="hp-news-feature__cta">{t('Read more')}</span>
				</div>
			</a>
			<div class="hp-news-side">
				{#each side as article (article.id)}
					<a class="hp-news-side-card" href={articleHref(article.slug)}>
						<img src={newsImage(article.image)} alt={article.title} />
						<span>
							<small>{day(article.createdAt)}</small>
							<strong>{displayTitle(article.title)}</strong>
							<small>{article.author?.username ?? '[SYSTEM]'}</small>
						</span>
					</a>
				{/each}
			</div>
		</section>
	{/if}

	<section class="hp-news-main-grid">
		<aside class="hp-sidebar">
			<div class="hp-panel hp-panel-pad">
				<h3>{t('Search')}</h3>
				<form class="hp-search" action="/community/articles" method="GET" role="search">
					<input type="text" name="search" value={data.search} maxlength="100" placeholder={t('Search news...')} aria-label={t('Search news')} />
					{#if data.tag}<input type="hidden" name="tag" value={data.tag.id} />{/if}
					<button type="submit" aria-label={t('Search')}>
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4.2-4.2"></path></svg>
					</button>
				</form>
			</div>
			{#if data.tags.length}
				<div class="hp-panel hp-panel-pad">
					<h3>{t('Filter')}</h3>
					<form class="hp-filter-stack" action="/community/articles" method="GET">
						{#if data.search}<input type="hidden" name="search" value={data.search} />{/if}
						<select class="hp-select" name="tag" aria-label={t('Filter by category')} onchange={submitOnChange}>
							<option value="" selected={!data.tag}>{t('All categories')}</option>
							{#each data.tags as tag (tag.id)}<option value={tag.id} selected={data.tag?.id === tag.id}>{tag.name}</option>{/each}
						</select>
						<noscript><button type="submit" class="hp-all-btn">{t('Filter')}</button></noscript>
					</form>
				</div>
			{/if}
			{#if data.search || data.tag}
				<div class="hp-panel hp-panel-pad">
					<h3>{t('Your filter')}</h3>
					<div class="hp-list-sub">
						{#if data.search}{t('Search: :search', { search: data.search })}{/if}
						{#if data.search && data.tag}<br />{/if}
						{#if data.tag}{t('Category: :name', { name: data.tag.name })}{/if}
					</div>
					<a class="hp-all-btn" href="/community/articles">{t('View all news')}</a>
				</div>
			{/if}
		</aside>

		<div class="hp-panel hp-news-list">
			<h3>{t('Current')}</h3>
			<h2>{t('All news')}</h2>
			<div class="hp-list-sub">{t('Page :page of :pages', { page: data.page, pages: data.pages })}</div>
			<div class="hp-card-list">
				{#each data.articles as article (article.id)}
					<a class="hp-news-item" href={articleHref(article.slug)}>
						<div class="hp-news-img">
							<img src={newsImage(article.image)} alt={article.title} loading="lazy" />
							<span class="hp-label">{article.tags[0]?.name ?? t('Update')}</span>
						</div>
						<div>
							<h3>{displayTitle(article.title)}</h3>
							<p>{article.shortStory}</p>
							<div class="hp-item-meta">
								<span>{day(article.createdAt)}</span>
								<span>{article.author?.username ?? '[SYSTEM]'}</span>
							</div>
						</div>
					</a>
				{:else}
					<div class="hp-empty">{t('No news found at the moment.')}</div>
				{/each}
			</div>

			{#if data.pages > 1}
				<nav class="hp-news-pager" aria-label={t('News pages')}>
					{#if data.page <= 1}
						<span class="hp-news-pager__btn is-disabled" aria-disabled="true">←</span>
					{:else}
						<a class="hp-news-pager__btn" href={href(data.page - 1)} aria-label={t('Previous page')}>←</a>
					{/if}
					{#if pages[0] > 1}
						<a class="hp-news-pager__btn" href={href(1)}>1</a>
						{#if pages[0] > 2}<span class="hp-news-pager__ellipsis">…</span>{/if}
					{/if}
					{#each pages as number (number)}
						<a class={['hp-news-pager__btn', number === data.page && 'is-current']} href={href(number)} aria-current={number === data.page ? 'page' : undefined}>{number}</a>
					{/each}
					{#if pages[pages.length - 1] < data.pages}
						{#if pages[pages.length - 1] < data.pages - 1}<span class="hp-news-pager__ellipsis">…</span>{/if}
						<a class="hp-news-pager__btn" href={href(data.pages)}>{data.pages}</a>
					{/if}
					{#if data.page >= data.pages}
						<span class="hp-news-pager__btn is-disabled" aria-disabled="true">→</span>
					{:else}
						<a class="hp-news-pager__btn" href={href(data.page + 1)} aria-label={t('Next page')}>→</a>
					{/if}
					<span class="hp-news-pager__info">{t('Page :page of :pages', { page: data.page, pages: data.pages })}</span>
				</nav>
			{/if}
		</div>
	</section>
</div>
