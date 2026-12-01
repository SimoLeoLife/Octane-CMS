<script lang="ts">
	import Reception from '../components/reception/Reception.svelte';
	import type { HomeData } from '#lib/theme.ts';

	/** The front page: the Octane client's login screen; its Hotel News window loads the articles (/api/news). */
	let { data }: { data: HomeData } = $props();
</script>

<svelte:head><title>{data.site.hotelName}</title></svelte:head>

<Reception {data} />
