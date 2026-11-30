<script lang="ts">
	import type { Snippet } from 'svelte';

	let { for: target, children }: { for: string; children: Snippet } = $props();
</script>

<label for={target} class="mb-1 block font-semibold text-gray-700 dark:text-gray-500">{@render children()}</label>
