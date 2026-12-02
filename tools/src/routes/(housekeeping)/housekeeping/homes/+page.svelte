<script lang="ts">
	import SectionIndex from '#lib/housekeeping/SectionIndex.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
</script>

<SectionIndex title={t()('Home shop')} subtitle={t()('Sticker categories and the items for sale in player homes.')} icon="homes" resources={data.resources} />
