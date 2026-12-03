<script lang="ts">
	import { formatDateTime } from '#lib/datetime.ts';
	import { enhance } from '$app/forms';
	import Flash from '#lib/housekeeping/Flash.svelte';
	import Icon from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import Panel from '#lib/housekeeping/Panel.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ActionData, PageData } from './$types';

	let { data, form }: { data: PageData; form: ActionData } = $props();
	const t = useTranslator();
	const ticket = $derived(data.ticket);
	const when = (iso: string | null) => (iso ? formatDateTime(new Date(iso), data.locale) : '');
	const head = (look: string | null) => `${data.site.avatarImager}${look ?? ''}&headonly=1&direction=2&head_direction=2`;
</script>

<PageHead title={ticket.title} subtitle={`#${ticket.id} · ${ticket.category ?? t()('No category')} · ${when(ticket.createdAt)}`}>
	{#snippet actions()}
		<a href="/housekeeping/tickets" class="hk-btn"><Icon name="back" />{t()('Help tickets')}</a>
		<form method="POST" action="?/toggle" use:enhance><button class="hk-btn">{ticket.open ? t()('Close ticket') : t()('Reopen ticket')}</button></form>
		{#if ticket.can.delete}
			<form method="POST" action="?/delete" use:enhance={({ cancel }) => { if (!confirm(t()('Delete this ticket and its replies?'))) cancel(); }}><button class="hk-btn hk-btn-ghost hk-danger-text">{t()('Delete')}</button></form>
		{/if}
	{/snippet}
</PageHead>
<Flash success={form && 'success' in form ? form.success : null} error={form && 'error' in form ? form.error : null} />

<div class="hk-thread">
	<article class="hk-message">
		<img src={head(ticket.author.look)} alt="" />
		<div class="hk-message-body">
			<div class="hk-message-head"><strong>{ticket.author.username ?? '?'}</strong> <span class="hk-badge">{t()('Player')}</span> <span class="hk-muted">{when(ticket.createdAt)}</span></div>
			<p class="whitespace-pre-line">{ticket.content}</p>
		</div>
	</article>
	{#each ticket.replies as reply (reply.id)}
		<article class={['hk-message', reply.staff && 'is-staff']}>
			<img src={head(reply.author.look)} alt="" />
			<div class="hk-message-body">
				<div class="hk-message-head">
					<strong>{reply.author.username ?? '?'}</strong>
					<span class={['hk-badge', reply.staff ? 'hk-badge-blue' : '']}>{reply.staff ? t()('Staff') : t()('Player')}</span>
					<span class="hk-muted">{when(reply.createdAt)}</span>
					{#if reply.canDelete}
						<form method="POST" action="?/deleteReply" use:enhance={({ cancel }) => { if (!confirm(t()('Delete this reply?'))) cancel(); }} class="ml-auto">
							<input type="hidden" name="reply_id" value={reply.id} /><button class="hk-btn hk-btn-ghost hk-btn-sm hk-danger-text">{t()('Delete')}</button>
						</form>
					{/if}
				</div>
				<p class="whitespace-pre-line">{reply.content}</p>
			</div>
		</article>
	{/each}
</div>

{#if ticket.open}
	<form method="POST" action="?/reply" use:enhance>
		<Panel title={t()('Reply')}>
			<textarea name="content" rows="5" minlength="10" maxlength="10000" required class="hk-input" placeholder={t()('Write your answer to the player')}>{form && 'content' in form ? form.content : ''}</textarea>
			{#snippet footer()}
				<label class="hk-check-row mr-auto"><input type="checkbox" name="close" class="hk-check" />{t()('Close the ticket after this reply')}</label>
				<button class="hk-btn hk-btn-primary">{t()('Send reply')}</button>
			{/snippet}
		</Panel>
	</form>
{:else}
	<div class="hk-alert hk-alert-info"><Icon name="info" /><span>{t()('This ticket is closed; reopen it to reply.')}</span></div>
{/if}
