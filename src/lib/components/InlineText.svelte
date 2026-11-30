<script lang="ts">
	import { inline } from '#lib/playing.ts';

	/** A translated line with **bold** and [links](/path) (links inside the site only); everything else is plain text. */
	let { text }: { text: string } = $props();
</script>

{#each inline(text) as part, index (index)}{#if part.kind === 'bold'}<strong>{part.value}</strong>{:else if part.kind === 'link'}<a href={part.href}>{part.value}</a>{:else}{part.value}{/if}{/each}
