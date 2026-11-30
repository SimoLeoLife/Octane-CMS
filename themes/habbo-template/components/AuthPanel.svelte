<script lang="ts">
	import type { Snippet } from 'svelte';

	/** A centred column for the sign-in steps (forgot / reset password, 2FA, social sign-up): the title, a lead, a box. */
	let { title, lead = '', wide = false, children }: { title: string; lead?: string; wide?: boolean; children: Snippet } = $props();
</script>

<section class={['hb-auth col-span-12', wide && 'hb-auth-wide']}>
	<h1 class="hb-title hb-condensed">{title}</h1>
	{#if lead}<p class="hb-auth-lead">{lead}</p>{/if}
	<div class="hb-auth-box">
		{@render children()}
	</div>
</section>

<style>
	.hb-auth {
		justify-self: center;
		width: 100%;
		max-width: 560px;
		min-width: 0;
	}

	.hb-auth-wide {
		max-width: 640px;
	}

	.hb-auth-lead {
		margin-top: 10px;
		font-size: 15px;
		line-height: 1.5;
		color: #e6f1fb;
	}

	.hb-auth-box {
		display: flex;
		flex-direction: column;
		gap: 16px;
		margin-top: 18px;
		padding: 20px 22px 24px;
		background: var(--hb-box);
		color: #e6f1fb;
		box-shadow: 0 3px 0 rgb(0 0 0 / 0.2);
	}

	.hb-auth-box :global(.hb-notice) {
		margin: 0;
	}

	.hb-auth-box :global(.hb-reg-form .hb-input) {
		max-width: none;
	}

	@media (max-width: 640px) {
		.hb-auth-box {
			padding: 16px;
		}
	}
</style>
