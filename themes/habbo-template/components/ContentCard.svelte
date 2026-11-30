<script lang="ts">
	import type { Snippet } from 'svelte';

	/**
	 * The hotel box (dark head, blue body) under the name and props of Atom's card, so every page that still uses it
	 * gets the theme. `icon` is one of the shared round icon classes (credits-icon, hotel-icon ...).
	 */
	let { icon, title, subtitle = '', classes = '', children }: { icon: string; title: string; subtitle?: string; classes?: string; children: Snippet } = $props();
</script>

<section class="hb-box hb-card-box {classes}">
	<header class="hb-box-head">
		{#if icon}<span class="hb-box-icon {icon}" aria-hidden="true"></span>{/if}
		<div class="min-w-0">
			<h2 class="hb-condensed">{title}</h2>
			{#if subtitle}<p>{subtitle}</p>{/if}
		</div>
	</header>
	<div class="hb-box-body hb-box-flow">
		{@render children()}
	</div>
</section>
