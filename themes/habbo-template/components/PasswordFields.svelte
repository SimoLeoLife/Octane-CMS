<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import { passwordStrength } from '#lib/passwordStrength.ts';

	/**
	 * New password + repeat, as the official form: an eye to show what you typed, and under the password a popover with
	 * the strength bar and the rules still missing (the server's own rules); under the repeat whether both match.
	 */
	let { error = null, name = 'password', confirmName = 'password_confirmation' }: { error?: string | null; name?: string; confirmName?: string } = $props();
	const t = useTranslator();
	let password = $state('');
	let repeat = $state('');
	let show = $state(false);
	let showRepeat = $state(false);
	const strength = $derived(passwordStrength(password));
	const LABELS = { weak: 'Weak', ok: 'OK', strong: 'Strong' } as const;
</script>

<fieldset class="hb-reg-field">
	<label for={name}>{t()('Password')}</label>
	<p>{t()('At least 12 characters, with upper and lower case letters, a number and a symbol.')}</p>
	<div class="hb-pw-field">
		<input id={name} {name} type={show ? 'text' : 'password'} class="hb-input" autocomplete="new-password" bind:value={password} aria-invalid={error ? 'true' : undefined} aria-describedby={`${name}-strength`} />
		<button type="button" class={['hb-pw-eye', show && 'hb-pw-eye-on']} onclick={() => (show = !show)} aria-label={show ? t()('Hide password') : t()('Show password')} aria-pressed={show}></button>
	</div>
	{#if password}
		<div id={`${name}-strength`} class={['hb-pw-popover', strength.problems.length > 0 && 'hb-pw-popover-bad']} aria-live="polite">
			<p class="hb-pw-label"><span>{t()('Password strength:')}</span> <b>{t()(LABELS[strength.rating])}</b></p>
			<div class="hb-pw-track"><div class={['hb-pw-bar', `hb-pw-${strength.rating}`]} style:width={`${strength.score}%`}></div></div>
			{#if strength.problems.length}
				<ul class="hb-pw-problems">{#each strength.problems as problem (problem)}<li>{t()(problem)}</li>{/each}</ul>
			{/if}
		</div>
	{/if}
	{#if error}<p class="hb-reg-error">{error}</p>{/if}
</fieldset>

<fieldset class="hb-reg-field">
	<label for={confirmName}>{t()('Repeat Password')}</label>
	<div class="hb-pw-field">
		<input id={confirmName} name={confirmName} type={showRepeat ? 'text' : 'password'} class="hb-input" autocomplete="new-password" bind:value={repeat} aria-invalid={repeat && repeat !== password ? 'true' : undefined} />
		<button type="button" class={['hb-pw-eye', showRepeat && 'hb-pw-eye-on']} onclick={() => (showRepeat = !showRepeat)} aria-label={showRepeat ? t()('Hide password') : t()('Show password')} aria-pressed={showRepeat}></button>
	</div>
	{#if repeat && password}
		{#if repeat === password}<p class="hb-pw-match">✓ {t()('The passwords match.')}</p>{:else}<p class="hb-reg-error">{t()('The passwords are not the same.')}</p>{/if}
	{/if}
</fieldset>
