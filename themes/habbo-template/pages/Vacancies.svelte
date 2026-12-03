<script lang="ts">
	import { formatDay } from '#lib/datetime.ts';
	import CommunityTabs from '#theme/components/CommunityTabs.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { VacanciesData } from '#lib/theme.ts';

	/** Why to join, then every open staff and team position as a hotel box; Apply opens that position's application form. */
	let { data }: { data: VacanciesData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
	const pillars: [image: string, title: string, text: string][] = [
		['team-work', 'Team work', 'Working together with your colleagues leads to growth and success for everyone.'],
		['learn', 'Learn with us', 'You do not have to know everything, as long as you are open to learning new things!'],
		['fun', 'Have fun', 'In the end it is all about joy and laughter!']
	];
	const applyLink = (position: VacanciesData['positions'][number]) => `/community/${position.kind === 'team' ? 'team' : 'staff'}-applications/${position.id}`;
</script>

<svelte:head><title>{t()(':hotel vacancies', { hotel })}</title></svelte:head>

<CommunityTabs />

<header class="hb-static hb-page-head">
	<h1 class="hb-condensed">{t()(':hotel vacancies', { hotel })}</h1>
	<p class="hb-vac-lead">{t()('Become a part of the :hotel team', { hotel })}</p>
	<p>{t()('At :hotel we work day and night to make everything great. We can only do that together, with our whole team and the friends who help us. Do you want to help make :hotel an amazing place too? Join us!', { hotel })}</p>
</header>

<ul class="hb-vac-pillars col-span-12">
	{#each pillars as [image, title, text] (image)}
		<li class="hb-box">
			<img src={`/assets/images/vacancies/${image}.png`} alt="" />
			<h2 class="hb-condensed">{t()(title)}</h2>
			<p>{t()(text)}</p>
		</li>
	{/each}
</ul>

<section class="col-span-12" aria-labelledby="hb-vac-open">
	<h2 id="hb-vac-open" class="hb-title hb-condensed mb-5">{t()('Available vacancies')}</h2>
	<div class="hb-vac-list">
		{#each data.positions as position (`${position.kind}-${position.id}`)}
			<article class="hb-box hb-vac" style:--hb-vac-accent={position.color ?? '#327fa8'}>
				<header class="hb-box-head hb-vac-head">
					{#if position.badge}<img src={`${data.site.badgesPath}${position.badge}.gif`} alt="" class="flex-none" />{/if}
					<div class="min-w-0">
						<h3 class="hb-condensed">{position.name}</h3>
						<p>{position.kind === 'team' ? t()('Team') : t()('Staff')}{#if position.applyTo} · {t()('Until :date', { date: formatDay(new Date(position.applyTo), data.locale) })}{/if}</p>
					</div>
				</header>
				<div class="hb-box-body hb-box-flow">
					<p class="whitespace-pre-line">{position.description}</p>
					{#if position.status}
						<p class="hb-vac-done">{t()('You have already applied')}</p>
					{:else}
						<a href={applyLink(position)} class="hb-btn hb-btn-green hb-btn-wide mt-auto">{t()('Apply')}</a>
					{/if}
				</div>
			</article>
		{:else}
			<p class="hb-empty">{t()('There is currently no open positions')}</p>
		{/each}
	</div>
</section>

<style>
	.hb-vac-lead {
		font-size: 18px;
		color: #fff;
	}

	.hb-vac-pillars {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
		gap: 16px;
	}

	.hb-vac-pillars li {
		display: flex;
		flex-direction: column;
		align-items: center;
		gap: 8px;
		padding: 20px;
		text-align: center;
	}

	.hb-vac-pillars img {
		height: 96px;
		object-fit: contain;
	}

	.hb-vac-pillars h2 {
		font-size: 22px;
		text-transform: uppercase;
		color: #fff;
	}

	.hb-vac-pillars p {
		font-size: 14px;
		color: #cfe9ff;
	}

	.hb-vac-list {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(min(100%, 400px), 1fr));
		gap: 16px;
	}

	.hb-vac {
		display: flex;
		flex-direction: column;
	}

	.hb-vac-head {
		border-top: 6px solid var(--hb-vac-accent);
	}

	.hb-vac-head h3 {
		font-size: 22px;
		line-height: 1.1;
		text-transform: uppercase;
		color: #fff;
	}

	.hb-vac-head p {
		font-size: 13px;
		color: #9fc8ea;
	}

	.hb-vac-done {
		margin-top: auto;
		padding: 10px;
		border-radius: 3px;
		background: rgb(0 0 0 / 0.2);
		font-weight: 700;
		text-align: center;
		color: #cfe9ff;
	}
</style>
