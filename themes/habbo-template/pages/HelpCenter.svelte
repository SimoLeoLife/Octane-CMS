<script lang="ts">
	import { page } from '$app/state';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import Notice from '#theme/components/Notice.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { HelpCenterData } from '#lib/theme.ts';

	/**
	 * The help center in the hotel look: the big staff boxes and the rules in the main column; the player's tickets
	 * and the small staff boxes beside it.
	 */
	let { data }: { data: HelpCenterData } = $props();
	const t = useTranslator();
	const big = $derived(data.boxes.filter((box: { small: boolean }) => !box.small));
	const small = $derived(data.boxes.filter((box: { small: boolean }) => box.small));
</script>

<svelte:head><title>{t()('Help center')} - {data.site.hotelName}</title></svelte:head>

<header class="hb-static hb-page-head">
	<h1 class="hb-condensed">{t()('Help center')}</h1>
</header>

<div class="hb-home hb-home-flat">
	<div class="flex min-w-0 flex-col gap-6">
		<Notice success={page.url.searchParams.has('deleted') ? t()('The ticket has been deleted!') : null} />
		{#each big as box (box.id)}
			<section class="hb-box">
				<header class="hb-box-head">
					<h2 class="hb-condensed">{box.name}</h2>
				</header>
				<div class="hb-box-body hb-box-flow hb-help-big">
					{#if box.imageUrl}<img src={box.imageUrl} alt="" class="hb-help-art" />{/if}
					<div class="min-w-0 flex-1">
						<!-- Cleaned on the server. -->
						<div class="hb-help-prose">{@html box.content}</div>
						{#if box.buttonText && box.buttonUrl}
							<a href={box.buttonUrl} class="hb-btn mt-4" style:background-color={box.buttonColor} style:border-color={box.buttonBorderColor}>{box.buttonText}</a>
						{/if}
					</div>
				</div>
			</section>
		{/each}

		<!-- No rules-icon class exists in either theme, so no empty icon ring. -->
		<ContentCard icon=""title={t()('Rules')} subtitle={t()('Please follow these rules, so everyone can have a good time.')}>
			<a href="/help-center/rules" class="hb-help-more hb-condensed">{t()('Read the rules')} &raquo;</a>
		</ContentCard>
	</div>

	<aside class="flex flex-col gap-6">
		<ContentCard icon="chat-icon" title={t()('My tickets')} subtitle={t()('Ask the staff for help')}>
			<a href="/help-center/tickets/create" class="hb-btn hb-btn-green hb-btn-wide">{t()('Create a ticket')}</a>
			<ul class="hb-help-tickets">
				{#each data.mine as ticket (ticket.id)}
					<li>
						<a href={`/help-center/tickets/${ticket.id}`}>
							<span class={['hb-help-dot', ticket.open && 'is-open']} aria-hidden="true"></span>
							<span class="truncate">{ticket.title}</span>
							<span class="sr-only">({ticket.open ? t()('Open') : t()('Closed')})</span>
						</a>
					</li>
				{:else}
					<li class="hb-help-none">{t()('You have no tickets.')}</li>
				{/each}
			</ul>
			{#if data.manage}<a href="/help-center/tickets/all" class="hb-help-more hb-condensed">{t()('Open tickets')} &raquo;</a>{/if}
		</ContentCard>

		{#each small as box (box.id)}
			<section class="hb-box">
				<header class="hb-box-head">
					<h2 class="hb-condensed">{box.name}</h2>
				</header>
				<div class="hb-box-body hb-box-flow">
					<div class="hb-help-prose">{@html box.content}</div>
					{#if box.buttonText && box.buttonUrl}<a href={box.buttonUrl} class="hb-btn self-start" style:background-color={box.buttonColor} style:border-color={box.buttonBorderColor}>{box.buttonText}</a>{/if}
				</div>
			</section>
		{/each}
	</aside>
</div>

<style>
	.hb-help-big {
		flex-direction: row;
		gap: 20px;
	}

	.hb-help-art {
		flex: none;
		align-self: flex-start;
		max-height: 110px;
		max-width: 140px;
		image-rendering: pixelated;
	}

	@media (max-width: 767px) {
		.hb-help-art {
			display: none;
		}
	}

	.hb-help-prose {
		font-size: 15px;
		line-height: 1.6;
		color: #e6f1fb;
		overflow-wrap: anywhere;
	}

	.hb-help-prose :global(:where(p, ul, ol, blockquote)) {
		margin: 0 0 10px;
	}

	.hb-help-prose :global(:where(ul)) {
		padding-left: 20px;
		list-style: disc;
	}

	.hb-help-prose :global(:where(ol)) {
		padding-left: 20px;
		list-style: decimal;
	}

	.hb-help-prose :global(:where(h1, h2, h3, h4)) {
		margin: 12px 0 6px;
		font-weight: 700;
		color: #fff;
	}

	.hb-help-prose :global(a) {
		color: var(--hb-link);
		text-decoration: underline;
	}

	.hb-help-prose :global(img) {
		max-width: 100%;
		height: auto;
	}

	.hb-help-more {
		align-self: flex-start;
		font-size: 18px;
		text-transform: uppercase;
	}

	.hb-help-tickets {
		display: flex;
		flex-direction: column;
		gap: 6px;
	}

	.hb-help-tickets a {
		display: flex;
		align-items: center;
		gap: 10px;
		min-height: 40px;
		padding: 8px 12px;
		background: rgb(0 0 0 / 0.15);
		color: #fff;
	}

	.hb-help-tickets a:hover {
		background: rgb(0 0 0 / 0.25);
		text-decoration: none;
	}

	.hb-help-dot {
		flex: none;
		width: 10px;
		height: 10px;
		border-radius: 50%;
		background: #8aa4b8;
	}

	.hb-help-dot.is-open {
		background: #5fd36c;
	}

	.hb-help-none {
		font-size: 14px;
		color: #9fc8ea;
	}
</style>
