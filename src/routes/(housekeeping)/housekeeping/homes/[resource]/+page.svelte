<script lang="ts">
	import ResourceList from '#lib/housekeeping/ResourceList.svelte';
	import type { ActionData, PageData } from './$types';

	let { data, form }: { data: PageData; form: ActionData } = $props();
</script>

<ResourceList {data} {form} />
