<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import type { MaintenanceData } from '#lib/theme.ts';

	/** Full screen, without the site frame (the route sits outside the themed layout). */
	let { data }: { data: MaintenanceData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{data.site.hotelName} - {t()('Maintenance')}</title></svelte:head>

<div class="flex min-h-screen bg-[#1f2937]">
	<div class="relative hidden h-screen w-96 flex-col items-center gap-10 bg-[#111827] px-6 py-10 lg:flex">
		{#if data.site.logo}<img src={data.site.logo} alt="" />{/if}
		<div class="relative z-10 flex w-full flex-col gap-2">
			{#each data.tasks as task (task.id)}
				<div class="relative h-[80px] w-full overflow-hidden bg-[#233143] py-2 pr-2 text-gray-100">
					<div class="flex h-full w-full items-center gap-x-6">
						<img class="drop-shadow-thin -mb-8" src={`${data.site.avatarImager}${task.look ?? ''}&direction=3&head_direction=3&gesture=sml&action=wav&frame=0`} alt="" />
						<div class="flex h-full w-2/3 items-center break-words">{task.task}</div>
					</div>
					<div class="absolute right-2 bottom-2 flex w-full justify-between">
						<small class="pl-24">{t()('By: :user', { user: task.username ?? '' })}</small>
						<small class={task.completed ? 'text-green-400' : 'text-yellow-400'}>{task.completed ? '✔' : '…'}</small>
					</div>
				</div>
			{/each}
		</div>
		<img class="absolute right-0 bottom-0 z-0" src="/assets/images/maintenance/fireman.png" alt="" />
	</div>

	<div class="relative z-10 flex h-screen flex-col justify-center px-4 text-gray-100 lg:px-14">
		<h1 class="text-4xl font-bold uppercase lg:text-5xl">{t()('Maintenance break!')}</h1>
		<p class="mt-4 max-w-[600px] whitespace-pre-line text-lg lg:text-xl">{data.message}</p>
		{#if !data.user}
			<a href="/" class="mt-8 w-fit rounded bg-[#eeb425] px-6 py-2 font-semibold text-white hover:bg-[#d49f1c]">{t()('Staff login')}</a>
		{/if}
	</div>
</div>
