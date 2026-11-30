<script lang="ts">
	import Empty from '#lib/housekeeping/Empty.svelte';
	import Icon from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import Panel from '#lib/housekeeping/Panel.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
</script>

<PageHead title={t()('Players')} subtitle={t()('Find a player by name, mail, id or IP address.')} />

<Panel title={data.query ? t()('Results for ":search"', { search: data.query }) : t()('Newest players')} flush>
	{#snippet actions()}
		<form method="GET" class="hk-toolbar" role="search">
			<label class="hk-search"><Icon name="search" /><input name="q" value={data.query} placeholder={t()('Name, mail, id or IP address')} aria-label={t()('Search players')} class="hk-input" /></label>
			<button class="hk-btn hk-btn-primary">{t()('Search')}</button>
		</form>
	{/snippet}
	{#if data.users.length === 0}
		<Empty text={t()('No players found.')} />
	{:else}
		<div class="hk-table-wrap">
			<table class="hk-table">
				<thead><tr><th>{t()('Player')}</th><th>{t()('Mail')}</th><th class="hk-num">{t()('Rank')}</th><th>{t()('IP address')}</th><th class="hk-actions"></th></tr></thead>
				<tbody>
					{#each data.users as user (user.id)}
						<tr>
							<td>
								<a class="hk-row-link inline-flex items-center gap-2" href={`/housekeeping/users/${user.id}`}>{user.username}{#if user.online}<span class="hk-online" title={t()('Online')}></span>{/if}</a>
								<span class="hk-muted ml-1 text-xs">#{user.id}</span>
							</td>
							<td class="hk-muted">{user.mail ?? '–'}</td>
							<td class="hk-num">{user.rank}</td>
							<td class="hk-mono">{user.ip_current}</td>
							<td class="hk-actions"><a href={`/housekeeping/users/${user.id}`} class="hk-btn hk-btn-ghost hk-btn-sm">{t()('Open')}</a></td>
						</tr>
					{/each}
				</tbody>
			</table>
		</div>
	{/if}
</Panel>
