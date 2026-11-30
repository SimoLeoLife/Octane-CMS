<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import type { RulesData } from '#lib/theme.ts';

	/** The hotel rules: a box per category (badge, name, description) with its numbered rules. */
	let { data }: { data: RulesData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Rules')} - {data.site.hotelName}</title></svelte:head>

<header class="hb-static hb-page-head">
	<h1 class="hb-condensed">{t()(':hotel rules', { hotel: data.site.hotelName })}</h1>
	<p>{t()('Please follow these rules, so everyone can have a good time.')}</p>
</header>

<div class="col-span-12 flex flex-col gap-6">
	{#if data.categories.length === 0}<p class="hb-empty">{t()('There is currently nothing to show here')}</p>{/if}

	{#each data.categories as category (category.id)}
		<section class="hb-box">
			<header class="hb-box-head">
				{#if category.badge}<img src={`${data.site.badgesPath}${category.badge}.gif`} alt="" class="hb-rules-badge" />{/if}
				<div class="min-w-0">
					<h2 class="hb-condensed">{category.name}</h2>
					{#if category.description}<p>{category.description}</p>{/if}
				</div>
			</header>
			<div class="hb-box-body hb-box-flow">
				<ol class="hb-rules-list">
					{#each category.rules as rule (rule.id)}
						<li><span class="hb-rules-number hb-condensed">{rule.paragraph}</span><span class="hb-rules-text">{rule.rule}</span></li>
					{/each}
				</ol>
			</div>
		</section>
	{/each}
</div>

<style>
	.hb-rules-badge {
		flex: none;
		image-rendering: pixelated;
	}

	.hb-rules-list {
		display: flex;
		flex-direction: column;
		gap: 10px;
	}

	.hb-rules-list li {
		display: flex;
		gap: 14px;
		padding-bottom: 10px;
		border-bottom: 1px solid rgb(255 255 255 / 0.08);
	}

	.hb-rules-list li:last-child {
		padding-bottom: 0;
		border-bottom: 0;
	}

	.hb-rules-number {
		flex: none;
		min-width: 32px;
		font-size: 18px;
		font-weight: 700;
		color: var(--hb-link);
	}

	.hb-rules-text {
		min-width: 0;
		white-space: pre-line;
		overflow-wrap: anywhere;
		line-height: 1.5;
	}
</style>
