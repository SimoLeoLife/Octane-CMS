<script lang="ts">
	/**
	 * A text as the Octane client wraps it (NativeTextTree's octane-label): the same inline-flex box and line height,
	 * so the windows keep the client's measurements. The client's canvas drawing of the text is left out.
	 */
	let { text }: { text: string } = $props();
</script>

<octane-label
	class="octane-native-label"
	style="font: inherit; color: inherit; letter-spacing: inherit; text-transform: inherit; white-space: inherit; text-align: inherit; display: inline-flex; align-items: center; vertical-align: top; max-width: 100%;"
	><span data-native-text="fallback" style="display: inline-block; vertical-align: top; position: relative; font: inherit; color: inherit;"
		><span
			style="font-style: inherit; font-variant: inherit; font-weight: inherit; font-stretch: inherit; font-size: inherit; line-height: normal; font-family: inherit; font-optical-sizing: inherit; font-size-adjust: inherit; font-kerning: inherit; font-feature-settings: inherit; font-variation-settings: inherit; color: inherit; white-space: pre-wrap;"
			>{text}</span
		></span
	></octane-label
>
