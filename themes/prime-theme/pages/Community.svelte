<script lang="ts">
	import { useTranslator } from '#lib/i18n.ts';
	import type { CommunityData } from '#lib/theme.ts';
	import { formatDate, formatNumber } from '../components/prime';
	import { articleHref, displayTitle, limit, newsImage, profileHref } from '../components/community-1';

	/**
	 * The community overview (community/index.blade.php, "Unity"): the hero with the community around its core, the
	 * shortcuts, the player and news search, the recommended news, and beside them who is online, the top five,
	 * the busy rooms, the popular tags, friends online and the vacancies.
	 */
	let { data }: { data: CommunityData } = $props();

	const translate = useTranslator();
	const t = $derived(translate());
	const hotel = $derived(data.site.hotelName);
	const number = (value: number) => formatNumber(data.locale, value);
	const avatar = (look: string) => `${data.site.avatarImager}${look}&direction=2&head_direction=2&size=m&gesture=sml`;
	const head = (look: string) => `${data.site.avatarImager}${look}&headonly=1&direction=2&head_direction=2&gesture=sml`;
	const circle = $derived(data.top.slice(0, 4));
	const found = $derived(data.search);
	const month = (iso: string | null) => formatDate(data.locale, iso, { month: 'short' });
	const dayOfMonth = (iso: string | null) => formatDate(data.locale, iso, { day: '2-digit' });
</script>

<svelte:head><title>{t('Community')} - {hotel}</title></svelte:head>

<div class="hp-unity-community-bg" aria-hidden="true"></div>

<div class="hp-unity-community hp-prime-page">
	<section class="hp-unity-hero">
		<div class="hp-unity-hero__content">
			<span class="hp-unity-kicker"><i></i> {t(':hotel Community', { hotel })}</span>
			<h1>{t('Together, a hotel becomes a')} <strong>{t('community.')}</strong></h1>
			<p>{t('Discover new screenshots, get to know the team and stay informed about everything that moves the residents of :hotel right now.', { hotel })}</p>

			<div class="hp-unity-hero__actions">
				<a class="hp-unity-button hp-unity-button--primary" href="/community/photos">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.4-2h7.2L17 7h3a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Zm8 3.2A3.8 3.8 0 1 0 12 17.8a3.8 3.8 0 0 0 0-7.6Zm0 2A1.8 1.8 0 1 1 12 15.8a1.8 1.8 0 0 1 0-3.6Z" /></svg>
					{t('Community photos')}
				</a>
				<a class="hp-unity-button hp-unity-button--ghost" href="/community/staff">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm-8 9a8 8 0 0 1 16 0H4Z" /></svg>
					{t('Our team')}
				</a>
			</div>

			<div class="hp-unity-stats" aria-label={t('Community statistics')}>
				<div><strong>{number(data.online)}</strong><span>{t('online right now')}</span></div>
				{#if data.top[0]}<div><strong>{number(data.top[0].score)}</strong><span>{t('top achievement score')}</span></div>{/if}
				{#if data.rooms.length}<div><strong>{number(data.rooms[0].users)}</strong><span>{t('in the busiest room')}</span></div>{/if}
			</div>
		</div>

		<div class="hp-unity-hero__visual" aria-label={t('Active :hotel community', { hotel })}>
			<div class="hp-unity-orbit hp-unity-orbit--outer"></div>
			<div class="hp-unity-orbit hp-unity-orbit--inner"></div>
			<div class="hp-unity-community-core">
				<span>UNITY</span>
				<strong>{t('Community')}</strong>
				<small>{t('Active together')}</small>
			</div>

			{#each circle as player, index (player.username)}
				<a class={`hp-unity-avatar hp-unity-avatar--${index + 1}`} href={profileHref(player.username)} title={player.username}>
					<span class="hp-unity-avatar__portrait">
						{#if player.look}<img src={avatar(player.look)} alt={player.username} />{:else}<b>{player.username.slice(0, 1).toUpperCase()}</b>{/if}
					</span>
					<small>{player.username}</small>
				</a>
			{:else}
				<div class="hp-unity-avatar hp-unity-avatar--1"><span class="hp-unity-avatar__portrait"><b>{hotel.slice(0, 1).toUpperCase()}</b></span><small>{hotel}</small></div>
				<div class="hp-unity-avatar hp-unity-avatar--2"><span class="hp-unity-avatar__portrait"><b>P</b></span><small>Prime</small></div>
				<div class="hp-unity-avatar hp-unity-avatar--3"><span class="hp-unity-avatar__portrait"><b>U</b></span><small>Unity</small></div>
			{/each}
		</div>
	</section>

	<section class="hp-unity-shortcuts" aria-label={t('Community areas')}>
		<a href="/community/photos">
			<span class="hp-unity-shortcut__icon">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h3l1.4-2h7.2L17 6h3a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Zm8 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z" /></svg>
			</span>
			<span><strong>{t('Photos')}</strong><small>{t('Moments from the hotel')}</small></span>
			<i>→</i>
		</a>
		<a href="/community/staff">
			<span class="hp-unity-shortcut__icon">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 11A3.5 3.5 0 1 0 8.5 4a3.5 3.5 0 0 0 0 7Zm7-1a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM2 20a6.5 6.5 0 0 1 13 0H2Zm12.8 0a7.8 7.8 0 0 0-2.1-5.4A5.5 5.5 0 0 1 22 18.5V20h-7.2Z" /></svg>
			</span>
			<span><strong>{t('Team')}</strong><small>{t('The people behind :hotel', { hotel })}</small></span>
			<i>→</i>
		</a>
		<a href="/leaderboard">
			<span class="hp-unity-shortcut__icon">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8v3h4v3c0 3-2 5-5 5.7V17h3v3H6v-3h3v-2.3C6 14 4 12 4 9V6h4V3Zm-2 5v1c0 1.4.8 2.6 2 3V8H6Zm10 4c1.2-.4 2-1.6 2-3V8h-2v4Z" /></svg>
			</span>
			<span><strong>{t('Leaderboards')}</strong><small>{t('The best at a glance')}</small></span>
			<i>→</i>
		</a>
		<a href="/community/rooms">
			<span class="hp-unity-shortcut__icon">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10h-6v-6H9v6H3V10Zm4 0h10l-5-4-5 4Z" /></svg>
			</span>
			<span><strong>{t('Rooms')}</strong><small>{t('Lively meeting places')}</small></span>
			<i>→</i>
		</a>
	</section>

	<section class="hp-unity-activity" aria-label={t('Search')}>
		<div class="hp-unity-section-heading">
			<div><span>{t('Find new friends')}</span><h2>{t('Search players and news')}</h2></div>
			{#if found}<a href="/community">{t('Clear')} →</a>{/if}
		</div>

		<form method="GET" action="/community" class="hp-community-search" role="search">
			<label>
				<span aria-hidden="true">⌕</span>
				<input type="search" name="q" value={data.query} minlength="2" maxlength="50" placeholder={t('Search')} aria-label={t('Search')} autocomplete="off" />
			</label>
			<button type="submit" class="hp-unity-button hp-unity-button--primary">{t('Search')}</button>
		</form>

		{#if found}
			<p class="hp-community-search__count">{t(':count results for ":search"', { count: found.users.length + found.articles.length, search: found.text })}</p>
			<div class="hp-unity-activity__grid">
				{#each found.users as user (user.username)}
					<article class="hp-unity-activity__item hp-unity-activity__item--user">
						<span class="hp-unity-activity__symbol hp-community-head"><img src={head(user.look)} alt="" loading="lazy" /></span>
						<div>
							<strong><i class={['hp-community-dot', user.online && 'is-online']}></i><a class="hp-community-link" href={profileHref(user.username)}>{user.username}</a></strong>
							<p>{user.motto}</p>
						</div>
					</article>
				{/each}
				{#each found.articles as article (article.slug)}
					<article class="hp-unity-activity__item hp-unity-activity__item--news">
						<span class="hp-unity-activity__symbol">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13a2 2 0 0 1 2 2v12h1a1 1 0 0 0 1-1V7h2v9a3 3 0 0 1-3 3H6a4 4 0 0 1-4-4V5a2 2 0 0 1 2-2Zm2 4v2h9V7H6Zm0 5v2h9v-2H6Z" /></svg>
						</span>
						<div>
							<strong><a class="hp-community-link" href={articleHref(article.slug)}>{displayTitle(article.title)}</a></strong>
							<p>{limit(article.shortStory, 90)}</p>
						</div>
					</article>
				{/each}
				{#if !found.users.length && !found.articles.length}
					<div class="hp-unity-panel-empty"><strong>{t('No results found.')}</strong></div>
				{/if}
			</div>
		{/if}
	</section>

	<section class="hp-unity-discover">
		<div class="hp-unity-photos-panel">
			<div class="hp-unity-section-heading">
				<div><span>{t('New at :hotel', { hotel })}</span><h2>{t('Recommended news')}</h2></div>
				<a href="/community/articles">{t('All news')} →</a>
			</div>

			<div class="hp-unity-photo-grid">
				{#each data.news as article, index (article.id)}
					<a class={['hp-unity-photo-card', index === 0 && 'hp-unity-photo-card--featured']} href={articleHref(article.slug)}>
						<img src={newsImage(article.image)} alt={article.title} />
						<span class="hp-unity-photo-card__shade"></span>
						<span class="hp-unity-photo-card__meta">
							<strong>{limit(displayTitle(article.title), 46)}</strong>
							<small>{formatDate(data.locale, article.createdAt)} · {article.author?.username ?? hotel}</small>
						</span>
					</a>
				{:else}
					<div class="hp-unity-empty hp-unity-empty--news">
						<span>📰</span>
						<strong>{t('There is currently no articles')}</strong>
						<p>{t('As soon as the team publishes news, it appears right here.')}</p>
						<a href="/community/articles">{t('All news')}</a>
					</div>
				{/each}
			</div>
		</div>

		<aside class="hp-unity-news-panel">
			<div class="hp-unity-section-heading hp-unity-section-heading--stacked">
				<div><span>{t('Hotel & community')}</span><h2>{t('Right now')}</h2></div>
				<a href="/leaderboard">{t('Leaderboards')} →</a>
			</div>

			<div class="hp-unity-live-card">
				<span class="hp-unity-live-card__pulse"></span>
				<div>
					<small>{t('In the hotel now')}</small>
					<strong>{t(':count players online', { count: number(data.online) })}</strong>
				</div>
				<a href="/game/nitro">{t('Join')}</a>
			</div>

			<div class="hp-unity-panel-block">
				<div class="hp-unity-panel-block__head">
					<span>{t('Top 5 :hotel', { hotel })}</span>
					<a href="/leaderboard">{t('Achievement points')}</a>
				</div>
				<div class="hp-unity-room-list">
					{#each data.top as player, index (player.username)}
						<a class="hp-unity-room-item" href={profileHref(player.username)}>
							<span class="hp-unity-room-item__icon">{index + 1}</span>
							<span>
								<strong>{player.username}</strong>
								<small>{player.online ? t('Online') : t('Offline')}</small>
							</span>
							<b>{number(player.score)}</b>
						</a>
					{:else}
						<div class="hp-unity-panel-empty hp-unity-panel-empty--compact"><strong>{t('No players yet')}</strong></div>
					{/each}
				</div>
			</div>

			<div class="hp-unity-panel-block">
				<div class="hp-unity-panel-block__head">
					<span>{t('Popular rooms')}</span>
					<a href="/community/rooms">{t('All rooms')}</a>
				</div>
				<div class="hp-unity-room-list">
					{#each data.rooms as room (room.id)}
						<a class="hp-unity-room-item" href={`/game/nitro?room=${room.id}`}>
							<span class="hp-unity-room-item__icon">⌂</span>
							<span>
								<strong>{limit(room.name || t('Community room'), 34)}</strong>
								<small>{t('by :name', { name: room.owner || hotel })}</small>
							</span>
							<b>{t(':count online', { count: number(room.users) })}</b>
						</a>
					{:else}
						<div class="hp-unity-panel-empty hp-unity-panel-empty--compact"><strong>{t('There are no rooms with visitors right now.')}</strong></div>
					{/each}
				</div>
			</div>

			{#if data.user}
				<div class="hp-unity-panel-block">
					<div class="hp-unity-panel-block__head">
						<span>{t('Online Friends')}</span>
						<a href={profileHref(data.user.username)}>{t('My profile')}</a>
					</div>
					{#if data.friends.length}
						<div class="hp-community-friends">
							{#each data.friends as friend (friend.username)}
								<a href={profileHref(friend.username)} title={friend.username}>
									<img src={head(friend.look)} alt="" loading="lazy" />
									<small>{friend.username}</small>
								</a>
							{/each}
						</div>
					{:else}
						<div class="hp-unity-panel-empty hp-unity-panel-empty--compact"><strong>{t('None of your friends are online right now.')}</strong></div>
					{/if}
				</div>
			{/if}

			<div class="hp-unity-panel-block">
				<div class="hp-unity-panel-block__head">
					<span>{t('Popular tags')}</span>
					<a href="/community/tags">{t('View more tags')}</a>
				</div>
				{#if data.tags.length}
					<div class="hp-community-tags">
						{#each data.tags as tag (tag.tag)}
							<a href={`/community/tags?tag=${encodeURIComponent(tag.tag)}`}>{tag.tag} <span>{tag.count}</span></a>
						{/each}
					</div>
				{:else}
					<div class="hp-unity-panel-empty hp-unity-panel-empty--compact"><strong>{t('Nobody has added a tag yet.')}</strong></div>
				{/if}
			</div>

			{#if data.user}
				<div class="hp-unity-panel-block hp-unity-panel-block--news">
					<div class="hp-unity-panel-block__head">
						<span>{t(':hotel vacancies', { hotel })}</span>
						<a href="/community/vacancies">{t('Apply')}</a>
					</div>
					<div class="hp-unity-news-list hp-unity-news-list--compact">
						<a href="/community/vacancies" class="hp-unity-news-item">
							<span class="hp-unity-news-item__date"><strong>{data.vacancies}</strong><small>{t('open')}</small></span>
							<span><small>{t('Join the team')}</small><strong>{t('Available vacancies')}</strong></span>
							<i>→</i>
						</a>
					</div>
				</div>
			{/if}

			{#if data.news.length}
				<div class="hp-unity-panel-block hp-unity-panel-block--news">
					<div class="hp-unity-panel-block__head">
						<span>{t('News')}</span>
						<a href="/community/articles">{t('All news')}</a>
					</div>
					<div class="hp-unity-news-list hp-unity-news-list--compact">
						{#each data.news.slice(0, 2) as article (article.id)}
							<a href={articleHref(article.slug)} class="hp-unity-news-item">
								<span class="hp-unity-news-item__date">
									<strong>{dayOfMonth(article.createdAt) || '—'}</strong>
									<small>{month(article.createdAt) || t('New')}</small>
								</span>
								<span>
									<small>{t('Community news')}</small>
									<strong>{limit(displayTitle(article.title), 46)}</strong>
								</span>
								<i>→</i>
							</a>
						{/each}
					</div>
				</div>
			{/if}
		</aside>
	</section>
</div>

<style>
	/* The search, friends and tags are CMS features Prime's overview did not have: drawn in the Unity look. */
	.hp-community-search {
		display: flex;
		gap: 10px;
		margin-bottom: 14px;
	}

	.hp-community-search label {
		flex: 1;
		display: flex;
		align-items: center;
		gap: 10px;
		min-width: 0;
		height: 48px;
		padding: 0 14px;
		border-radius: 14px;
		border: 1px solid rgba(255, 255, 255, 0.085);
		background: rgba(0, 0, 0, 0.22);
		color: #9eaa9b;
	}

	.hp-community-search input {
		flex: 1;
		min-width: 0;
		height: 100%;
		border: 0;
		outline: none;
		background: transparent;
		color: #f7fbf3;
		font: inherit;
		font-weight: 800;
	}

	.hp-community-search input::placeholder {
		color: rgba(247, 251, 243, 0.42);
	}

	.hp-community-search label:focus-within {
		border-color: rgba(var(--prime-accent-rgb), 0.38);
	}

	.hp-community-search button {
		border: 0;
		cursor: pointer;
		font-family: inherit;
	}

	.hp-community-search__count {
		margin: 0 0 12px;
		color: #9eaa9b;
		font-size: 13px;
		font-weight: 800;
	}

	/* A search result is one link over the whole card (the Unity cards are articles). */
	.hp-unity-activity__item {
		position: relative;
	}

	.hp-community-link {
		color: inherit;
		text-decoration: none;
	}

	.hp-community-link::after {
		content: '';
		position: absolute;
		inset: 0;
		border-radius: inherit;
	}

	.hp-unity-activity__item:hover {
		border-color: rgba(var(--prime-accent-rgb), 0.28);
	}

	.hp-community-head {
		overflow: hidden;
	}

	/* A head-only picture has its head low in the frame: lift it so the whole head shows. */
	.hp-community-head img {
		width: 100%;
		height: 100%;
		object-fit: none;
		object-position: center -20px;
		image-rendering: pixelated;
	}

	.hp-community-dot {
		display: inline-block;
		width: 8px;
		height: 8px;
		margin-right: 6px;
		border-radius: 50%;
		background: #6b756c;
		vertical-align: middle;
	}

	.hp-community-dot.is-online {
		background: var(--prime-accent);
		box-shadow: 0 0 10px rgba(var(--prime-accent-rgb), 0.8);
	}

	.hp-community-friends {
		display: flex;
		flex-wrap: wrap;
		gap: 8px;
	}

	.hp-community-friends a {
		width: 62px;
		display: flex;
		flex-direction: column;
		align-items: center;
		color: #dfe8dd;
		text-decoration: none;
		font-size: 11px;
		font-weight: 850;
	}

	.hp-community-friends img {
		width: 54px;
		height: 54px;
		object-fit: none;
		object-position: center -13px;
		border-radius: 14px;
		background: rgba(255, 255, 255, 0.04);
		image-rendering: pixelated;
	}

	.hp-community-friends small {
		max-width: 100%;
		overflow: hidden;
		text-overflow: ellipsis;
		white-space: nowrap;
	}

	.hp-community-tags {
		display: flex;
		flex-wrap: wrap;
		gap: 7px;
	}

	.hp-community-tags a {
		display: inline-flex;
		align-items: center;
		gap: 6px;
		height: 30px;
		padding: 0 11px;
		border-radius: 999px;
		border: 1px solid rgba(255, 255, 255, 0.075);
		background: rgba(255, 255, 255, 0.045);
		color: #edf5e8;
		text-decoration: none;
		font-size: 12px;
		font-weight: 900;
		transition: 0.18s ease;
	}

	.hp-community-tags a:hover {
		border-color: rgba(var(--prime-accent-rgb), 0.3);
		color: var(--prime-accent-hover);
	}

	.hp-community-tags span {
		opacity: 0.55;
		font-size: 11px;
	}

	@media (max-width: 640px) {
		.hp-community-search {
			flex-direction: column;
		}
	}
</style>
