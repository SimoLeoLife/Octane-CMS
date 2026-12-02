<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import type { SocialProvider } from '#lib/theme.ts';

	/**
	 * Account settings: a hotel button per sign-in that is not connected yet, under the password field: the password
	 * is asked first (?/linkSocial), then the provider is connected to the signed-in account.
	 */
	let { providers }: { providers: readonly SocialProvider[] } = $props();
	const t = useTranslator();

	const NAMES: Record<SocialProvider, string> = { facebook: 'Facebook', google: 'Google', apple: 'Apple' };
	const ORDER: SocialProvider[] = ['facebook', 'google', 'apple'];
	const shown = $derived(ORDER.filter((provider) => providers.includes(provider)));
</script>

{#if shown.length > 0}
	<form method="POST" action="?/linkSocial" class="hb-social hb-social-connect">
		<label class="hb-social-password">
			<span>{t()('Enter your current password')}</span>
			<input class="hb-input" name="current_password" type="password" autocomplete="current-password" required />
		</label>
		{#each shown as provider (provider)}
			<button name="provider" value={provider} class={provider === 'apple' ? 'hb-apple' : ''}>
				{#if provider === 'facebook'}
					<svg aria-hidden="true" viewBox="0 0 24 24"><path fill="#1877f2" d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.69 4.53-4.69 1.31 0 2.68.24 2.68.24v2.97h-1.51c-1.49 0-1.96.93-1.96 1.89v2.25h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07Z" /></svg>
				{:else if provider === 'google'}
					<svg aria-hidden="true" viewBox="0 0 24 24">
						<path fill="#4285F4" d="M23.52 12.27c0-.85-.08-1.67-.22-2.45H12v4.64h6.46a5.52 5.52 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.58-5.17 3.58-8.81Z" />
						<path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.94-2.91l-3.88-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.28v3.1A12 12 0 0 0 12 24Z" />
						<path fill="#FBBC05" d="M5.29 14.29a7.2 7.2 0 0 1 0-4.58v-3.1H1.28a12 12 0 0 0 0 10.78l4.01-3.1Z" />
						<path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.59 1.8l3.44-3.44A11.97 11.97 0 0 0 1.28 6.61l4.01 3.1C6.23 6.88 8.88 4.77 12 4.77Z" />
					</svg>
				{:else}
					<svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M16.37 12.76c-.03-2.6 2.12-3.85 2.22-3.91-1.21-1.77-3.09-2.01-3.76-2.04-1.6-.16-3.12.94-3.93.94-.81 0-2.06-.92-3.39-.9-1.74.03-3.35 1.01-4.25 2.57-1.81 3.14-.46 7.8 1.3 10.35.86 1.25 1.89 2.65 3.24 2.6 1.3-.05 1.79-.84 3.36-.84s2.01.84 3.39.81c1.4-.02 2.29-1.27 3.14-2.53.99-1.45 1.4-2.86 1.42-2.93-.03-.01-2.72-1.05-2.74-4.12ZM13.79 5.13c.72-.87 1.2-2.07 1.07-3.27-1.03.04-2.28.69-3.02 1.56-.66.77-1.24 2-1.09 3.18 1.15.09 2.32-.58 3.04-1.47Z" /></svg>
				{/if}
				{t()('Connect :provider', { provider: NAMES[provider] })}
			</button>
		{/each}
	</form>
{/if}

<style>
	.hb-social-connect {
		max-width: 340px;
	}

	.hb-social-password {
		display: flex;
		flex-direction: column;
		gap: 4px;
		font-size: 13px;
	}
</style>
