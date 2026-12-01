<script lang="ts" module>
	type Widgets = {
		turnstile?: { render: (el: HTMLElement, options: Record<string, unknown>) => string; reset: (id: string) => void; remove: (id: string) => void };
		grecaptcha?: { render: (el: HTMLElement, options: Record<string, unknown>) => number; reset: (id: number) => void };
	};

	/** Each script once per page load, whatever number of forms ask for it. */
	const loading = new Map<string, Promise<void>>();
	const loadScript = (src: string): Promise<void> => {
		const known = loading.get(src);
		if (known) return known;
		const promise = new Promise<void>((resolve, reject) => {
			const script = document.createElement('script');
			script.src = src;
			script.async = true;
			script.onload = () => resolve();
			script.onerror = () => reject(new Error(`Could not load ${src}`));
			document.head.append(script);
		});
		loading.set(src, promise);
		return promise;
	};

	/** The api is there a little after its script (reCAPTCHA loads a second file). */
	const whenReady = async (ready: () => boolean): Promise<boolean> => {
		for (let tries = 0; tries < 100 && !ready(); tries++) await new Promise((resolve) => setTimeout(resolve, 100));
		return ready();
	};
</script>

<script lang="ts">
	import { onMount } from 'svelte';
	import { recaptchaScript } from '#lib/captcha.ts';

	/**
	 * The bot checks of a form (Cloudflare Turnstile and/or Google reCAPTCHA, whichever has its keys in .env), drawn into
	 * the form so their answer is sent with it. `reset()` asks for a new answer after a failed submit: each one works once.
	 */
	let { config, locale }: { config: { turnstile: string | null; recaptcha: string | null }; locale: string } = $props();
	let turnstileEl = $state<HTMLElement>();
	let recaptchaEl = $state<HTMLElement>();
	let turnstileId: string | null = null;
	let recaptchaId: number | null = null;
	const api = () => window as unknown as Widgets;

	onMount(() => {
		let gone = false;

		(async () => {
			if (config.turnstile && turnstileEl) {
				await loadScript('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit');
				if (!gone && (await whenReady(() => !!api().turnstile))) turnstileId = api().turnstile!.render(turnstileEl, { sitekey: config.turnstile });
			}
			if (config.recaptcha && recaptchaEl) {
				await loadScript(`${recaptchaScript(locale)}&render=explicit`);
				if (!gone && (await whenReady(() => typeof api().grecaptcha?.render === 'function'))) recaptchaId = api().grecaptcha!.render(recaptchaEl, { sitekey: config.recaptcha });
			}
		})().catch(() => {
			// No script (offline, blocked): the server still refuses the form without an answer.
		});

		return () => {
			gone = true;
			if (turnstileId !== null) api().turnstile?.remove(turnstileId);
		};
	});

	export const reset = (): void => {
		if (turnstileId !== null) api().turnstile?.reset(turnstileId);
		if (recaptchaId !== null) api().grecaptcha?.reset(recaptchaId);
	};
</script>

{#if config.turnstile}<div bind:this={turnstileEl} class="octane-captcha"></div>{/if}
{#if config.recaptcha}<div bind:this={recaptchaEl} class="octane-captcha"></div>{/if}
