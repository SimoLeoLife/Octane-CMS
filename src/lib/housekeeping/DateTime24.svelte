<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';

	/**
	 * A date with a 24-hour time (the browser's own date-time field follows its 12/24-hour habit, which cannot be
	 * switched off): a date field, an hour 00-23 and the minutes, sent as "YYYY-MM-DDTHH:mm" under `name` (empty when
	 * there is no date).
	 */
	let { name, value = '', required = false, invalid = false }: { name: string; value?: string; required?: boolean; invalid?: boolean } = $props();
	const t = useTranslator();

	let date = $state('');
	let hour = $state('00');
	let minute = $state('00');
	$effect(() => {
		const match = /^(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})/.exec(value ?? '');
		date = match?.[1] ?? '';
		hour = match?.[2] ?? '00';
		minute = match?.[3] ?? '00';
	});

	const pad = (n: number) => String(n).padStart(2, '0');
	const hours = Array.from({ length: 24 }, (_, n) => pad(n));
	const minutes = Array.from({ length: 60 }, (_, n) => pad(n));
	const combined = $derived(date ? `${date}T${hour}:${minute}` : '');
</script>

<span class="hk-datetime24">
	<input type="date" bind:value={date} {required} class="hk-input" aria-invalid={invalid ? 'true' : undefined} aria-label={t()('Date')} />
	<select bind:value={hour} class="hk-input" aria-label={t()('Hour')} disabled={!date}>{#each hours as option (option)}<option value={option}>{option}</option>{/each}</select>
	<span aria-hidden="true">:</span>
	<select bind:value={minute} class="hk-input" aria-label={t()('Minutes')} disabled={!date}>{#each minutes as option (option)}<option value={option}>{option}</option>{/each}</select>
	<input type="hidden" {name} value={combined} />
</span>

<style>
	.hk-datetime24 {
		display: grid;
		grid-template-columns: minmax(0, 1fr) 72px auto 72px;
		gap: 6px;
		align-items: center;
	}
</style>
