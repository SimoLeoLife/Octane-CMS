<x-app-layout>
    @push('title', $article->title)

    @php
        $imageUrl = function ($article) {
            $image = (string) ($article->image ?? '');
            if ($image === '') return asset('assets/images/dusk/background_image.png');
            if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) return $image;
            if (\Illuminate\Support\Str::startsWith($image, ['/assets', 'assets'])) return asset(ltrim($image, '/'));
            if (\Illuminate\Support\Str::startsWith($image, ['/storage', 'storage'])) return asset(ltrim($image, '/'));
            return asset('storage/' . ltrim($image, '/'));
        };
        $displayTitle = function ($title) { $title = trim((string) $title); return $title === mb_strtoupper($title, 'UTF-8') ? \Illuminate\Support\Str::headline(mb_strtolower($title, 'UTF-8')) : $title; };
        $hasViewsColumn = \Illuminate\Support\Facades\Schema::hasColumn('website_articles', 'views');
        $views = $hasViewsColumn ? (int) ($article->views ?? 0) : 0;
        $commentsCount = isset($article->comments_count) ? (int) $article->comments_count : $article->comments()->count();
        $reactionsCount = isset($article->reactions_count) ? (int) $article->reactions_count : $article->reactions()->count();
        $words = str_word_count(strip_tags($article->full_story ?? ''));
        $readingMinutes = max(1, (int) ceil($words / 180));
        $author = $article->user;
        $heroFallback = asset('assets/images/articles/lpromo_gen_staff_1.png');
        $articleBody = preg_replace('/<(\/?)h1\b([^>]*)>/i', '<$1h2$2>', (string) ($article->full_story ?? ''));
    @endphp

    <style>
        :root{--hp-prime:var(--prime-accent-hover);--hp-prime-2:var(--prime-accent-strong);--hp-panel:rgba(10,22,13,.88);--hp-panel-soft:rgba(16,31,19,.74);--hp-line:rgba(var(--prime-accent-rgb),.14);--hp-line-soft:rgba(255,255,255,.075);--hp-text:#f7fbf3;--hp-muted:rgba(247,251,243,.66);--hp-blue:#56bfff}
        .hp-article-bg{position:fixed;inset:0;z-index:0;pointer-events:none;background:radial-gradient(circle at 14% 18%,rgba(var(--prime-accent-rgb),.12),transparent 34%),linear-gradient(180deg,rgba(5,9,6,.34),rgba(4,7,5,.74)),url('/assets/images/dusk/background_image.png') center top/cover no-repeat;opacity:.64;filter:saturate(.76) blur(1.4px)}.hp-article-bg:after{content:'';position:absolute;inset:0;background:rgba(0,0,0,.48)}.hp-article-wrap{position:relative;z-index:2;width:min(100% - 32px,1240px);margin:0 auto;padding:166px 0 170px;color:var(--hp-text)}.hp-back{display:inline-flex;align-items:center;gap:8px;margin:0 0 22px;color:rgba(247,251,243,.74);font-size:13px;font-weight:900;text-decoration:none}.hp-back:hover{color:var(--hp-prime)}
        .hp-hero{position:relative;overflow:hidden;min-height:485px;border-radius:30px;border:1px solid rgba(86,191,255,.18);background:#07100b;box-shadow:0 34px 105px rgba(0,0,0,.45),inset 0 1px rgba(255,255,255,.035)}.hp-hero-bg{position:absolute;inset:0;background-repeat:no-repeat!important;background-size:cover!important;background-position:center right!important;filter:saturate(1.05) contrast(1.05);transform:scale(1.01);transition:transform .35s ease}.hp-hero:hover .hp-hero-bg{transform:scale(1.035)}.hp-hero:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(3,8,12,.94) 0%,rgba(3,8,12,.76) 42%,rgba(3,8,12,.20) 70%,rgba(3,8,12,.04) 100%),linear-gradient(0deg,rgba(0,0,0,.62),rgba(0,0,0,.04) 58%)}.hp-hero-body{position:absolute;z-index:2;left:58px;right:58px;bottom:56px;max-width:920px}.hp-label{display:inline-flex;align-items:center;height:30px;padding:0 13px;border-radius:999px;background:var(--hp-blue);color:#031019;font-size:11px;font-weight:950;text-transform:uppercase;letter-spacing:.05em}.hp-hero h1{margin:20px 0 18px;font-size:clamp(48px,5.6vw,82px);line-height:.93;letter-spacing:-.065em;font-weight:950}.hp-hero p{margin:0 0 24px;color:rgba(255,255,255,.84);font-size:18px;line-height:1.5;font-weight:800}.hp-meta{display:flex;flex-wrap:wrap;gap:22px;color:rgba(255,255,255,.78);font-size:12px;font-weight:900}
        .hp-article-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:30px;margin-top:30px;align-items:start}.hp-card{border-radius:24px;border:1px solid var(--hp-line);background:var(--hp-panel);box-shadow:0 28px 82px rgba(0,0,0,.34),inset 0 1px rgba(255,255,255,.025)}.hp-content{padding:36px 40px;color:rgba(247,251,243,.84);font-size:15px;line-height:1.82;font-weight:650;max-width:760px;min-height:auto}.hp-content h1,.hp-content h2,.hp-content h3{color:#fff;letter-spacing:-.03em;line-height:1.1}.hp-content a{color:#62c7ff;font-weight:900}.hp-content ul{padding-left:24px}.hp-content li{margin:.35rem 0}.hp-sidebar{display:grid;gap:18px}.hp-side-card{padding:22px}.hp-side-title{margin:0 0 14px;color:var(--hp-prime);text-transform:uppercase;font-size:12px;font-weight:950;letter-spacing:.08em}.hp-author-row{display:flex;gap:16px;align-items:center}.hp-author-avatar{position:relative;width:76px;height:72px;flex:0 0 76px;border-radius:20px;background:rgba(var(--prime-accent-rgb),.09);border:1px solid rgba(var(--prime-accent-rgb),.16);overflow:hidden}.hp-author-avatar img{position:absolute;left:50%;bottom:-18px;transform:translateX(-50%);width:auto!important;height:auto!important;max-width:none!important;max-height:none!important;image-rendering:pixelated}.hp-author-name{font-size:21px;font-weight:950;line-height:1.05}.hp-author-rank{margin-top:6px;color:rgba(247,251,243,.72);font-size:13px;font-weight:850}.hp-side-btn{margin-top:14px;height:40px;border-radius:14px;display:grid;place-items:center;background:rgba(var(--prime-accent-rgb),.12);border:1px solid rgba(var(--prime-accent-rgb),.18);color:var(--hp-prime);text-decoration:none;text-transform:uppercase;font-size:11px;font-weight:950}
        .hp-more-list{display:flex;flex-direction:column;gap:10px}.hp-more-item{display:grid;grid-template-columns:92px 1fr;gap:13px;align-items:center;color:#fff;text-decoration:none;padding:12px;border-radius:15px;background:rgba(255,255,255,.035);border:1px solid transparent;transition:.18s ease}.hp-more-item:hover{transform:translateY(-2px);background:rgba(255,255,255,.055);border-color:rgba(var(--prime-accent-rgb),.16)}.hp-more-item img{width:92px;height:64px;border-radius:12px;object-fit:cover}.hp-more-item strong{font-size:13px;line-height:1.12}.hp-more-item small{display:block;margin-top:3px;color:rgba(247,251,243,.55);font-weight:850}.hp-all-news{height:42px;border-radius:14px;display:grid;place-items:center;background:rgba(var(--prime-accent-rgb),.13);border:1px solid rgba(var(--prime-accent-rgb),.18);color:var(--hp-prime);text-decoration:none;text-transform:uppercase;font-size:11px;font-weight:950;margin-top:12px}
        .hp-section{margin-top:18px;padding:24px 26px;overflow:visible}.hp-reaction-panel{position:relative;z-index:60;overflow:visible}.hp-comment-panel{position:relative;z-index:1}.hp-section-head{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:16px}.hp-section h2{margin:0;font-size:25px;letter-spacing:-.04em;text-transform:none!important}.hp-muted{color:rgba(247,251,243,.58);font-size:13px;font-weight:800}.hp-reaction-panel .hp-reactions-root,.hp-comment-panel .hp-comments-root{margin:0!important}@media(max-width:980px){.hp-article-wrap{width:min(100% - 22px,1240px);padding-top:132px;padding-bottom:140px}.hp-article-grid{grid-template-columns:1fr}.hp-hero{min-height:390px}.hp-hero-body{left:28px;right:28px;bottom:32px}.hp-content{padding:24px;max-width:none}}@media(max-width:640px){.hp-hero h1{font-size:38px}.hp-meta{gap:10px}.hp-hero{min-height:430px}}
    </style>

    <div class="hp-article-bg"></div>
    <div class="hp-article-wrap">
        <a href="{{ route('article.index') }}" class="hp-back">← Zurück zu den News</a>

        <section class="hp-hero">
            <div class="hp-hero-bg" style="background-image:url('{{ $imageUrl($article) }}'), url('{{ $heroFallback }}')"></div>
            <div class="hp-hero-body"><span class="hp-label">News</span><h1>{{ $displayTitle($article->title) }}</h1><p>{{ $article->short_story }}</p><div class="hp-meta"><span>▣ {{ optional($article->created_at)->format('d.m.Y') }}</span><span>♟ {{ $author->username ?? '[SYSTEM]' }}</span><span>☁ {{ $commentsCount }} Kommentare</span><span>👁 {{ number_format($views, 0, ',', '.') }} Aufrufe</span><span>♡ {{ $reactionsCount }} Reaktionen</span><span>◷ {{ $readingMinutes }} Min. Lesezeit</span></div></div>
        </section>

        <section class="hp-article-grid">
            <div>
                <article class="hp-card hp-content">{!! $articleBody !!}</article>
                <section class="hp-card hp-section hp-reaction-panel"><div class="hp-section-head"><div><h2>Reaktionen</h2><div class="hp-muted">Zeig kurz, wie dir diese News gefällt.</div></div></div><livewire:article-reactions :article="$article" :key="'reactions-' . $article->id" /></section>
                <section class="hp-card hp-section hp-comment-panel"><livewire:article-comments :article="$article" :key="$article->id" /></section>
            </div>

            <aside class="hp-sidebar">
                <div class="hp-card hp-side-card"><h3 class="hp-side-title">Autor</h3><div class="hp-author-row"><div class="hp-author-avatar">@if($author)<img src="{{ setting('avatar_imager') }}{{ $author->look }}&direction=2&head_direction=3&gesture=sml" alt="{{ $author->username }}">@else<img src="{{ asset('assets/images/dusk/ghost.png') }}" alt="System">@endif</div><div><div class="hp-author-name">{{ $author->username ?? '[SYSTEM]' }}</div><div class="hp-author-rank">{{ $author?->permission?->rank_name ?? 'Offizielle Accounts' }}</div></div></div>@if($author && \Illuminate\Support\Facades\Route::has('profile.show'))<a class="hp-side-btn" href="{{ route('profile.show', $author) }}">Profil ansehen</a>@endif</div>
                <div class="hp-card hp-side-card"><h3 class="hp-side-title">Weitere News</h3><div class="hp-more-list">@forelse($otherArticles->take(4) as $art)<a class="hp-more-item" href="{{ route('article.show', $art->slug) }}"><img src="{{ $imageUrl($art) }}" alt="{{ $art->title }}"><span><strong>{{ \Illuminate\Support\Str::limit($displayTitle($art->title), 42) }}</strong><small>{{ optional($art->created_at)->format('d.m.Y') }}</small></span></a>@empty<div class="hp-muted">Keine weiteren News vorhanden.</div>@endforelse</div><a class="hp-all-news" href="{{ route('article.index') }}">Alle News ansehen</a></div>
            </aside>
        </section>
    </div>
</x-app-layout>
