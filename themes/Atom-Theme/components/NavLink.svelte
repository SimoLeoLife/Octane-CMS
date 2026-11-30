<script lang="ts">
	import type { Snippet } from 'svelte';

	let { href, children, external = false }: { href: string; children: Snippet; external?: boolean } = $props();
</script>

<a {href} class="dropdown-item dark:text-gray-200 dark:hover:bg-gray-700" target={external ? '_blank' : undefined} rel={external ? 'noopener' : undefined} data-sveltekit-reload={external ? true : undefined}>
	{@render children()}
</a>
