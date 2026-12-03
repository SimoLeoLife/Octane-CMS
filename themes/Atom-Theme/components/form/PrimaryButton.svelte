<script lang="ts">
	import type { Snippet } from 'svelte';

	let { children, type = 'submit', disabled = false, classes = '' }: { children: Snippet; type?: 'submit' | 'button'; disabled?: boolean; classes?: string } = $props();
</script>

<button {type} {disabled} class="w-full rounded border-2 border-yellow-400 bg-[var(--atom-accent,#eeb425)]! px-6! py-2! font-semibold text-white transition! duration-200! ease-in-out! hover:bg-[var(--atom-accent-dark,#d49f1c)]! disabled:opacity-60 {classes}">
	{@render children()}
</button>
