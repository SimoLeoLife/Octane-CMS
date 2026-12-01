<script lang="ts">
	import Layout from '#theme/Layout.svelte';
	import type { Snippet } from 'svelte';
	import type { LayoutData } from './$types';

	let { data, children }: { data: LayoutData; children: Snippet } = $props();
</script>

<Layout {data}>{@render children()}</Layout>
