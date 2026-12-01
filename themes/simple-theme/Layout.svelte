<script lang="ts">
	import { page } from '$app/state';
	import type { LayoutData } from '#lib/theme.ts';
	import type { Snippet } from 'svelte';
	import AtomLayout from '../Atom-Theme/Layout.svelte';

	/**
	 * simple-theme's frame: a guest on the front page, register, forgot or reset password sees the Octane client's
	 * login screen alone (full window, no site menu); every other page keeps Atom-Theme's layout.
	 */
	let { data, children }: { data: LayoutData; children: Snippet } = $props();

	const reception = $derived(!data.user && /^\/(register(\/[^/]*)?|forgot-password|reset-password\/[^/]+)?$/.test(page.url.pathname));
</script>

{#if reception}
	{@render children()}
{:else}
	<AtomLayout {data}>{@render children()}</AtomLayout>
{/if}
