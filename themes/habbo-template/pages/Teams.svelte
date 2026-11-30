<script lang="ts">
	import CommunityTabs from '#theme/components/CommunityTabs.svelte';
	import GroupList from '#theme/components/GroupList.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { TeamsData } from '#lib/theme.ts';

	/** The teams in the hotel look: a hotel box per group, a card per member. */
	let { data }: { data: TeamsData } = $props();
	const t = useTranslator();
	const hotel = $derived(data.site.hotelName);
</script>

<svelte:head><title>{t()('Teams')} - {hotel}</title></svelte:head>

<CommunityTabs />

<header class="hb-static hb-page-head">
	<h1 class="hb-condensed">{t()('Teams')}</h1>
	<p>{t()('The teams of :hotel', { hotel })}</p>
</header>

{#if data.groups.length === 0}<p class="hb-empty col-span-12">{t()('There is currently nothing to show here')}</p>{/if}

<GroupList groups={data.groups} imager={data.site.avatarImager} badges={data.site.badgesPath} />
