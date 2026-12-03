<script lang="ts">
	import { formatDay } from '#lib/datetime.ts';
	import Empty from '#lib/housekeeping/Empty.svelte';
	import Icon, { type IconName } from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import Panel from '#lib/housekeeping/Panel.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
	const number = (value: number) => value.toLocaleString(data.locale);
	const stats: [label: string, value: number, icon: IconName][] = $derived([
		['Players', data.stats.players, 'users'],
		['Online now', data.stats.online, 'online'],
		['New today', data.stats.newPlayers, 'plus'],
		['News articles', data.stats.articles, 'articles']
	]);
	const ago = (iso: string) => {
		const minutes = Math.round((Date.now() - new Date(iso).getTime()) / 60_000);
		if (minutes < 1) return t()('just now');
		if (minutes < 60) return t()(':n min ago', { n: minutes });
		if (minutes < 60 * 24) return t()(':n h ago', { n: Math.round(minutes / 60) });
		return formatDay(new Date(iso), data.locale);
	};
	const quick: [section: string, label: string, href: string, icon: IconName][] = [
		['articles', 'Write an article', '/housekeeping/articles/new', 'articles'],
		['users', 'Find a player', '/housekeeping/users', 'search'],
		['settings', 'Website settings', '/housekeeping/settings', 'settings'],
		['shop', 'Shop', '/housekeeping/shop', 'shop']
	];
</script>

<PageHead title={t()('Welcome back, :name', { name: data.user?.username ?? '' })} subtitle={t()('Here is what is happening in :hotel.', { hotel: data.site.hotelName })} />

<div class="hk-stats">
	{#each stats as [label, value, icon] (label)}
		<div class="hk-stat">
			<span class="hk-stat-icon"><Icon name={icon} /></span>
			<div><p class="hk-stat-label">{t()(label)}</p><p class="hk-stat-value">{number(value)}</p></div>
		</div>
	{/each}
</div>

<div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
	<div class="xl:col-span-2">
		{#if data.recent}
			<Panel title={t()('Latest housekeeping changes')} flush>
				{#snippet actions()}<a href="/housekeeping/audit" class="hk-link text-sm">{t()('View all')}</a>{/snippet}
				{#if data.recent.length === 0}
					<Empty text={t()('Nothing changed yet.')} />
				{:else}
					<ul class="hk-feed">
						{#each data.recent as entry, index (index)}
							<li>
								<span class="hk-feed-dot"></span>
								<span class="flex min-w-0 flex-wrap items-center gap-x-2"><strong>{entry.username}</strong><span class="hk-mono">{entry.action}</span>{#if entry.target}<span class="hk-muted">{entry.target}</span>{/if}</span>
								<span class="hk-feed-time">{ago(entry.created_at)}</span>
							</li>
						{/each}
					</ul>
				{/if}
			</Panel>
		{/if}

		<div class="hk-tiles">
			{#each quick.filter(([section]) => data.sections.includes(section as never)) as [, label, href, icon] (href)}
				<a {href} class="hk-tile"><Icon name={icon} />{t()(label)}<span class="hk-tile-arrow"><Icon name="chevron" class="h-4 w-4" /></span></a>
			{/each}
		</div>
	</div>

	<div>
		<Panel title={t()('Needs your attention')} flush>
			{#if data.attention.length === 0}
				<Empty text={t()('Nothing to do for you here.')} />
			{:else}
				<ul class="hk-feed">
					{#each data.attention as item (item.key)}
						<li>
							<a href={item.href} class="flex w-full items-center gap-3 no-underline">
								<span>{t()(item.label)}</span>
								<span class={['hk-badge ml-auto', item.count > 0 ? 'hk-badge-amber' : 'hk-badge-green']}>{item.count > 0 ? number(item.count) : t()('All clear')}</span>
							</a>
						</li>
					{/each}
				</ul>
			{/if}
		</Panel>
	</div>
</div>
