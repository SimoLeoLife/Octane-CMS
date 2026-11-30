<script lang="ts">
	import Page from '#theme/pages/RareValues.svelte';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
</script>

<Page {data} />
