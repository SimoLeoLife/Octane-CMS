<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import type { RareValueData } from '#lib/theme.ts';

	/** One rare in the hotel look: its picture and prices in a box, and who owns it beside it. */
	let { data }: { data: RareValueData } = $props();
	const t = useTranslator();

	const ICONS = '/themes/habbo-template/icons';
	const currencyIcon = (type: string) => (['credits', 'duckets', 'diamonds'].includes(type) ? `${ICONS}/${type}.png` : `/assets/images/icons/currency/${type}.png`);
</script>

<svelte:head><title>{data.value.name} - {data.site.hotelName}</title></svelte:head>

<div class="rv-one col-span-12">
	<section class="hb-box rv-item">
		<div class="hb-box-body hb-box-flow">
			<span class="rv-pic"><img src={data.value.icon} alt="" /></span>
			<h1 class="hb-condensed">{data.value.name}</h1>
			{#if data.value.creditValue}
				<p class="rv-price"><img src={currencyIcon('credits')} alt="" />{t()('Credits')}: <b>{data.value.creditValue}</b></p>
			{/if}
			{#if data.value.currencyValue}
				<p class="rv-price"><img src={currencyIcon(data.value.currencyType)} alt="" />{t()(data.value.currencyType.charAt(0).toUpperCase() + data.value.currencyType.slice(1))}: <b>{data.value.currencyValue}</b></p>
			{/if}
			<a href="/values" class="rv-back">&laquo; {t()('All values')}</a>
		</div>
	</section>

	<section class="hb-box rv-holders">
		<header class="hb-box-head">
			<div class="min-w-0">
				<h2 class="hb-condensed">{t()('Who owns it')}</h2>
				<p>{t()(':count players own this rare', { count: data.holders.length })}</p>
			</div>
		</header>
		<div class="hb-box-body">
			<ul class="rv-list">
				{#each data.holders as holder (holder.username)}
					<li>
						<img src={`${data.site.avatarImager}${holder.look}&headonly=1&size=s`} alt="" loading="lazy" />
						<a href={`/home/${encodeURIComponent(holder.username)}`}>{holder.username}</a>
						<span>x{holder.count}</span>
					</li>
				{:else}
					<li class="hb-empty rv-wide">{t()('Nobody owns this rare yet')}</li>
				{/each}
			</ul>
		</div>
	</section>
</div>

<style>
	.rv-one {
		display: grid;
		grid-template-columns: minmax(0, 1fr);
		gap: 20px;
		align-items: start;
	}

	@media (min-width: 768px) {
		.rv-one {
			grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
		}
	}

	.rv-item .hb-box-body {
		align-items: center;
		gap: 10px;
		padding-top: 26px;
		text-align: center;
	}

	.rv-pic {
		display: flex;
		align-items: center;
		justify-content: center;
		width: 120px;
		height: 120px;
		border-radius: 50%;
		background: rgb(0 0 0 / 0.2);
		box-shadow: inset 0 0 0 2px rgb(255 255 255 / 0.12);
	}

	.rv-pic img {
		max-width: 96px;
		max-height: 96px;
		image-rendering: pixelated;
	}

	.rv-item h1 {
		font-size: 28px;
		line-height: 1.1;
		text-transform: uppercase;
		color: #fff;
		overflow-wrap: anywhere;
	}

	.rv-price {
		display: inline-flex;
		align-items: center;
		gap: 8px;
		color: #e6f1fb;
	}

	.rv-price b {
		color: #fff;
	}

	.rv-price img {
		width: 20px;
		height: 20px;
		object-fit: contain;
	}

	.rv-back {
		margin-top: 6px;
		font-size: 14px;
		color: var(--hb-link);
	}

	.rv-back:hover {
		text-decoration: underline;
	}

	.rv-list {
		display: grid;
		grid-template-columns: minmax(0, 1fr);
		gap: 8px;
	}

	@media (min-width: 640px) {
		.rv-list {
			grid-template-columns: repeat(2, minmax(0, 1fr));
		}
	}

	.rv-list li {
		display: flex;
		align-items: center;
		gap: 10px;
		min-width: 0;
		padding: 6px 12px 6px 6px;
		border-radius: 4px;
		background: rgb(0 0 0 / 0.18);
	}

	.rv-list li.rv-wide {
		grid-column: 1 / -1;
		display: block;
		padding: 30px;
	}

	.rv-list img {
		flex: none;
		width: 33px;
		height: 33px;
		object-fit: none;
		image-rendering: pixelated;
	}

	.rv-list a {
		flex: 1;
		min-width: 0;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
		font-weight: 700;
		color: var(--hb-link);
	}

	.rv-list a:hover {
		text-decoration: underline;
	}

	.rv-list span {
		font-size: 14px;
		color: #9fc8ea;
	}
</style>
