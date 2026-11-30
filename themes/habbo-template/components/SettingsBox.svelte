<script lang="ts">
	import type { Snippet } from 'svelte';

	/** A hotel box for a settings section: dark head with the title (h1 for the page's own heading), blue body. */
	let { title, level = 'h2', lead = '', children }: { title: string; level?: 'h1' | 'h2'; lead?: string; children: Snippet } = $props();
</script>

<section class="hb-box hb-card-box">
	<header class="hb-box-head">
		<div class="min-w-0">
			<svelte:element this={level} class="hb-condensed hb-set-title">{title}</svelte:element>
			{#if lead}<p>{lead}</p>{/if}
		</div>
	</header>
	<div class="hb-box-body hb-box-flow hb-set-body">
		{@render children()}
	</div>
</section>

<style>
	.hb-set-title {
		font-size: 24px;
		line-height: 1.1;
		text-transform: uppercase;
		color: #fff;
	}

	.hb-set-body :global(.hb-notice) {
		margin: 0;
	}

	@media (max-width: 640px) {
		.hb-set-body {
			padding: 16px;
		}
	}
</style>
