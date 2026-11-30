<script lang="ts">
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	/** The settings pages as a hotel box with a row per page; the open one is marked. */
	const t = useTranslator();
	const links = [
		['/user/settings/account', 'Account settings'],
		['/user/settings/password', 'Password'],
		['/user/settings/two-factor', 'Two factor'],
		['/user/settings/session-logs', 'Session logs']
	] as const;
</script>

<nav class="hb-box hb-side-menu col-span-12 md:col-span-3" aria-label={t()('Settings')}>
	<h3 class="hb-condensed">{t()('Settings')}</h3>
	{#each links as [href, label] (href)}
		<a {href} aria-current={page.url.pathname === href ? 'page' : undefined}>{t()(label)}</a>
	{/each}
</nav>
