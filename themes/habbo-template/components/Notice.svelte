<script lang="ts">
	/** A success or error line above a form, in the hotel colours. */
	let { success = null, error = null }: { success?: string | null; error?: string | null } = $props();
</script>

{#if success}<p class="hb-notice hb-notice-ok" role="status">{success}</p>{/if}
{#if error}<p class="hb-notice hb-notice-bad" role="alert">{error}</p>{/if}
