<script lang="ts">
	import { page } from '$app/state';
	import HeroLogin from '#theme/components/HeroLogin.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { SocialProvider } from '#lib/theme.ts';

	/** A login window over the page (the shop asks a guest to log in before buying); after logging in the player comes back here. */
	let { providers, open = $bindable(false) }: { providers: readonly SocialProvider[]; open?: boolean } = $props();
	const t = useTranslator();
	let dialog = $state<HTMLDialogElement>();

	$effect(() => {
		if (!dialog) return;
		if (open && !dialog.open) dialog.showModal();
		if (!open && dialog.open) dialog.close();
	});
</script>

<dialog bind:this={dialog} class="hb-modal" aria-labelledby="hb-modal-title" onclose={() => (open = false)} onclick={(event) => event.target === dialog && (open = false)}>
	<div class="hb-modal-box">
		<button type="button" class="hb-modal-close" onclick={() => (open = false)} aria-label={t()('Close')}>&times;</button>
		<h3 id="hb-modal-title" class="hb-condensed">{t()('Login')}</h3>
		<p class="hb-modal-lead">{t()('Log in to buy')}</p>
		<HeroLogin {providers} next={`${page.url.pathname}${page.url.search}`} />
	</div>
</dialog>
