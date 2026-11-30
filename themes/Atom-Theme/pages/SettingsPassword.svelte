<script lang="ts">
	import { enhance } from '$app/forms';
	import Input from '#theme/components/form/Input.svelte';
	import Label from '#theme/components/form/Label.svelte';
	import PrimaryButton from '#theme/components/form/PrimaryButton.svelte';
	import Notice from '#theme/components/Notice.svelte';
	import SettingsMenu from '#theme/components/SettingsMenu.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { SettingsPasswordData, SettingsPasswordForm } from '#lib/theme.ts';

	let { data, form }: { data: SettingsPasswordData; form: SettingsPasswordForm } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Password')} - {data.site.hotelName}</title></svelte:head>

<SettingsMenu />

<section class="col-span-12 rounded-lg bg-white p-6 shadow-sm md:col-span-9 dark:bg-gray-900 dark:text-gray-200">
	<h1 class="mb-4 text-xl font-semibold">{t()('Password')}</h1>
	<form method="POST" use:enhance class="flex max-w-md flex-col gap-3">
		<Notice success={form && 'success' in form ? form.success : null} error={form && 'error' in form ? form.error : null} />
		<div>
			<Label for="current_password">{t()('Current password')}</Label>
			<Input name="current_password" type="password" autocomplete="current-password" />
		</div>
		<div>
			<Label for="password">{t()('New password')}</Label>
			<Input name="password" type="password" autocomplete="new-password" />
			<p class="mt-1 text-xs text-gray-500">{t()('At least 12 characters, with upper and lower case letters, a number and a symbol.')}</p>
		</div>
		<div>
			<Label for="password_confirmation">{t()('Repeat Password')}</Label>
			<Input name="password_confirmation" type="password" autocomplete="new-password" />
		</div>
		<PrimaryButton>{t()('Change password')}</PrimaryButton>
	</form>
</section>
