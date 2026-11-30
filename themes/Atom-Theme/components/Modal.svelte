<script lang="ts">
	import type { Snippet } from 'svelte';

	interface Props {
		open: boolean;
		title?: Snippet;
		children: Snippet;
		onclose: () => void;
	}

	let { open, title, children, onclose }: Props = $props();
	let dialog: HTMLDialogElement | undefined = $state();

	$effect(() => {
		if (!dialog) return;
		if (open && !dialog.open) dialog.showModal();
		if (!open && dialog.open) dialog.close();
	});
</script>

<dialog
	bind:this={dialog}
	class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg bg-white p-6 text-black shadow-xl backdrop:bg-black/60 dark:bg-gray-800 dark:text-gray-200"
	onclose={onclose}
	onclick={(event) => event.target === dialog && onclose()}
>
	<div class="mb-4 flex items-start justify-between gap-4">
		<div>{#if title}{@render title()}{/if}</div>
		<button type="button" class="text-2xl leading-none text-gray-400 hover:text-gray-600" aria-label="Close" onclick={onclose}>&times;</button>
	</div>
	{@render children()}
</dialog>
