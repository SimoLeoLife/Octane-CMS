<script lang="ts">
	import Icon from './Icon.svelte';

	let { success = null, error = null }: { success?: string | null; error?: string | null } = $props();
</script>

{#if success}<div class="hk-alert hk-alert-success" role="status"><Icon name="check" /><span>{success}</span></div>{/if}
{#if error}<div class="hk-alert hk-alert-error" role="alert"><Icon name="alert" /><span>{error}</span></div>{/if}
