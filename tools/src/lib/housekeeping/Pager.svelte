<script lang="ts">
	import { page as current } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	/** Newer / older paging for long lists; keeps every other filter in the address. */
	let { page, more }: { page: number; more: boolean } = $props();
	const t = useTranslator();
	const href = (target: number) => {
		const url = new URL(current.url.href);
		url.searchParams.set('page', String(target));
		return `${url.pathname}${url.search}`;
	};
</script>

{#if page > 1 || more}
	<div class="hk-pager">
		{#if page > 1}<a href={href(page - 1)} class="hk-btn hk-btn-sm">&larr; {t()('Newer')}</a>{:else}<span></span>{/if}
		<span>{t()('Page :n', { n: page })}</span>
		{#if more}<a href={href(page + 1)} class="hk-btn hk-btn-sm">{t()('Older')} &rarr;</a>{:else}<span></span>{/if}
	</div>
{/if}
