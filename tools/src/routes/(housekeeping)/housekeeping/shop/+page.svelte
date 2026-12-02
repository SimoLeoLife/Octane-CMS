<script lang="ts">
	import SectionIndex from '#lib/housekeeping/SectionIndex.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
</script>

<SectionIndex title={t()('Shop')} subtitle={t()('Categories, items, packages, vouchers and PayPal top-ups.')} icon="shop" resources={data.resources} extra={[{ href: '/housekeeping/shop/paypal', title: 'PayPal top-ups' }]} />
