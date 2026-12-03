<script lang="ts">
	import { formatDateTime } from '#lib/datetime.ts';
	import Empty from '#lib/housekeeping/Empty.svelte';
	import Icon from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import Pager from '#lib/housekeeping/Pager.svelte';
	import Panel from '#lib/housekeeping/Panel.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
</script>

<PageHead title={t()('Command log')} subtitle={t()('Hotel commands used by ranks that have command logging on.')} />

<Panel title={t()('Commands')} flush>
	{#snippet actions()}
		<form method="GET" class="hk-toolbar" role="search">
			<label class="hk-search"><Icon name="search" /><input name="player" value={data.player} placeholder={t()('Player name')} aria-label={t()('Player name')} class="hk-input" /></label>
			<input name="command" value={data.command} placeholder={t()('Command')} aria-label={t()('Command')} class="hk-input max-w-40" />
			<button class="hk-btn hk-btn-primary">{t()('Filter')}</button>
		</form>
	{/snippet}
	{#if data.rows.length === 0}
		<Empty text={t()('No commands found.')} />
	{:else}
		<div class="hk-table-wrap">
			<table class="hk-table">
				<thead><tr><th>{t()('When')}</th><th>{t()('Player')}</th><th>{t()('Command')}</th><th>{t()('Details')}</th><th>{t()('Result')}</th></tr></thead>
				<tbody>
					{#each data.rows as row (row.id)}
						<tr>
							<td class="whitespace-nowrap">{formatDateTime(new Date(row.timestamp * 1000), data.locale)}</td>
							<td class="font-semibold">{row.username ?? '?'}</td>
							<td><span class="hk-badge hk-badge-blue hk-mono">{row.command}</span></td>
							<td class="hk-mono hk-muted max-w-md text-xs break-all">{row.params}</td>
							<td><span class={['hk-badge', row.succes === 'yes' ? 'hk-badge-green' : 'hk-badge-red']}>{row.succes === 'yes' ? t()('done') : t()('failed')}</span></td>
						</tr>
					{/each}
				</tbody>
			</table>
		</div>
	{/if}
	<Pager page={data.page} more={data.more} />
</Panel>
