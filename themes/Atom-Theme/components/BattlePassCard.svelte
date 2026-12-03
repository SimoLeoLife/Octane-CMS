<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';

	type Summary = import('#lib/server/battlePass.ts').PassSummary;

	/**
	 * The player's battle pass at a glance (Me page): season, tier, XP to the next tier and what waits to be claimed,
	 * with a link to the battle pass. In the battle pass's own Habbo colours, so it fits every theme.
	 */
	let { pass, locale }: { pass: Summary | null; locale: string } = $props();
	const translate = useTranslator();
	const t = $derived(translate());
	const number = (n: number) => n.toLocaleString(locale);
	const percent = $derived(pass ? (pass.level.max ? 100 : Math.round((pass.level.into / Math.max(1, pass.level.needed)) * 100)) : 0);
	const waiting = $derived(pass ? pass.rewardsReady + pass.missionsReady : 0);
	const daysLeft = $derived(pass ? Math.max(0, Math.ceil((new Date(pass.season.endsAt).getTime() - Date.now()) / 86_400_000)) : 0);
</script>

<section class="bpc" style:--bpc-accent={pass?.season.accent ?? '#f5b800'}>
	<a class="bpc-head" href="/battle-pass">
		<span class="bpc-kicker">🎟️ {t('Battle pass')}</span>
		{#if waiting}<span class="bpc-dot" title={t(':n to claim', { n: waiting })}>{waiting}</span>{/if}
	</a>
	{#if pass}
		<p class="bpc-season">{pass.season.name}</p>
		<div class="bpc-level">
			<span class={['bpc-medal', pass.gold && 'is-gold']}><small>{t('Tier')}</small><b>{pass.level.tier}</b></span>
			<div class="bpc-xp">
				<div class="bpc-xp-top">
					<span>{pass.level.max ? t('Max tier reached!') : t('Next: tier :tier', { tier: pass.level.tier + 1 })}</span>
					<b>{pass.level.max ? `${number(pass.xp)} XP` : `${number(pass.level.into)}/${number(pass.level.needed)}`}</b>
				</div>
				<div class="bpc-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow={percent} aria-label={t('XP to the next tier')}><span style:width={`${percent}%`}></span></div>
				<small class="bpc-left">{pass.season.ended ? t('The season has ended.') : t(':days days left', { days: daysLeft })}{pass.gold ? ` · ★ ${t('Gold pass')}` : ''}</small>
			</div>
		</div>
		{#if pass.rewardsReady || pass.missionsReady}
			<ul class="bpc-ready">
				{#if pass.rewardsReady}<li>🎁 {t(':n rewards to claim', { n: pass.rewardsReady })}</li>{/if}
				{#if pass.missionsReady}<li>✅ {t(':n missions finished', { n: pass.missionsReady })}</li>{/if}
			</ul>
		{/if}
		<a class={['bpc-btn', waiting && 'is-ready']} href="/battle-pass">{waiting ? t('Claim now') : t('Open battle pass')}</a>
	{:else}
		<p class="bpc-season">{t('There is no season right now. Come back soon!')}</p>
	{/if}
</section>

<style>
	.bpc {
		position: relative;
		padding: 12px;
		border: 2px solid #0d2a4a;
		border-radius: 10px;
		color: #fff;
		background:
			radial-gradient(circle at 1px 1px, rgba(255, 255, 255, 0.12) 1px, transparent 0) 0 0 / 14px 14px,
			linear-gradient(180deg, #2f7fc0, #174a7c);
		box-shadow: 0 3px 0 rgba(0, 0, 0, 0.25);
	}
	.bpc-head {
		display: flex;
		align-items: center;
		justify-content: space-between;
		text-decoration: none;
	}
	.bpc-kicker {
		font-size: 11px;
		font-weight: 900;
		letter-spacing: 0.08em;
		text-transform: uppercase;
		/* Gold whatever the season's accent: a dark accent would vanish on the blue. */
		color: #ffd84d !important;
	}
	.bpc-dot {
		display: grid;
		place-items: center;
		min-width: 22px;
		height: 22px;
		padding: 0 6px;
		border: 2px solid #fff;
		border-radius: 999px;
		background: #e2353a;
		color: #fff;
		font-size: 12px;
		font-weight: 900;
		animation: bpc-pop 1.6s ease-in-out infinite;
	}
	.bpc-season {
		margin: 4px 0 10px;
		font-weight: 800;
		font-size: 15px;
		line-height: 1.2;
		text-shadow: 0 2px 0 rgba(0, 0, 0, 0.3);
	}
	.bpc-level {
		display: flex;
		align-items: center;
		gap: 10px;
	}
	.bpc-medal {
		display: grid;
		flex: 0 0 auto;
		place-items: center;
		align-content: center;
		width: 52px;
		height: 52px;
		border: 3px solid #0d2a4a;
		border-radius: 50%;
		background: radial-gradient(circle at 35% 30%, #e6f2ff, #8fb8e0);
		color: #0d2a4a;
		line-height: 1;
		box-shadow: inset 0 -3px 0 rgba(0, 0, 0, 0.15);
	}
	.bpc-medal.is-gold {
		background: radial-gradient(circle at 35% 30%, #fff3b0, #ffc928 60%, #d89a00);
	}
	.bpc-medal small {
		font-size: 8px;
		font-weight: 900;
		text-transform: uppercase;
	}
	.bpc-medal b {
		font-size: 20px;
		font-weight: 900;
	}
	.bpc-xp {
		flex: 1;
		min-width: 0;
	}
	.bpc-xp-top {
		display: flex;
		justify-content: space-between;
		gap: 6px;
		font-size: 12px;
		font-weight: 700;
	}
	.bpc-bar {
		height: 12px;
		margin: 4px 0;
		overflow: hidden;
		border: 2px solid #0d2a4a;
		border-radius: 999px;
		background: #0d2a4a;
	}
	.bpc-bar span {
		display: block;
		height: 100%;
		border-radius: 999px;
		background: repeating-linear-gradient(135deg, #ffd84d 0 8px, #f5b800 8px 16px);
	}
	.bpc-left {
		font-size: 11px;
		opacity: 0.85;
	}
	.bpc-ready {
		display: flex;
		flex-direction: column;
		gap: 3px;
		margin: 10px 0 0;
		padding: 6px 8px;
		list-style: none;
		border-radius: 8px;
		background: rgba(0, 0, 0, 0.22);
		font-size: 12px;
		font-weight: 700;
	}
	.bpc-btn {
		display: block;
		margin-top: 10px;
		padding: 7px 10px;
		border: 2px solid #0d2a4a;
		border-radius: 8px;
		background: linear-gradient(180deg, #ffe07a, #f5b800);
		box-shadow: inset 0 -3px 0 rgba(0, 0, 0, 0.18);
		color: #1d1d1d !important;
		font-weight: 900;
		text-align: center;
		text-decoration: none;
	}
	.bpc-btn.is-ready {
		background: linear-gradient(180deg, #7fd36d, #3a8f2e);
		color: #fff !important;
		text-shadow: 0 1px 0 rgba(0, 0, 0, 0.3);
	}
	.bpc-btn:hover {
		filter: brightness(1.06);
	}
	@keyframes bpc-pop {
		50% {
			transform: scale(1.15);
		}
	}
	@media (prefers-reduced-motion: reduce) {
		.bpc-dot {
			animation: none;
		}
	}
</style>
