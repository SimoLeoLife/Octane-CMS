<script lang="ts">
	import type { Snippet } from 'svelte';
	import { useTranslator } from '#lib/i18n.ts';

	interface Props {
		open: boolean;
		title?: Snippet;
		children: Snippet;
		onclose: () => void;
	}

	/** A dialog in the hotel look (Atom's props). */
	let { open, title, children, onclose }: Props = $props();
	const t = useTranslator();
	let dialog: HTMLDialogElement | undefined = $state();

	$effect(() => {
		if (!dialog) return;
		if (open && !dialog.open) dialog.showModal();
		if (!open && dialog.open) dialog.close();
	});
</script>

<dialog bind:this={dialog} class="hb-dialog" {onclose} onclick={(event) => event.target === dialog && onclose()}>
	<div class="hb-dialog-head">
		<div class="hb-condensed">{#if title}{@render title()}{/if}</div>
		<button type="button" class="hb-dialog-close" aria-label={t()('Close')} onclick={onclose}>&times;</button>
	</div>
	<div class="hb-dialog-body">{@render children()}</div>
</dialog>
