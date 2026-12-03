<script lang="ts">
	import { formatDay } from '#lib/datetime.ts';
	import { useTranslator } from '#lib/i18n.ts';
	import type { TicketsData } from '#lib/theme.ts';

	/** Every ticket for the staff, open ones first: a table on wide screens, a card per ticket on a phone. */
	let { data }: { data: TicketsData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Open tickets')} - {data.site.hotelName}</title></svelte:head>

<header class="hb-static hb-page-head">
	<h1 class="hb-condensed">{t()('Open tickets')}</h1>
	<p>{t()('Every ticket, open ones first')}</p>
</header>

<section class="hb-box col-span-12">
	<div class="hb-box-body hb-box-flow">
		<div class="hb-table-wrap">
			<table class="hb-table hb-tickets">
				<thead><tr><th scope="col">{t()('Title')}</th><th scope="col">{t()('Player')}</th><th scope="col">{t()('Category')}</th><th scope="col">{t()('Date')}</th></tr></thead>
				<tbody>
					{#each data.tickets as ticket (ticket.id)}
						<tr class={[!ticket.open && 'is-closed']}>
							<td class="hb-tickets-title">
								<span class={['hb-tickets-dot', ticket.open && 'is-open']} aria-hidden="true"></span>
								<a href={`/help-center/tickets/${ticket.id}`}>{ticket.title}</a>
								<span class="sr-only">({ticket.open ? t()('Open') : t()('Closed')})</span>
							</td>
							<td data-label={t()('Player')}>{ticket.username ?? '?'}</td>
							<td data-label={t()('Category')}>{ticket.category ?? ''}</td>
							<td data-label={t()('Date')}>{ticket.createdAt ? formatDay(new Date(ticket.createdAt), data.locale) : ''}</td>
						</tr>
					{:else}
						<tr><td colspan="4" class="hb-tickets-none">{t()('There are no tickets.')}</td></tr>
					{/each}
				</tbody>
			</table>
		</div>
	</div>
</section>

<style>
	.hb-tickets tr.is-closed td {
		opacity: 0.6;
	}

	.hb-tickets-title a {
		font-weight: 700;
		color: #fff;
		overflow-wrap: anywhere;
	}

	.hb-tickets-dot {
		display: inline-block;
		width: 10px;
		height: 10px;
		margin-right: 8px;
		border-radius: 50%;
		background: #8aa4b8;
	}

	.hb-tickets-dot.is-open {
		background: #5fd36c;
	}

	.hb-tickets-none {
		color: #9fc8ea;
	}

	@media (max-width: 639px) {
		.hb-tickets thead {
			position: absolute;
			width: 1px;
			height: 1px;
			overflow: hidden;
			clip: rect(0 0 0 0);
		}

		.hb-tickets,
		.hb-tickets tbody,
		.hb-tickets tr,
		.hb-tickets td {
			display: block;
		}

		.hb-tickets tr {
			padding: 10px 0;
			border-bottom: 1px solid rgb(255 255 255 / 0.12);
		}

		.hb-tickets td {
			padding: 2px 0;
			border: 0;
		}

		.hb-tickets td[data-label]::before {
			content: attr(data-label) ': ';
			font-size: 12px;
			text-transform: uppercase;
			color: #9fc8ea;
		}
	}
</style>
