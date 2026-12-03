<script lang="ts">
	import { formatClock, intlOptions } from '#lib/datetime.ts';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import { eventCategory } from '#lib/events.ts';
	import type { EventsData } from '#lib/theme.ts';

	/**
	 * The event calendar (housekeeping: Community → Events): the events of a month with "Enter room", what is next,
	 * and the campaign calendar running in the game with the days this player opened. Text takes the card's colour.
	 */
	let { data }: { data: EventsData } = $props();
	const translate = useTranslator();
	const t = $derived(translate());

	// Written-out dates in the visitor's language; times in the hotel's time format (Website settings).
	const date = (iso: string, options: Intl.DateTimeFormatOptions) => new Intl.DateTimeFormat(data.locale, intlOptions(options)).format(new Date(iso));
	const time = (iso: string) => formatClock(iso, data.locale);
	const monthTitle = $derived(new Intl.DateTimeFormat(data.locale, { month: 'long', year: 'numeric' }).format(new Date(data.month.year, data.month.month - 1, 1)));
</script>

<svelte:head><title>{t('Event calendar')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12 flex flex-col gap-4 lg:col-span-8">
	<ContentCard icon="chat-icon" title={t('Event calendar')} subtitle={monthTitle}>
		<nav class="flex items-center justify-between text-sm font-semibold" aria-label={t('Event calendar')}>
			<a href={`/community/events?month=${data.month.previous}`} class="!text-inherit">← {t('Previous month')}</a>
			<a href={`/community/events?month=${data.month.next}`} class="!text-inherit">{t('Next month')} →</a>
		</nav>
		<ul class="flex flex-col gap-2">
			{#each data.events as event (event.id)}
				{@const kind = eventCategory(event.category, t)}
				<li id={`event-${event.id}`} class="flex flex-wrap items-center gap-3 rounded border border-current/20 p-3" style:border-left={`4px solid ${kind.color}`}>
					{#if event.image}<img src={event.image} alt="" class="h-16 w-24 rounded object-cover" />{/if}
					<span class="min-w-0 flex-1">
						<span class="text-xs font-semibold uppercase opacity-70">{kind.icon} {kind.label}</span>
						<strong class="block">{event.title}</strong>
						<span class="block text-sm opacity-85">
							{date(event.startsAt, { weekday: 'long', day: 'numeric', month: 'long' })} · {time(event.startsAt)}{#if event.endsAt}{' – '}{time(event.endsAt)}{/if}{#if event.host} · {t('Hosted by :name', { name: event.host })}{/if}
						</span>
						{#if event.description}<span class="mt-1 block text-sm opacity-85">{event.description}</span>{/if}
					</span>
					{#if event.roomId}<a href={`/game/nitro?room=${event.roomId}`} target="hotel-client" class="rounded bg-[#eeb425] px-3 py-2 text-sm font-semibold !text-gray-900">{t('Enter room')}</a>{/if}
				</li>
			{:else}
				<li class="opacity-85">{t('No events planned this month')}</li>
			{/each}
		</ul>
	</ContentCard>
</div>

<div class="col-span-12 flex flex-col gap-4 lg:col-span-4">
	<ContentCard icon="chat-icon" title={t('Coming up')}>
		<ul class="flex flex-col gap-2">
			{#each data.upcoming as event (event.id)}
				<li>
					<a href={`/community/events?month=${event.startsAt.slice(0, 7)}#event-${event.id}`} class="block !text-inherit">
						<span class="text-xs opacity-70">{date(event.startsAt, { day: 'numeric', month: 'short' })} · {time(event.startsAt)}</span>
						<strong class="block">{event.title}</strong>
					</a>
				</li>
			{:else}
				<li class="opacity-85">{t('No events planned yet.')}</li>
			{/each}
		</ul>
	</ContentCard>

	{#if data.campaign}
		{@const campaign = data.campaign}
		<ContentCard icon="chat-icon" title={t('Calendar in the hotel')} subtitle={campaign.name}>
			{#if campaign.image}<img src={campaign.image} alt="" class="rounded" />{/if}
			<p class="text-sm opacity-85">{t('Open a door every day in the hotel for a gift. Day :day of :days.', { day: campaign.today, days: campaign.days })}</p>
			<div class="grid grid-cols-7 gap-1">
				{#each Array.from({ length: campaign.days }, (_, index) => index + 1) as day (day)}
					<span
						class={['grid h-8 place-items-center rounded border text-xs font-semibold', campaign.opened.includes(day) ? 'border-[#eeb425] bg-[#eeb425] text-gray-900' : 'border-current/25', day > campaign.today && 'opacity-40', day === campaign.today && 'ring-2 ring-[#eeb425]']}
						>{campaign.opened.includes(day) ? '✓' : day}</span
					>
				{/each}
			</div>
		</ContentCard>
	{/if}
</div>
