<script lang="ts">
	interface Props {
		name: string;
		type?: string;
		value?: string;
		placeholder?: string;
		error?: string | null;
		autofocus?: boolean;
		autocomplete?: HTMLInputElement['autocomplete'];
		required?: boolean;
	}

	/** A hotel text field (Atom's props), with its error under it. */
	let { name, type = 'text', value = $bindable(''), placeholder = '', error = null, autofocus = false, autocomplete, required = true }: Props = $props();
</script>

<!-- svelte-ignore a11y_autofocus -->
<input
	id={name}
	{name}
	{type}
	bind:value
	{placeholder}
	{required}
	{autofocus}
	autocomplete={autocomplete ?? (name as HTMLInputElement['autocomplete'])}
	aria-invalid={error ? 'true' : undefined}
	aria-describedby={error ? `${name}-error` : undefined}
	class="hb-input hb-field"
/>
{#if error}
	<p class="hb-field-error" id={`${name}-error`}>{error}</p>
{/if}
