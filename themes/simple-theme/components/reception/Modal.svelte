<script lang="ts">
	import { goto } from '$app/navigation';
	import type { Snippet } from 'svelte';
	import T from './T.svelte';

	/**
	 * The client's LoginModal: a window over the reception, closed by its cross, Escape or a click beside it. Here
	 * closing goes back to the reception (`closeHref`), as the dialogs are pages of their own.
	 */
	let {
		title,
		titleId,
		closeLabel,
		dialogClass = '',
		closeHref = '/',
		onclose,
		children
	}: { title: string; titleId: string; closeLabel: string; dialogClass?: string; closeHref?: string; onclose?: () => void; children: Snippet } = $props();

	/** Back to the reception page, or (`onclose`) just closing a window on the page. */
	const close = () => (onclose ? onclose() : goto(closeHref));
</script>

<svelte:window onkeydown={(event) => event.key === 'Escape' && close()} />

<!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions (Escape closes it, above) -->
<div class="octane-login-modal" onclick={(event) => event.target === event.currentTarget && close()}>
	<div class="octane-inline-dialog-host">
		<div data-open="" aria-labelledby={titleId} role="dialog" tabindex="-1" aria-modal="true" class={`dialog ${dialogClass}`.trim()} style="--nested-dialogs: 0;">
			<div class="octane-login-card octane-card-shell">
				<div class="card-title octane-card-header-shell">
					<span id={titleId} class="octane-card-title"><T text={title} /></span>
					<button type="button" aria-label={closeLabel} class="octane-card-close-button" onclick={close}></button>
				</div>
				{@render children()}
			</div>
		</div>
	</div>
</div>
