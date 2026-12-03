<script lang="ts">
	import { formatDay } from '#lib/datetime.ts';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { VacanciesData } from '#lib/theme.ts';

	/** Why to join, then every open staff and team position; Apply opens that position's application form. */
	let { data }: { data: VacanciesData } = $props();
	const t = useTranslator();
	const pillars: [image: string, title: string, text: string][] = [
		['team-work', 'Team work', 'Working together with your colleagues leads to growth and success for everyone.'],
		['learn', 'Learn with us', 'You do not have to know everything, as long as you are open to learning new things!'],
		['fun', 'Have fun', 'In the end it is all about joy and laughter!']
	];
	const applyLink = (position: VacanciesData['positions'][number]) => `/community/${position.kind === 'team' ? 'team' : 'staff'}-applications/${position.id}`;
</script>

<svelte:head><title>{t()(':hotel vacancies', { hotel: data.site.hotelName })}</title></svelte:head>

<div class="col-span-12 flex flex-col gap-4">
	<ContentCard icon="hotel-icon" title={t()(':hotel vacancies', { hotel: data.site.hotelName })} subtitle={t()('Become a part of the :hotel team', { hotel: data.site.hotelName })}>
		<p class="dark:text-gray-300">{t()('At :hotel we work day and night to make everything great. We can only do that together, with our whole team and the friends who help us. Do you want to help make :hotel an amazing place too? Join us!', { hotel: data.site.hotelName })}</p>
		<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
			{#each pillars as [image, title, text] (image)}
				<div class="flex flex-col items-center gap-2 rounded-lg bg-gray-50 p-4 text-center dark:bg-gray-900 dark:text-gray-200">
					<img src={`/assets/images/vacancies/${image}.png`} alt="" class="h-24 object-contain" />
					<h3 class="font-semibold">{t()(title)}</h3>
					<p class="text-sm text-gray-600 dark:text-gray-400">{t()(text)}</p>
				</div>
			{/each}
		</div>
	</ContentCard>

	<ContentCard icon="friends-icon" title={t()('Available vacancies')} subtitle={t()('Vacancies')}>
		<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
			{#each data.positions as position (`${position.kind}-${position.id}`)}
				<article class="flex flex-col gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700 dark:text-gray-200">
					<div class="flex items-center gap-3 rounded p-3 text-white" style:background-color={position.color ?? '#327fa8'}>
						{#if position.badge}<img src={`${data.site.badgesPath}${position.badge}.gif`} alt="" />{/if}
						<div class="min-w-0">
							<h2 class="font-semibold">{position.name}</h2>
							<p class="text-xs text-white/80">{position.kind === 'team' ? t()('Team') : t()('Staff')}{#if position.applyTo} · {t()('Until :date', { date: formatDay(new Date(position.applyTo), data.locale) })}{/if}</p>
						</div>
					</div>
					<p class="text-sm whitespace-pre-line">{position.description}</p>
					{#if position.status}
						<p class="mt-auto rounded bg-gray-100 p-2 text-center text-sm font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">{t()('You have already applied')}</p>
					{:else}
						<a href={applyLink(position)} class="mt-auto rounded bg-[var(--atom-accent,#eeb425)] p-2 text-center font-semibold text-white hover:bg-[var(--atom-accent-dark,#d49f1c)]">{t()('Apply')}</a>
					{/if}
				</article>
			{:else}
				<p class="text-gray-500">{t()('There is currently no open positions')}</p>
			{/each}
		</div>
	</ContentCard>
</div>
