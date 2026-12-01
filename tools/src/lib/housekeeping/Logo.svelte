<script lang="ts">
	/** The Octane CMS logo: an octagon mark and the wordmark. `inverse` for dark backgrounds (the sidebar). */
	let { inverse = false, class: className = '' }: { inverse?: boolean; class?: string } = $props();
	const uid = $props.id();
	const id = `hk-logo-${uid}`;
</script>

<span class={['hk-logo', inverse && 'hk-logo-inverse', className]}>
	<svg class="hk-logo-mark" viewBox="0 0 32 32" aria-hidden="true">
		<defs>
			<linearGradient id={id} x1="0" y1="0" x2="1" y2="1">
				<stop offset="0" stop-color="#6366f1" />
				<stop offset="1" stop-color="#a855f7" />
			</linearGradient>
		</defs>
		<path d="M10.2 1.5h11.6l8.7 8.7v11.6l-8.7 8.7H10.2l-8.7-8.7V10.2z" fill={`url(#${id})`} />
		<path d="M12.4 9h7.2l5.4 5.4v3.2L19.6 23h-7.2L7 17.6v-3.2z" fill="none" stroke="#fff" stroke-width="2.8" stroke-linejoin="round" />
	</svg>
	<span class="hk-logo-text">Octane<span class="hk-logo-cms">CMS</span></span>
</span>
