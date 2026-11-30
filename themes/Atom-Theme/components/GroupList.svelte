<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';

	interface Group {
		id: number;
		name: string;
		badge: string | null;
		color: string | null;
		background: string | null;
		description: string | null;
		users: { username: string; look: string; motto: string; online: boolean }[];
	}

	/** Staff ranks or teams: a header per group, a card per member. */
	let { groups, imager, badges }: { groups: Group[]; imager: string; badges: string } = $props();
	const t = useTranslator();
</script>

{#each groups as group (group.id)}
	<section class="col-span-12 rounded-lg bg-white p-3 shadow-sm dark:bg-gray-800 dark:text-gray-200">
		<div class="flex items-center gap-3 rounded p-3 text-white" style:background-color={group.color ?? '#327fa8'}>
			{#if group.badge}<img src={`${badges}${group.badge}.gif`} alt="" class="drop-shadow-thin" />{/if}
			<div>
				<h2 class="text-lg font-semibold">{group.name}</h2>
				{#if group.description}<p class="text-sm text-white/80">{group.description}</p>{/if}
			</div>
		</div>

		<div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
			{#each group.users as user (user.username)}
				<a href={`/home/${encodeURIComponent(user.username)}`} class="relative flex h-24 items-center gap-3 overflow-hidden rounded border bg-gray-50 px-2 transition hover:scale-[101%] dark:border-gray-900 dark:bg-gray-900">
					<img class="-mb-4 self-end" style="image-rendering: pixelated" src={`${imager}${user.look}&direction=2&head_direction=3&gesture=sml`} alt="" />
					<div class="min-w-0">
						<p class="truncate font-semibold">{user.username}</p>
						<p class="truncate text-sm text-gray-500">{user.motto}</p>
					</div>
					<span class={['absolute top-2 right-2 h-3 w-3 rounded-full', user.online ? 'bg-green-600' : 'bg-red-600']} title={user.online ? t()('Online') : t()('Offline')}></span>
				</a>
			{:else}
				<p class="text-sm text-gray-500">{t()('There is currently no users in this group')}</p>
			{/each}
		</div>
	</section>
{/each}
