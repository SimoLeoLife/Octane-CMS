<script lang="ts">
	import { formatDateTime } from '#lib/datetime.ts';
	import Empty from '#lib/housekeeping/Empty.svelte';
	import Icon from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import Panel from '#lib/housekeeping/Panel.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
	const tone: Record<string, string> = { completed: 'hk-badge-green', refunded: 'hk-badge-amber', failed: '', review: 'hk-badge-red' };
	const pageLink = (page: number) => `?status=${data.status}&player=${encodeURIComponent(data.player)}&page=${page}`;
</script>

<PageHead title={t()('Player payments')} subtitle={t()('Currency players sent each other from the game window.')} />

<div class="hk-alert hk-alert-info"><Icon name="info" /><span>{t()('"review": the hotel did not confirm a step; check both balances by hand.')}</span></div>

<Panel title={t()('Payments')} flush>
	{#snippet actions()}
		<form method="GET" class="hk-toolbar">
			<label class="hk-search"><Icon name="search" /><input name="player" value={data.player} placeholder={t()('Player name')} aria-label={t()('Player name')} class="hk-input" /></label>
			<select name="status" aria-label={t()('Status')} class="hk-input w-auto">
				<option value="">{t()('All')}</option>
				{#each data.statuses as status (status)}<option value={status} selected={data.status === status}>{t()(status)}</option>{/each}
			</select>
			<button class="hk-btn hk-btn-primary">{t()('Filter')}</button>
		</form>
	{/snippet}
	{#if data.payments.length === 0}
		<Empty text={t()('No payments found.')} />
	{:else}
		<div class="hk-table-wrap">
			<table class="hk-table">
				<thead><tr><th>{t()('When')}</th><th>{t()('From')}</th><th>{t()('To')}</th><th class="hk-num">{t()('Amount')}</th><th>{t()('Status')}</th><th>{t()('Note')}</th><th>IP</th></tr></thead>
				<tbody>
					{#each data.payments as payment (payment.id)}
						<tr>
							<td class="hk-top whitespace-nowrap">{formatDateTime(new Date(payment.created_at), data.locale)}</td>
							<td class="hk-top font-semibold">{payment.sender_username}</td>
							<td class="hk-top font-semibold">{payment.recipient_username}</td>
							<td class="hk-top hk-num whitespace-nowrap">{payment.amount.toLocaleString(data.locale)} <span class="hk-muted">{payment.currency}</span></td>
							<td class="hk-top"><span class={['hk-badge', tone[payment.status]]}>{t()(payment.status)}</span></td>
							<td class="hk-top hk-muted max-w-xs text-xs break-all">{payment.note ?? ''}</td>
							<td class="hk-top hk-mono">{payment.ip_address ?? ''}</td>
						</tr>
					{/each}
				</tbody>
			</table>
		</div>
	{/if}
	{#if data.page > 1 || data.payments.length === 50}
		<div class="hk-pager">
			{#if data.page > 1}<a href={pageLink(data.page - 1)} class="hk-btn hk-btn-sm">&larr; {t()('Newer')}</a>{:else}<span></span>{/if}
			<span>{t()('Page :n', { n: data.page })}</span>
			{#if data.payments.length === 50}<a href={pageLink(data.page + 1)} class="hk-btn hk-btn-sm">{t()('Older')} &rarr;</a>{:else}<span></span>{/if}
		</div>
	{/if}
</Panel>
