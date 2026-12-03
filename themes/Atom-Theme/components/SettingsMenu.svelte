<script lang="ts">
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';

	const t = useTranslator();
	const links = [
		['/user/settings/account', 'Account settings'],
		['/user/settings/password', 'Password'],
		['/user/settings/two-factor', 'Two factor'],
		['/user/settings/session-logs', 'Session logs']
	] as const;
</script>

<nav class="col-span-12 flex flex-col gap-1 rounded-lg bg-white p-2 shadow-sm md:col-span-3 dark:bg-gray-900" aria-label={t()('Settings')}>
	{#each links as [href, label] (href)}
		<a {href} aria-current={page.url.pathname === href ? 'page' : undefined} class={['rounded px-3 py-2 font-semibold dark:text-gray-200', page.url.pathname === href ? 'bg-[var(--atom-accent,#eeb425)] text-white' : 'hover:bg-gray-100 dark:hover:bg-gray-800']}>
			{t()(label)}
		</a>
	{/each}
</nav>
