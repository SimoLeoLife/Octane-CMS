<script lang="ts">
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';
	import { PLAYING_TABS } from '#lib/playing.ts';

	/** The tabs of the Playing section (what is, how to play, hotel way, safety, help). */
	let { hotel }: { hotel: string } = $props();
	const t = useTranslator();
</script>

<nav class="hb-tabs hb-condensed col-span-12" aria-label={t()('Playing :hotel', { hotel })}>
	{#each PLAYING_TABS as tab (tab.href)}
		<a href={tab.href} aria-current={page.url.pathname === tab.href ? 'page' : undefined}>{t()(tab.label, { hotel })}</a>
	{/each}
</nav>
