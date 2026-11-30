<script lang="ts">
	import { page as current } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	/** "Newer" and "Older" links between the pages of a list, keeping the other query parameters. */
	let { page, pages }: { page: number; pages: number } = $props();
	const t = useTranslator();
	const href = (to: number) => {
		const url = new URL(current.url.href);
		if (to <= 1) url.searchParams.delete('page');
		else url.searchParams.set('page', String(to));
		return `${url.pathname}${url.search}`;
	};
</script>

{#if pages > 1}
	<nav class="hb-pager hb-condensed" aria-label={t()('Pages')}>
		{#if page > 1}<a href={href(page - 1)} rel="prev">&lsaquo; {t()('Newer')}</a>{:else}<span></span>{/if}
		<span class="hb-pager-at">{page} / {pages}</span>
		{#if page < pages}<a href={href(page + 1)} rel="next">{t()('Older')} &rsaquo;</a>{:else}<span></span>{/if}
	</nav>
{/if}
