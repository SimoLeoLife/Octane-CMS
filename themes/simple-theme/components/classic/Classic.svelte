<script lang="ts">
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';
	import type { LayoutData } from '#lib/theme.ts';
	import type { Snippet } from 'svelte';
	import '../../classic.css';

	/**
	 * simple-theme's news pages in the style of a hotel website from around 2010: a sky blue header with the logo and
	 * the players online, a row of tabs, white boxes with coloured title bars in two columns, and a small grey footer.
	 */
	let { data, children }: { data: LayoutData; children: Snippet } = $props();
	const t = useTranslator();

	const tabs = $derived([
		{ href: '/', label: t()('Home'), active: false },
		{ href: '/community/articles', label: t()('News'), active: page.url.pathname.startsWith('/community/article') }
	]);
</script>

<div class="classic-site">
	<header class="classic-header">
		<div class="classic-wrap classic-header-inner">
			<a href="/" class="classic-logo" aria-label={data.site.hotelName}>
				{#if data.site.logo}<img src={data.site.logo} alt={data.site.hotelName} />{:else}<span>{data.site.hotelName}</span>{/if}
			</a>
			<div class="classic-header-side">
				<p class="classic-online">{t()(':count online', { count: data.online })}</p>
				{#if data.user}
					<!-- A full page load: the game page is plain HTML with its own scripts. -->
					<a href="/game/nitro" data-sveltekit-reload class="classic-enter">{t()('Enter the hotel')} &raquo;</a>
				{:else}
					<div class="classic-guest">
						<a href="/" class="classic-button classic-button-blue">{t()('Log in')}</a>
						<a href="/register" class="classic-button classic-button-green">{t()('Join now')}</a>
					</div>
				{/if}
			</div>
		</div>
		<nav class="classic-wrap classic-tabs" aria-label={t()('News')}>
			{#each tabs as tab (tab.href)}
				<a href={tab.href} class={['classic-tab', tab.active && 'is-active']} aria-current={tab.active ? 'page' : undefined}>{tab.label}</a>
			{/each}
		</nav>
	</header>

	<main class="classic-wrap classic-main">
		{@render children()}
	</main>

	<footer class="classic-wrap classic-footer">
		<p>&copy; {new Date().getFullYear()} {data.site.hotelName}</p>
	</footer>
</div>
