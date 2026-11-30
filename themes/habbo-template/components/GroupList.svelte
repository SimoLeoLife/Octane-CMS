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

	/** Staff ranks or teams as hotel boxes: the group colour as a stripe on the head, its badge, a card per member. */
	let { groups, imager, badges }: { groups: Group[]; imager: string; badges: string } = $props();
	const t = useTranslator();
</script>

{#each groups as group (group.id)}
	<section class="hb-box hb-group col-span-12" style:--hb-group-accent={group.color ?? '#327fa8'} aria-labelledby={`hb-group-${group.id}`}>
		<header class="hb-box-head hb-group-head">
			{#if group.badge}<img src={`${badges}${group.badge}.gif`} alt="" class="hb-group-badge" />{/if}
			<div class="min-w-0">
				<h2 id={`hb-group-${group.id}`} class="hb-condensed">{group.name}</h2>
				{#if group.description}<p>{group.description}</p>{/if}
			</div>
		</header>

		<div class="hb-box-body">
			<ul class="hb-group-members">
				{#each group.users as user (user.username)}
					<li>
						<a href={`/home/${encodeURIComponent(user.username)}`} class="hb-member">
							<span class="hb-member-avatar">
								<img src={`${imager}${user.look}&direction=2&head_direction=3&gesture=sml`} alt="" loading="lazy" />
							</span>
							<span class="hb-member-text">
								<b>{user.username}</b>
								{#if user.motto}<small>{user.motto}</small>{/if}
							</span>
							<span class={['hb-member-dot', user.online && 'hb-member-dot-on']} title={user.online ? t()('Online') : t()('Offline')}>
								<span class="sr-only">{user.online ? t()('Online') : t()('Offline')}</span>
							</span>
						</a>
					</li>
				{:else}
					<li class="hb-group-none">{t()('There is currently no users in this group')}</li>
				{/each}
			</ul>
		</div>
	</section>
{/each}

<style>
	.hb-group-head {
		border-top: 6px solid var(--hb-group-accent);
		box-shadow: inset 6px 0 0 var(--hb-group-accent);
		padding-left: 24px;
	}

	.hb-group-badge {
		flex: none;
		filter: drop-shadow(0 1px 0 rgb(0 0 0 / 0.4));
	}

	.hb-group-members {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
		gap: 12px;
	}

	.hb-member {
		position: relative;
		display: flex;
		align-items: center;
		gap: 10px;
		height: 96px;
		padding: 0 28px 0 6px;
		overflow: hidden;
		border-radius: 3px;
		border-left: 3px solid var(--hb-group-accent);
		background: rgb(0 0 0 / 0.18);
		color: #fff;
		transition: background-color 0.15s;
	}

	.hb-member:hover,
	.hb-member:focus-visible {
		background: rgb(255 255 255 / 0.1);
		text-decoration: none;
	}

	.hb-member:focus-visible {
		outline: 3px solid #ffd54a;
		outline-offset: 2px;
	}

	.hb-member-avatar {
		flex: none;
		align-self: flex-end;
		width: 64px;
		margin-bottom: -16px;
	}

	.hb-member-avatar img {
		display: block;
		max-width: none;
		image-rendering: pixelated;
	}

	.hb-member-text {
		min-width: 0;
	}

	.hb-member-text b,
	.hb-member-text small {
		display: block;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.hb-member-text b {
		font-size: 16px;
	}

	.hb-member-text small {
		font-size: 13px;
		color: #9fc8ea;
	}

	.hb-member-dot {
		position: absolute;
		top: 10px;
		right: 10px;
		width: 10px;
		height: 10px;
		border-radius: 50%;
		background: #8aa3b8;
		box-shadow: 0 0 0 2px rgb(0 0 0 / 0.25);
	}

	.hb-member-dot-on {
		background: #4cd964;
	}

	.hb-group-none {
		grid-column: 1 / -1;
		color: #cfe9ff;
	}
</style>
