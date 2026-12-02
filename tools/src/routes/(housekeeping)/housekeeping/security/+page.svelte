<script lang="ts">
	import SectionIndex from '#lib/housekeeping/SectionIndex.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { PageData } from './$types';

	let { data }: { data: PageData } = $props();
	const t = useTranslator();
</script>

<SectionIndex title={t()('Word filter & beta codes')} subtitle={t()('Words that are not allowed and the codes for a closed registration.')} icon="security" resources={data.resources} />
