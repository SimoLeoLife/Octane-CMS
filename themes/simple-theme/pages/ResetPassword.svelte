<script lang="ts">
	import { enhance } from '$app/forms';
	import { page } from '$app/state';
	import { useTranslator } from '#lib/i18n.ts';
	import type { LayoutData, ResetPasswordForm } from '#lib/theme.ts';
	import Modal from '../components/reception/Modal.svelte';
	import Reception from '../components/reception/Reception.svelte';
	import T from '../components/reception/T.svelte';

	/** The client's "Choose a new password" dialog over the login screen, opened from the reset mail's link. */
	let { form }: { form: ResetPasswordForm } = $props();
	const translate = useTranslator();
	const t = $derived(translate());
	const data = $derived(page.data as LayoutData);
	let busy = $state(false);
	let localError = $state<string | null>(null);
</script>

<svelte:head><title>{t('Choose a new password')} - {data.site.hotelName}</title></svelte:head>

<Reception {data}>
	<Modal title={t('Choose a new password')} titleId="reset-dialog-title" closeLabel={t('Close')}>
		<form
			class="card-body octane-card-content-shell"
			method="POST"
			autocomplete="on"
			use:enhance={({ formData, cancel }) => {
				localError = null;
				if (String(formData.get('password') ?? '') !== String(formData.get('password_confirmation') ?? '')) {
					localError = t('The two passwords do not match.');
					cancel();
					return;
				}
				busy = true;
				return async ({ update }) => {
					busy = false;
					await update({ reset: false });
				};
			}}
		>
			<div class="field">
				<label for="reset-new-password"><T text={t('New password')} /></label>
				<input id="reset-new-password" name="password" type="password" maxlength="200" autocomplete="new-password" />
			</div>
			<div class="field">
				<label for="reset-confirm-password"><T text={t('Repeat new password')} /></label>
				<input id="reset-confirm-password" name="password_confirmation" type="password" maxlength="200" autocomplete="new-password" />
			</div>
			{#if localError || form?.error}<div class="error-line">{localError ?? form?.error}</div>{/if}
			<div class="submit-row">
				<button type="submit" class="ok-button" disabled={busy}><T text={t('Change password')} /></button>
			</div>
		</form>
	</Modal>
</Reception>
