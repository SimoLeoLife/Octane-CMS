<script lang="ts">
	import ArticleForm from '#lib/housekeeping/ArticleForm.svelte';
	import Icon from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ActionData, PageData } from './$types';

	let { data, form }: { data: PageData; form: ActionData } = $props();
	const t = useTranslator();
</script>

<PageHead title={t()('Write an article')}>
	{#snippet actions()}<a href="/housekeeping/articles" class="hk-btn"><Icon name="back" />{t()('News')}</a>{/snippet}
</PageHead>
<ArticleForm values={form?.values ?? { title: '', slug: '', short_story: '', full_story: '', can_comment: true, tags: [], category_id: null }} errors={form?.errors ?? {}} tags={data.tags} categories={data.categories} />
