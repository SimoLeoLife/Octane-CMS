<script lang="ts">
	import { formatDay } from '#lib/datetime.ts';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { TicketsData } from '#lib/theme.ts';

	let { data }: { data: TicketsData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Open tickets')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12">
	<ContentCard icon="chat-icon" title={t()('Open tickets')} subtitle={t()('Every ticket, open ones first')}>
		<table class="w-full text-left text-sm dark:text-gray-200">
			<thead class="text-gray-500"><tr><th class="py-2">{t()('Title')}</th><th>{t()('Player')}</th><th>{t()('Category')}</th><th>{t()('Date')}</th></tr></thead>
			<tbody>
				{#each data.tickets as ticket (ticket.id)}
					<tr class={['border-t dark:border-gray-700', !ticket.open && 'opacity-60']}>
						<td class="py-2"><span class={['mr-2 inline-block h-2 w-2 rounded-full', ticket.open ? 'bg-green-500' : 'bg-gray-400']}></span><a href={`/help-center/tickets/${ticket.id}`} class="font-semibold hover:underline">{ticket.title}</a></td>
						<td>{ticket.username ?? '?'}</td>
						<td>{ticket.category ?? ''}</td>
						<td>{ticket.createdAt ? formatDay(new Date(ticket.createdAt), data.locale) : ''}</td>
					</tr>
				{:else}
					<tr><td colspan="4" class="py-2 text-gray-500">{t()('There are no tickets.')}</td></tr>
				{/each}
			</tbody>
		</table>
	</ContentCard>
</div>
