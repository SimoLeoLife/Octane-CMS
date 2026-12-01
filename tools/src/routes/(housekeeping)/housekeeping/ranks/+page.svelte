<script lang="ts">
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import Panel from '#lib/housekeeping/Panel.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
</script>

<PageHead title={t()('Ranks')} subtitle={t()('How each rank looks on the website and in the hotel. What a rank may do is set in the hotel itself.')} />

<Panel title={t()('Ranks')} flush>
	<div class="hk-table-wrap">
		<table class="hk-table">
			<thead><tr><th class="hk-num">#</th><th>{t()('Name')}</th><th>{t()('Badge')}</th><th>{t()('Colour')}</th><th>{t()('Prefix')}</th><th class="hk-num">{t()('Players')}</th><th>{t()('Staff page')}</th><th class="hk-actions"></th></tr></thead>
			<tbody>
				{#each data.ranks as rank (rank.id)}
					<tr>
						<td class="hk-num hk-muted">{rank.id}</td>
						<td><a href={`/housekeeping/ranks/${rank.id}`} class="hk-row-link">{rank.rank_name}</a><div class="hk-help max-w-xs truncate">{rank.job_description}</div></td>
						<td>{#if rank.badge}<img src={`${data.site.badgesPath}${rank.badge}.gif`} alt={rank.badge} title={rank.badge} class="h-10 w-10 object-none" />{:else}–{/if}</td>
						<td><span class="inline-flex items-center gap-2"><span class="inline-block h-4 w-4 rounded" style:background-color={rank.staff_color}></span><span class="hk-mono">{rank.staff_color}</span></span></td>
						<td>{#if rank.prefix}<span class="hk-mono font-semibold" style:color={rank.prefix_color || undefined}>[{rank.prefix}]</span>{:else}–{/if}</td>
						<td class="hk-num">{rank.players.toLocaleString(data.locale)}</td>
						<td><span class={['hk-badge', rank.hidden_rank ? '' : 'hk-badge-green']}>{rank.hidden_rank ? t()('Hidden') : t()('Shown')}</span></td>
						<td class="hk-actions">{#if rank.id <= (data.user?.rank ?? 0)}<a href={`/housekeeping/ranks/${rank.id}`} class="hk-btn hk-btn-ghost hk-btn-sm">{t()('Edit')}</a>{/if}</td>
					</tr>
				{/each}
			</tbody>
		</table>
	</div>
</Panel>
