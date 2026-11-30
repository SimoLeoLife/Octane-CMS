<script lang="ts">
	import { enhance } from '$app/forms';
	import AuthPanel from '#theme/components/AuthPanel.svelte';
	import PasswordFields from '#theme/components/PasswordFields.svelte';
	import PrimaryButton from '#theme/components/form/PrimaryButton.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ResetPasswordForm } from '#lib/theme.ts';

	/** Choose a new password from the reset mail's link: password + repeat with the strength bar. */
	let { form }: { form: ResetPasswordForm } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Reset Password')}</title></svelte:head>

<AuthPanel title={t()('Choose a new password for your Account.')}>
	<form method="POST" use:enhance class="hb-reg-form">
		<PasswordFields error={form?.error ?? null} />
		<PrimaryButton>{t()('Reset Password')}</PrimaryButton>
	</form>
</AuthPanel>
