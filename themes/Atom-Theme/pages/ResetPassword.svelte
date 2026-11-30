<script lang="ts">
	import { enhance } from '$app/forms';
	import Input from '#theme/components/form/Input.svelte';
	import Label from '#theme/components/form/Label.svelte';
	import PrimaryButton from '#theme/components/form/PrimaryButton.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ResetPasswordForm } from '#lib/theme.ts';

	let { form }: { form: ResetPasswordForm } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Reset Password')}</title></svelte:head>

<div class="col-span-12 flex justify-center">
	<div class="w-full max-w-lg rounded-lg bg-white p-6 shadow-sm dark:bg-gray-900 dark:text-gray-200">
		<h1 class="mb-4 text-xl font-semibold">{t()('Choose a new password for your Account.')}</h1>

		<form method="POST" use:enhance class="flex flex-col gap-y-3">
			<div>
				<Label for="password">{t()('Password')}</Label>
				<Input name="password" type="password" placeholder={t()('Choose a secure password')} autofocus error={form?.error} autocomplete="new-password" />
				<p class="mt-1 text-xs text-gray-500">{t()('At least 12 characters, with upper and lower case letters, a number and a symbol.')}</p>
			</div>
			<div>
				<Label for="password_confirmation">{t()('Repeat Password')}</Label>
				<Input name="password_confirmation" type="password" placeholder={t()('Repeat your chosen password')} autocomplete="new-password" />
			</div>
			<PrimaryButton>{t()('Reset Password')}</PrimaryButton>
		</form>
	</div>
</div>
