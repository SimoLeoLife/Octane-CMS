<script lang="ts">
	import type { Snippet } from 'svelte';

	/** A housekeeping card: title (and a line under it), actions at the right, then the content. `flush` drops the padding (tables). */
	let { title, subtitle = '', flush = false, children, actions, footer }: { title: string; subtitle?: string; flush?: boolean; children: Snippet; actions?: Snippet; footer?: Snippet } = $props();
</script>

<section class="hk-card">
	<div class="hk-card-head">
		<div class="min-w-0">
			<h2 class="hk-card-title">{title}</h2>
			{#if subtitle}<p class="hk-card-sub">{subtitle}</p>{/if}
		</div>
		{#if actions}<div class="hk-card-actions">{@render actions()}</div>{/if}
	</div>
	<div class={['hk-card-body', flush && 'hk-flush']}>{@render children()}</div>
	{#if footer}<div class="hk-card-foot">{@render footer()}</div>{/if}
</section>
