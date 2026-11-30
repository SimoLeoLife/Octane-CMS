<script lang="ts">
	import { page as current } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	let { page, pages }: { page: number; pages: number } = $props();
	const t = useTranslator();

	const href = (target: number) => {
		const url = new URL(current.url.href);
		url.searchParams.set('page', String(target));
		return `${url.pathname}${url.search}`;
	};
</script>

{#if pages > 1}
	<nav class="col-span-12 flex items-center justify-center gap-2" aria-label={t()('Pages')}>
		{#if page > 1}<a class="rounded bg-white px-3 py-1 font-semibold shadow-sm dark:bg-gray-800 dark:text-gray-200" href={href(page - 1)}>&laquo; {t()('Previous')}</a>{/if}
		<span class="text-sm text-gray-500">{page} / {pages}</span>
		{#if page < pages}<a class="rounded bg-white px-3 py-1 font-semibold shadow-sm dark:bg-gray-800 dark:text-gray-200" href={href(page + 1)}>{t()('Next')} &raquo;</a>{/if}
	</nav>
{/if}
