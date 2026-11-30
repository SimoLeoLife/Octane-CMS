<script lang="ts">
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	/** The Me page's tab row (What's new / My Home / Settings) on every settings page, with Settings marked. */
	const t = useTranslator();
	const username = $derived((page.data as { user?: { username: string } | null }).user?.username ?? '');
</script>

<nav class="hb-tabs hb-condensed col-span-12" aria-label={t()('Home')}>
	<a href="/user/me">{t()("What's new")}</a>
	{#if username}<a href={`/home/${encodeURIComponent(username)}`}>{t()('My Home')}</a>{/if}
	<a href="/user/settings/account" aria-current="page">{t()('Settings')}</a>
</nav>
