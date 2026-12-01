<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import type { HomeData } from '#lib/theme.ts';

	/**
	 * habbo-origins' front page: a banner, blocks about the hotel (each with a picture from the Theme settings), a
	 * highlighted block, and Hotel Today with the latest articles beside the credits and club blocks.
	 */
	let { data }: { data: HomeData } = $props();
	const translate = useTranslator();
	const t = $derived(translate());
	const look = $derived(data.themeSettings['habbo-origins'] ?? {});
	const hotel = $derived(data.site.hotelName);

	const sections = $derived([
		{ title: t('Welcome to :hotel!', { hotel }), text: t(':hotel is a virtual hotel where you hang out with your friends, meet new people, decorate your own rooms and join all kinds of games and events.', { hotel }), image: look.section_image_1, side: 'ho-right' },
		{ title: t('More than just a game'), text: t('Build your own rooms and invite your friends over for a chat. There is plenty of furni to choose from to make every room your own.'), image: look.section_image_2, side: 'ho-left' },
		{ title: t('Help and safety'), text: t('Something wrong, or did someone break the rules? Use the help button in the hotel and a moderator will help you as soon as possible.'), image: look.section_image_3, side: 'ho-right' },
		{ title: t('Questions?'), text: t('Most answers are in the help center: have a look there first.'), image: look.section_image_4, side: 'ho-left' }
	]);

	type Article = { id: number; slug: string; title: string; image: string; summary?: string; date?: string | null };
	const articles = $derived((data.articles as Article[]).slice(0, 6));
	const date = (value: string | null | undefined) => (value ? new Date(value).toLocaleDateString(data.locale, { day: 'numeric', month: 'short', year: 'numeric' }) : '');
</script>

<svelte:head><title>{t('Welcome to :hotel!', { hotel })}</title></svelte:head>

{#if look.header_banner}
	<div class="ho-banner"><img src={look.header_banner} alt="" /></div>
{/if}

<div class="ho-home">
	<div class="ho-sections">
		{#each sections as section, index (index)}
			<section class="ho-section">
				<h2 class="ho-title">{section.title}</h2>
				{#if section.image}<img class={['ho-section-image', section.side]} src={section.image} alt="" />{/if}
				<p>{section.text}</p>
			</section>
		{/each}

		<section class="ho-highlight">
			<h2 class="ho-title">{t('Join the community')}</h2>
			<p>{t('Events, competitions and polls every week: keep an eye on the news and take part!')} <a href="/community">{t('Community')}</a></p>
		</section>
	</div>

	<div>
		<section class="ho-today" aria-labelledby="ho-today-title">
			<div class="ho-today-head"><h2 id="ho-today-title" class="ho-today-title">{t(':hotel Today', { hotel })}</h2></div>
			<div class="ho-today-list">
				{#each articles as article (article.id)}
					<a class="ho-article" href={`/community/article/${encodeURIComponent(article.slug)}`}>
						{#if article.image}<img class="ho-article-image" src={/^(https?:)?\/\/|^\//.test(article.image) ? article.image : `/storage/${article.image}`} alt="" />{:else}<span class="ho-article-image"></span>{/if}
						<span>
							<span class="ho-article-title block">{article.title}</span>
							{#if article.date}<span class="ho-article-date block">{date(article.date)}</span>{/if}
							{#if article.summary}<span class="ho-article-summary">{article.summary}</span>{/if}
						</span>
					</a>
				{:else}
					<p class="p-3">{t('There is no news yet.')}</p>
				{/each}
			</div>
			<a class="ho-today-more" href="/community/articles">{t('All news')}</a>
		</section>

		<section class="ho-section ho-credits">
			{#if look.section_image_5}<img class="ho-section-image ho-right" src={look.section_image_5} alt="" />{/if}
			<p>{t('Credits buy furni and games in :hotel. Diamonds and duckets get you even more.', { hotel })}</p>
			<div class="clear-both"></div>
			{#if look.section_image_6}<img class="ho-section-image ho-left" src={look.section_image_6} alt="" />{/if}
			<p>{t('Join the club for exclusive furni, clothes and commands.')} <a class="underline" href="/shop">{t('Shop')}</a></p>
		</section>
	</div>
</div>
