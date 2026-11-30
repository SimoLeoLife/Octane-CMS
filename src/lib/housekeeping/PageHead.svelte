<script lang="ts">
	import type { Snippet } from 'svelte';

	/** The title row of a housekeeping page, with its main actions at the right. */
	let { title, subtitle = '', actions }: { title: string; subtitle?: string; actions?: Snippet } = $props();
</script>

<div class="hk-page-head">
	<div class="min-w-0">
		<h1 class="hk-page-title">{title}</h1>
		{#if subtitle}<p class="hk-page-sub">{subtitle}</p>{/if}
	</div>
	{#if actions}<div class="hk-toolbar">{@render actions()}</div>{/if}
</div>
