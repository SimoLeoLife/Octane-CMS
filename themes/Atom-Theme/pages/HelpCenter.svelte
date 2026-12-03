<script lang="ts">
	import { page } from '$app/state';
	import ContentCard from '#theme/components/ContentCard.svelte';
	import Notice from '#theme/components/Notice.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { HelpCenterData } from '#lib/theme.ts';

	let { data }: { data: HelpCenterData } = $props();
	const t = useTranslator();
	const big = $derived(data.boxes.filter((box: { small: boolean }) => !box.small));
	const small = $derived(data.boxes.filter((box: { small: boolean }) => box.small));
</script>

<svelte:head><title>{t()('Help center')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12 space-y-4 md:col-span-8">
	<Notice success={page.url.searchParams.has('deleted') ? t()('The ticket has been deleted!') : null} />
	{#each big as box (box.id)}
		<section class="flex gap-4 rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800 dark:text-gray-200">
			{#if box.imageUrl}<img src={box.imageUrl} alt="" class="hidden h-24 md:block" />{/if}
			<div class="flex-1">
				<h2 class="mb-2 text-lg font-semibold">{box.name}</h2>
				<!-- Cleaned on the server. -->
				<div class="prose max-w-none text-sm dark:prose-invert">{@html box.content}</div>
				{#if box.buttonText && box.buttonUrl}
					<a href={box.buttonUrl} class="mt-3 inline-block rounded border-2 px-4 py-2 font-semibold text-white" style:background-color={box.buttonColor} style:border-color={box.buttonBorderColor}>{box.buttonText}</a>
				{/if}
			</div>
		</section>
	{/each}

	<ContentCard icon="rules-icon" title={t()('Rules')} subtitle={t()('Please follow these rules, so everyone can have a good time.')}>
		<a href="/help-center/rules" class="font-semibold text-[var(--atom-accent-dark,#d49f1c)] hover:underline">{t()('Read the rules')} &raquo;</a>
	</ContentCard>
</div>

<div class="col-span-12 space-y-4 md:col-span-4">
	<ContentCard icon="chat-icon" title={t()('My tickets')} subtitle={t()('Ask the staff for help')}>
		<a href="/help-center/tickets/create" class="block rounded bg-[var(--atom-accent,#eeb425)] px-4 py-2 text-center font-semibold text-white hover:bg-[var(--atom-accent-dark,#d49f1c)]">{t()('Create a ticket')}</a>
		<ul class="flex flex-col gap-2">
			{#each data.mine as ticket (ticket.id)}
				<li><a href={`/help-center/tickets/${ticket.id}`} class="flex items-center gap-2 rounded bg-gray-50 p-2 hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200">
					<span class={['h-2 w-2 shrink-0 rounded-full', ticket.open ? 'bg-green-500' : 'bg-gray-400']}></span>
					<span class="truncate">{ticket.title}</span>
				</a></li>
			{:else}
				<li class="text-sm text-gray-500">{t()('You have no tickets.')}</li>
			{/each}
		</ul>
		{#if data.manage}<a href="/help-center/tickets/all" class="text-sm font-semibold hover:underline dark:text-gray-200">{t()('Open tickets')} &raquo;</a>{/if}
	</ContentCard>

	{#each small as box (box.id)}
		<section class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800 dark:text-gray-200">
			<h2 class="mb-2 font-semibold">{box.name}</h2>
			<div class="prose max-w-none text-sm dark:prose-invert">{@html box.content}</div>
			{#if box.buttonText && box.buttonUrl}<a href={box.buttonUrl} class="mt-2 inline-block rounded border-2 px-3 py-1 text-sm font-semibold text-white" style:background-color={box.buttonColor} style:border-color={box.buttonBorderColor}>{box.buttonText}</a>{/if}
		</section>
	{/each}
</div>
