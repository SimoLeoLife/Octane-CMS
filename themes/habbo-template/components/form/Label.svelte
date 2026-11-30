<script lang="ts">
	import type { Snippet } from 'svelte';

	let { for: target, children }: { for: string; children: Snippet } = $props();
</script>

<label for={target} class="hb-label">{@render children()}</label>
