<script lang="ts">
	import { formatDateTime } from '#lib/datetime.ts';
	import { page } from '$app/state';
	import CommunityTabs from '#theme/components/CommunityTabs.svelte';
	import Notice from '#theme/components/Notice.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ApplicationsData } from '#lib/theme.ts';

	/** The open staff or team positions as hotel boxes, each with its Apply button or the state of the player's application. */
	let { data }: { data: ApplicationsData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
	const team = $derived(data.kind === 'team');
	const base = $derived(team ? '/community/team-applications' : '/community/staff-applications');
	const title = $derived(team ? t()('Team applications') : t()('Staff applications'));
</script>

<svelte:head><title>{title} - {hotel}</title></svelte:head>

<CommunityTabs />

<header class="hb-static hb-page-head">
	<h1 class="hb-condensed">{title}</h1>
	<p>{t()('Become a part of the :hotel team', { hotel })}</p>
</header>

<div class="col-span-12 flex flex-col gap-4">
	<Notice success={page.url.searchParams.has('applied') ? t()('Your application has been submitted!') : null} />
	{#if data.positions.length === 0}<p class="hb-empty">{t()('There is currently no open positions')}</p>{/if}

	<div class="hb-app-list">
		{#each data.positions as position (position.id)}
			<article class="hb-box hb-app" style:--hb-app-accent={position.color ?? '#327fa8'}>
				<header class="hb-box-head hb-app-head">
					{#if position.badge}<img src={`${data.site.badgesPath}${position.badge}.gif`} alt="" class="flex-none" />{/if}
					<div class="min-w-0">
						<h2 class="hb-condensed">{position.name}</h2>
						{#if position.groupDescription}<p>{position.groupDescription}</p>{/if}
					</div>
				</header>
				<div class="hb-box-body hb-box-flow">
					<p class="whitespace-pre-line">{position.description}</p>
					{#if position.applyTo}<p class="hb-app-until">{t()('Apply before')} {formatDateTime(new Date(position.applyTo), data.locale)}</p>{/if}
					{#if position.status}
						<p class="hb-app-done">{t()('You have applied')} ({t()(position.status)})</p>
					{:else}
						<a href={`${base}/${position.id}`} class="hb-btn hb-btn-green hb-btn-wide mt-auto">{t()('Apply')}</a>
					{/if}
				</div>
			</article>
		{/each}
	</div>
</div>

<style>
	.hb-app-list {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(min(100%, 400px), 1fr));
		gap: 16px;
	}

	.hb-app {
		display: flex;
		flex-direction: column;
	}

	.hb-app-head {
		border-top: 6px solid var(--hb-app-accent);
	}

	.hb-app-until {
		font-size: 13px;
		color: #9fc8ea;
	}

	.hb-app-done {
		margin-top: auto;
		padding: 10px;
		border-radius: 3px;
		background: rgb(0 0 0 / 0.2);
		font-weight: 700;
		text-align: center;
		color: #cfe9ff;
	}
</style>
