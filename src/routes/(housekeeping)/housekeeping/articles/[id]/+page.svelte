<script lang="ts">
	import ArticleForm from '#lib/housekeeping/ArticleForm.svelte';
	import Flash from '#lib/housekeeping/Flash.svelte';
	import Icon from '#lib/housekeeping/Icon.svelte';
	import PageHead from '#lib/housekeeping/PageHead.svelte';
	import { useTranslator } from '#lib/i18n.ts';
	import type { ActionData, PageData } from './$types';

	let { data, form }: { data: PageData; form: ActionData } = $props();
	const t = useTranslator();
</script>

<PageHead title={t()('Edit article')} subtitle={data.article.title}>
	{#snippet actions()}
		<a href="/housekeeping/articles" class="hk-btn"><Icon name="back" />{t()('News')}</a>
		<a href={`/community/article/${data.article.slug}`} target="_blank" class="hk-btn"><Icon name="external" />{t()('View on the site')}</a>
	{/snippet}
</PageHead>
<Flash success={data.saved && !form ? t()('The article has been saved.') : null} />
<ArticleForm values={form?.values ?? { title: data.article.title, slug: data.article.slug, short_story: data.article.short_story, full_story: data.article.full_story, can_comment: data.article.can_comment, tags: data.article.tags, category_id: data.article.category_id }} errors={form?.errors ?? {}} image={data.article.image} tags={data.tags} categories={data.categories} />
