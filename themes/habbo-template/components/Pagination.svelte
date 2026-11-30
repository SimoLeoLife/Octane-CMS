<script lang="ts">
	import { page as current } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	/** Newer / page x of y / older, as the news pager. */
	let { page, pages }: { page: number; pages: number } = $props();
	const t = useTranslator();

	const href = (target: number) => {
		const url = new URL(current.url.href);
		url.searchParams.set('page', String(target));
		return `${url.pathname}${url.search}`;
	};
</script>

{#if pages > 1}
	<nav class="hb-pager hb-condensed col-span-12" aria-label={t()('Pages')}>
		<span>{#if page > 1}<a href={href(page - 1)}>&laquo; {t()('Previous')}</a>{/if}</span>
		<span class="hb-pager-at">{page} / {pages}</span>
		<span>{#if page < pages}<a href={href(page + 1)}>{t()('Next')} &raquo;</a>{/if}</span>
	</nav>
{/if}
