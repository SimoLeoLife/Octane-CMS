<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';

	/** The server's public widget (Discord's widget.json), loaded in the visitor's browser. */
	let { widgetId }: { widgetId: string } = $props();
	const t = useTranslator();

	interface Member {
		username: string;
		nick?: string;
		status: string;
		avatar_url: string;
		game?: { name: string };
	}

	let guild = $state<{ name: string; members: Member[]; instant_invite: string | null } | null>(null);

	$effect(() => {
		if (!/^\d+$/.test(widgetId)) return;

		fetch(`https://discord.com/api/guilds/${widgetId}/widget.json`)
			.then((response) => (response.ok ? response.json() : null))
			.then((json) => (guild = json))
			.catch(() => (guild = null));
	});

	const colour: Record<string, string> = { online: '#16a34a', idle: '#e9b124', dnd: '#9c0017' };
</script>

<div class="flex w-full flex-col gap-y-3 rounded-lg border bg-white p-3 dark:border-gray-900 dark:bg-gray-800">
	<div class="flex gap-x-2">
		<div class="discord-icon relative max-h-[50px] min-h-[50px] max-w-[50px] min-w-[50px] rounded-full"></div>
		<div>
			<p class="font-semibold dark:text-gray-200">{t()('Discord')}</p>
			<p class="text-sm dark:text-gray-500">{guild?.name ?? ''}</p>
		</div>
	</div>

	<div class="h-[129px] overflow-auto text-sm dark:text-gray-200">
		{#each guild?.members ?? [] as member (member.username + member.avatar_url)}
			<div class="mt-1 flex items-center gap-x-2">
				<div class="relative">
					<div class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800"><img src={member.avatar_url} alt="" /></div>
					<div class="absolute right-0 bottom-0 h-3 w-3 rounded-full border-2 dark:border-gray-800" style:background-color={colour[member.status]}></div>
				</div>
				<div>
					<p class="font-semibold">{member.nick ?? member.username}</p>
					{#if member.game}<p class="dark:text-gray-400">{member.game.name}</p>{/if}
				</div>
			</div>
		{/each}
	</div>

	{#if guild?.instant_invite}
		<a href={guild.instant_invite} target="_blank" rel="noopener" class="block w-full rounded bg-green-600 px-6 py-2 text-center font-semibold text-white hover:bg-green-700">{t()('Join server')}</a>
	{/if}
</div>
