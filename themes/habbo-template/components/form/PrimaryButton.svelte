<script lang="ts">
	import type { Snippet } from 'svelte';

	/** The green hotel button (Atom's props); `classes` adds to it. */
	let { children, type = 'submit', disabled = false, classes = '' }: { children: Snippet; type?: 'submit' | 'button'; disabled?: boolean; classes?: string } = $props();
</script>

<button {type} {disabled} class="hb-btn hb-btn-green hb-btn-wide {classes}">
	{@render children()}
</button>
