<script lang="ts">
	import { formatClock } from '#lib/datetime.ts';
	import { eventCategory } from '#lib/events.ts';
	import type { EventsData } from '#lib/theme.ts';

	type HotelEvent = EventsData['events'][number];

	/**
	 * A month in the classic Habbo look: chunky tiles with a bevel, a point for every event on its day (in the colour
	 * of its kind; an event over several days gets a point on each), a speech bubble with the day's events on hover,
	 * and today in yellow. Choosing a day sets `selected` (a "YYYY-MM-DD" key, or null to show the whole month).
	 * It brings its own colours, so it looks the same in every theme that uses it.
	 */
	let {
		year,
		month,
		events,
		locale,
		previous,
		next,
		t,
		selected = $bindable(null)
	}: {
		year: number;
		month: number;
		events: HotelEvent[];
		locale: string;
		previous: string;
		next: string;
		t: (text: string, values?: Record<string, string | number>) => string;
		selected?: string | null;
	} = $props();

	const pad = (n: number) => String(n).padStart(2, '0');
	const keyOf = (day: Date) => `${day.getFullYear()}-${pad(day.getMonth() + 1)}-${pad(day.getDate())}`;
	const title = $derived(new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' }).format(new Date(year, month - 1, 1)));
	const weekdays = $derived(Array.from({ length: 7 }, (_, index) => new Intl.DateTimeFormat(locale, { weekday: 'short' }).format(new Date(2024, 0, 1 + index))));

	/** The days each event runs on (an event without an end only on its first day; at most 31 days). */
	const byDay = $derived.by(() => {
		const map = new Map<string, HotelEvent[]>();
		for (const event of events) {
			const start = new Date(event.startsAt);
			const end = event.endsAt ? new Date(event.endsAt) : start;
			const day = new Date(start.getFullYear(), start.getMonth(), start.getDate());
			for (let count = 0; count < 31 && day <= end; count++) {
				map.set(keyOf(day), [...(map.get(keyOf(day)) ?? []), event]);
				day.setDate(day.getDate() + 1);
			}
		}
		return map;
	});

	/** The month as whole weeks, Monday first. */
	const days = $derived.by(() => {
		const first = new Date(year, month - 1, 1);
		const offset = (first.getDay() + 6) % 7;
		const total = Math.ceil((offset + new Date(year, month, 0).getDate()) / 7) * 7;
		const today = keyOf(new Date());
		return Array.from({ length: total }, (_, index) => {
			const day = new Date(year, month - 1, 1 - offset + index);
			const key = keyOf(day);
			return { day, key, inMonth: day.getMonth() === month - 1, today: key === today, events: byDay.get(key) ?? [] };
		});
	});

	/** The kinds of event this month, for the legend. */
	const kinds = $derived([...new Map(events.map((event) => [event.category, eventCategory(event.category, t)])).values()]);

	const choose = (key: string) => (selected = selected === key ? null : key);
</script>

<div class="hcal">
	<div class="hcal-head">
		<a class="hcal-arrow" href={`/community/events?month=${previous}`} aria-label={t('Previous month')} data-sveltekit-noscroll>◀</a>
		<h3>{title}</h3>
		<a class="hcal-arrow" href={`/community/events?month=${next}`} aria-label={t('Next month')} data-sveltekit-noscroll>▶</a>
	</div>

	<div class="hcal-grid" role="grid" aria-label={title}>
		{#each weekdays as weekday (weekday)}<span class="hcal-weekday" role="columnheader">{weekday}</span>{/each}
		{#each days as cell (cell.key)}
			{#if cell.inMonth && cell.events.length}
				<button
					type="button"
					class={['hcal-day', 'has-events', cell.today && 'is-today', selected === cell.key && 'is-selected']}
					aria-pressed={selected === cell.key}
					aria-label={`${cell.day.getDate()} – ${cell.events.map((event) => event.title).join(', ')}`}
					onclick={() => choose(cell.key)}
				>
					<b>{cell.day.getDate()}</b>
					<span class="hcal-points">
						{#each cell.events.slice(0, 3) as event (event.id)}<i style:--point={eventCategory(event.category, t).color}></i>{/each}
						{#if cell.events.length > 3}<small>+{cell.events.length - 3}</small>{/if}
					</span>
					<span class="hcal-bubble" aria-hidden="true">
						{#each cell.events.slice(0, 4) as event (event.id)}
							<span><i style:--point={eventCategory(event.category, t).color}></i>{formatClock(event.startsAt, locale)} {event.title}</span>
						{/each}
						{#if cell.events.length > 4}<span>+{cell.events.length - 4}</span>{/if}
					</span>
				</button>
			{:else}
				<span class={['hcal-day', !cell.inMonth && 'is-outside', cell.today && 'is-today']}><b>{cell.day.getDate()}</b></span>
			{/if}
		{/each}
	</div>

	{#if kinds.length}
		<div class="hcal-legend">
			{#each kinds as kind (kind.label)}<span><i style:--point={kind.color}></i>{kind.label}</span>{/each}
		</div>
	{/if}
</div>

<style>
	.hcal {
		--hcal-ink: #1d1d1d;
		--hcal-tile: #f3f1ea;
		--hcal-tile-dark: #c9c5b6;
		--hcal-head: #3c8ecb;
		--hcal-head-dark: #1f5f8f;
		--hcal-yellow: #ffcc2e;
		color: var(--hcal-ink);
		background: #e6e3d8;
		border: 2px solid var(--hcal-ink);
		border-radius: 8px;
		box-shadow: 0 3px 0 rgba(0, 0, 0, 0.35);
		overflow: visible;
		font-family: inherit;
	}
	.hcal-head {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 8px;
		padding: 8px 10px;
		background: linear-gradient(var(--hcal-head), var(--hcal-head-dark));
		border-bottom: 2px solid var(--hcal-ink);
		border-radius: 6px 6px 0 0;
		color: #fff;
	}
	.hcal-head h3 {
		margin: 0;
		padding: 0;
		background: none;
		border: 0;
		box-shadow: none;
		color: #fff;
		font-size: 16px;
		font-weight: 800;
		text-transform: capitalize;
		text-shadow: 0 2px 0 rgba(0, 0, 0, 0.45);
	}
	.hcal-arrow {
		display: grid;
		place-items: center;
		width: 30px;
		height: 28px;
		font-size: 12px;
		color: #fff !important;
		text-decoration: none;
		background: linear-gradient(#57b947, #3a8f2e);
		border: 2px solid var(--hcal-ink);
		border-radius: 6px;
		box-shadow:
			inset 0 2px 0 rgba(255, 255, 255, 0.35),
			0 2px 0 rgba(0, 0, 0, 0.4);
		text-shadow: 0 1px 0 rgba(0, 0, 0, 0.5);
	}
	.hcal-arrow:hover {
		filter: brightness(1.1);
	}
	.hcal-arrow:active {
		transform: translateY(2px);
		box-shadow: inset 0 2px 0 rgba(255, 255, 255, 0.35);
	}
	.hcal-grid {
		display: grid;
		grid-template-columns: repeat(7, minmax(0, 1fr));
		gap: 5px;
		padding: 10px;
	}
	.hcal-weekday {
		text-align: center;
		font-size: 11px;
		font-weight: 800;
		text-transform: uppercase;
		color: #6b675a;
	}
	.hcal-day {
		position: relative;
		display: flex;
		flex-direction: column;
		justify-content: space-between;
		min-height: 54px;
		padding: 4px 5px;
		text-align: left;
		font: inherit;
		color: var(--hcal-ink);
		background: var(--hcal-tile);
		border: 2px solid var(--hcal-tile-dark);
		border-radius: 6px;
		box-shadow:
			inset 0 2px 0 #fff,
			inset 0 -3px 0 rgba(0, 0, 0, 0.08);
	}
	.hcal-day b {
		font-size: 13px;
		font-weight: 800;
	}
	.hcal-day.is-outside {
		opacity: 0.4;
		background: transparent;
		box-shadow: none;
	}
	.hcal-day.has-events {
		cursor: pointer;
		background: #fff;
		border-color: var(--hcal-ink);
	}
	.hcal-day.has-events:hover,
	.hcal-day.has-events:focus-visible {
		transform: translateY(-2px);
		box-shadow:
			inset 0 2px 0 #fff,
			0 3px 0 rgba(0, 0, 0, 0.3);
		outline: none;
		z-index: 2;
	}
	.hcal-day.is-today {
		background: var(--hcal-yellow);
		border-color: #b78a00;
	}
	.hcal-day.is-today.has-events {
		border-color: var(--hcal-ink);
	}
	.hcal-day.is-selected {
		background: #cdeeff;
		border-color: var(--hcal-head-dark);
		box-shadow: inset 0 0 0 2px var(--hcal-head);
	}
	.hcal-points {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		gap: 3px;
	}
	.hcal-points small {
		font-size: 10px;
		font-weight: 800;
	}
	.hcal i {
		display: inline-block;
		flex: none;
		width: 12px;
		height: 12px;
		background: var(--point);
		border: 2px solid var(--hcal-ink);
		border-radius: 50%;
		box-shadow: inset 0 -2px 0 rgba(0, 0, 0, 0.25);
	}
	/* The speech bubble with the day's events. */
	.hcal-bubble {
		position: absolute;
		bottom: calc(100% + 10px);
		left: 50%;
		display: none;
		flex-direction: column;
		gap: 4px;
		width: max-content;
		max-width: 220px;
		padding: 7px 9px;
		font-size: 12px;
		font-weight: 700;
		line-height: 1.3;
		color: var(--hcal-ink);
		background: #fff;
		border: 2px solid var(--hcal-ink);
		border-radius: 8px;
		box-shadow: 0 3px 0 rgba(0, 0, 0, 0.3);
		transform: translateX(-50%);
		pointer-events: none;
	}
	.hcal-bubble::after {
		content: '';
		position: absolute;
		top: 100%;
		left: calc(50% - 7px);
		border: 7px solid transparent;
		border-top-color: var(--hcal-ink);
	}
	.hcal-bubble span {
		display: flex;
		align-items: center;
		gap: 5px;
	}
	.hcal-day.has-events:hover .hcal-bubble,
	.hcal-day.has-events:focus-visible .hcal-bubble {
		display: flex;
	}
	.hcal-legend {
		display: flex;
		flex-wrap: wrap;
		gap: 6px 14px;
		padding: 8px 10px;
		font-size: 12px;
		font-weight: 700;
		border-top: 2px dashed var(--hcal-tile-dark);
	}
	.hcal-legend span {
		display: inline-flex;
		align-items: center;
		gap: 5px;
	}
	@media (max-width: 520px) {
		.hcal-grid {
			gap: 3px;
			padding: 6px;
		}
		.hcal-day {
			min-height: 44px;
			padding: 3px;
		}
		.hcal i {
			width: 8px;
			height: 8px;
		}
		.hcal-bubble {
			display: none !important;
		}
	}
</style>
