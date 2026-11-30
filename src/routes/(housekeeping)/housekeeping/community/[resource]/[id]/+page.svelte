<script lang="ts">
	import ResourceForm from '#lib/housekeeping/ResourceForm.svelte';
	import type { ActionData, PageData } from './$types';

	let { data, form }: { data: PageData; form: ActionData } = $props();
</script>

<ResourceForm {data} {form} />
