<script lang="ts" module>
	export interface NewsItem {
		id: number;
		title: string;
		body: string;
		image: string | null;
		linkText: string;
		linkUrl: string;
	}
</script>

<script lang="ts">
	import { goto } from '$app/navigation';
	import { useTranslator } from '#lib/i18n.ts';
	import { draggable } from './draggable';
	import T from './T.svelte';

	/** The client's "Hotel News" window: one item at a time, on to the next every ten seconds, with a pager. */
	let { items, dragHint }: { items: NewsItem[]; dragHint: string } = $props();

	const translate = useTranslator();
	const t = $derived(translate());
	const AUTO_ADVANCE_MS = 10000;

	let index = $state(0);
	let tick = $state(0);
	const current = $derived(items[Math.min(index, items.length - 1)]);

	$effect(() => {
		void tick;
		void index;
		if (items.length < 2) return;
		const timer = window.setTimeout(() => (index = (index + 1) % items.length), AUTO_ADVANCE_MS);
		return () => window.clearTimeout(timer);
	});

	const previous = () => {
		index = (index - 1 + items.length) % items.length;
		tick++;
	};
	const next = () => {
		index = (index + 1) % items.length;
		tick++;
	};
	let hideImage = $state(false);
	$effect(() => {
		void current;
		hideImage = false;
	});
</script>

<div class="login-news-stack" use:draggable={'news'}>
	{#key current.id}
		<div class="news-card-wrapper">
			<div class="octane-login-card octane-card-shell octane-news-card">
				<div class="card-title octane-card-header-shell login-drag-handle" title={dragHint}>
					<span class="octane-card-title"><T text={t('Hotel News')} /></span>
				</div>
				<div class="card-body octane-card-content-shell news-body">
					{#if current.image && !hideImage}
						<div class="news-image"><img src={current.image} alt={current.title || 'news'} onerror={() => (hideImage = true)} /></div>
					{/if}
					<div class="news-headline">{current.title}</div>
					{#if current.body}<div class="news-text">{current.body}</div>{/if}
					<div class="news-footer">
						{#if current.linkText && current.linkUrl}
							<button type="button" class="ok-button news-link-button" onclick={() => goto(current.linkUrl)}><T text={current.linkText} /></button>
						{:else}
							<span></span>
						{/if}
						{#if items.length > 1}
							<div class="news-pager">
								<button type="button" class="arrow-btn" aria-label={t('Previous news')} onclick={previous}>&lsaquo;</button>
								<span class="news-counter">{index + 1}/{items.length}</span>
								<button type="button" class="arrow-btn" aria-label={t('Next news')} onclick={next}>&rsaquo;</button>
							</div>
						{/if}
					</div>
				</div>
			</div>
		</div>
	{/key}
</div>
