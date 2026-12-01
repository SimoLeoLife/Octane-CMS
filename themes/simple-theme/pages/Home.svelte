<script lang="ts">
	import Reception from '../components/reception/Reception.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { HomeData } from '#lib/theme.ts';

	/** The front page: the Octane client's login screen, with the latest articles as its hotel news. */
	let { data }: { data: HomeData } = $props();
	const translate = useTranslator();
	const t = $derived(translate());

	const news = $derived(
		data.articles.map((article: { id: number; title: string; summary: string; image: string | null; slug: string }) => ({
			id: article.id,
			title: article.title,
			body: article.summary,
			image: article.image ? `/storage/${article.image}` : null,
			linkText: t('Read more'),
			linkUrl: `/community/article/${encodeURIComponent(article.slug)}`
		}))
	);
</script>

<svelte:head><title>{data.site.hotelName}</title></svelte:head>

<Reception {data} {news} />
