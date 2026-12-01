<script lang="ts">
	import Page from '#theme/pages/TwoFactorChallenge.svelte';
	import type { ActionData } from './$types';

	let { form }: { form: ActionData } = $props();
</script>

<Page {form} />
