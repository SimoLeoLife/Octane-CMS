<script lang="ts">
	import Icon from './Icon.svelte';

	let { text }: { text: string } = $props();
</script>

<div class="hk-empty"><Icon name="inbox" /><p>{text}</p></div>
