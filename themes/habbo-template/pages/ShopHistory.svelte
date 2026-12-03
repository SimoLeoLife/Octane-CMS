<script lang="ts">
	import { formatDate } from '#lib/datetime.ts';
	import ShopTabs from '#theme/components/ShopTabs.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import { historyLabel } from '#lib/shopHistory.ts';
	import type { ShopHistoryData } from '#lib/theme.ts';

	/** What the player bought, was given, redeemed and topped up. */
	let { data }: { data: ShopHistoryData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
	/** Money that reached the balance: a voucher, or a PayPal top-up that went through (not one that is unfinished, cancelled or in review). */
	const credited = (entry: { kind: string; status: string | null }) => entry.kind === 'voucher' || (entry.kind === 'topup' && entry.status?.toUpperCase() === 'COMPLETED');
	const when = (iso: string | null) => (iso ? formatDate(new Date(iso), data.locale, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '');
</script>

<svelte:head><title>{t()('My history')} - {hotel}</title></svelte:head>

<ShopTabs user={true} />

<div class="hb-home hb-home-flat">
	<section class="min-w-0">
		<h1 class="hb-title hb-condensed mb-5">{t()('My history')}</h1>
		<ul class="hb-com-rooms">
			{#each data.history as entry, index (index)}
				<li>
					<span class="min-w-0 flex-1">
						<b>{historyLabel(t(), entry)}</b>
						<small>{when(entry.at)}</small>
					</span>
					{#if entry.price}<span class={['hb-com-count', !credited(entry) && 'hb-shop-spent']}>{credited(entry) ? '+' : ''}{entry.price}</span>{/if}
				</li>
			{:else}
				<li class="hb-com-none">{t()('You have not bought anything yet.')}</li>
			{/each}
		</ul>
	</section>

	<aside class="flex flex-col gap-6">
		<section class="hb-box">
			<h3 class="hb-condensed">{t()('Your balance')}</h3>
			<div class="hb-box-body">
				<p class="hb-shop-balance">{data.balance}</p>
				<p><a href="/shop">{t()('Buy')}</a> · <a href="/shop/prepaid">{t()('Top up account')}</a></p>
			</div>
		</section>
	</aside>
</div>
