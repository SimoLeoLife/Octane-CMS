<script lang="ts">
	import ContentCard from '#theme/components/ContentCard.svelte';
	import GroupList from '#theme/components/GroupList.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { TeamsData } from '#lib/theme.ts';

	let { data }: { data: TeamsData } = $props();
	const t = useTranslator();
</script>

<svelte:head><title>{t()('Teams')} - {data.site.hotelName}</title></svelte:head>

<div class="col-span-12">
	<ContentCard icon="friends-icon" title={t()('Teams')} subtitle={t()('The teams of :hotel', { hotel: data.site.hotelName })}>
		{#if data.groups.length === 0}<p class="text-gray-500">{t()('There is currently nothing to show here')}</p>{/if}
	</ContentCard>
</div>

<GroupList groups={data.groups} imager={data.site.avatarImager} badges={data.site.badgesPath} />
