<script lang="ts">
	/** A success or error line above a form. */
	let { success = null, error = null }: { success?: string | null; error?: string | null } = $props();
</script>

{#if success}<p class="rounded bg-green-600 p-3 text-white" role="status">{success}</p>{/if}
{#if error}<p class="rounded bg-red-500 p-3 text-white" role="alert">{error}</p>{/if}
