<x-app-layout>
    @push('title', 'News')

    @php
        $imageUrl = function ($article) {
            $image = (string) ($article->image ?? '');
            if ($image === '') return asset('assets/images/dusk/background_image.png');
            if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://'])) return $image;
            if (\Illuminate\Support\Str::startsWith($image, ['/assets', 'assets'])) return asset(ltrim($image, '/'));
            if (\Illuminate\Support\Str::startsWith($image, ['/storage', 'storage'])) return asset(ltrim($image, '/'));
            return asset('storage/' . ltrim($image, '/'));
        };
        $displayTitle = function ($title) {
            $title = trim((string) $title);
            if ($title === mb_strtoupper($title, 'UTF-8')) return \Illuminate\Support\Str::headline(mb_strtolower($title, 'UTF-8'));
            return $title;
        };
        $articlesCollection = method_exists($articles, 'getCollection') ? $articles->getCollection() : collect($articles);
        $allArticlesCount = method_exists($articles, 'total') ? $articles->total() : $articlesCollection->count();
        $featuredArticle = $articlesCollection->first();
        $sideArticles = $articlesCollection->skip(1)->take(2);
        $popularArticles = $articlesCollection->sortByDesc(fn($a) => (int) ($a->views ?? 0))->take(3);
        $metric = function ($article, $name) {
            if ($name === 'views') return \Illuminate\Support\Facades\Schema::hasColumn('website_articles', 'views') ? (int) ($article->views ?? 0) : 0;
            if (isset($article->{$name . '_count'})) return (int) $article->{$name . '_count'};
            try { return (int) $article->{$name}()->count(); } catch (\Throwable $e) { return 0; }
        };
        $dbCategories = collect();
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('website_article_categories')) {
                $dbCategories = \Illuminate\Support\Facades\DB::table('website_article_categories')->where('is_active', true)->orderBy('sort_order')->get();
            }
        } catch (\Throwable $e) { $dbCategories = collect(); }
        if ($dbCategories->isEmpty()) {
            $dbCategories = collect([
                (object)['name' => 'Updates', 'slug' => 'updates'], (object)['name' => 'Events', 'slug' => 'events'], (object)['name' => 'Community', 'slug' => 'community'],
                (object)['name' => 'Entwicklung', 'slug' => 'entwicklung'], (object)['name' => 'Hotel', 'slug' => 'hotel'], (object)['name' => 'Wartungen', 'slug' => 'wartungen'], (object)['name' => 'Gewinnspiele', 'slug' => 'gewinnspiele'],
            ]);
        }
        $categoryCounts = [];
        foreach ($dbCategories as $cat) {
            $categoryCounts[$cat->slug] = 0;
            try { if (\Illuminate\Support\Facades\Schema::hasColumn('website_articles', 'category')) $categoryCounts[$cat->slug] = \App\Models\Articles\WebsiteArticle::where('category', $cat->slug)->count(); } catch (\Throwable $e) {}
        }
        $activeCategory = request('category', 'all');
        $authors = collect();
        try {
            $authors = \App\Models\Articles\WebsiteArticle::with('user:id,username')->get()->pluck('user.username')->filter()->unique()->values();
        } catch (\Throwable $e) { $authors = collect(); }
        $newsHeroArtwork = asset('assets/images/articles/lpromo_gen_staff_1.png');
    @endphp

    <style>
        :root{--hp-prime:var(--prime-accent-hover);--hp-prime-2:var(--prime-accent-strong);--hp-dark:#050a07;--hp-panel:rgba(10,22,13,.88);--hp-panel-soft:rgba(16,31,19,.76);--hp-line:rgba(var(--prime-accent-rgb),.14);--hp-line-soft:rgba(255,255,255,.075);--hp-text:#f7fbf3;--hp-muted:rgba(247,251,243,.66);--hp-blue:#56bfff}
        .hp-news-bg{position:fixed;inset:0;z-index:0;pointer-events:none;background:radial-gradient(circle at 14% 18%,rgba(var(--prime-accent-rgb),.12),transparent 34%),linear-gradient(180deg,rgba(5,9,6,.34),rgba(4,7,5,.74)),url('/assets/images/dusk/background_image.png') center top/cover no-repeat;opacity:.64;filter:saturate(.76) blur(1.4px)}.hp-news-bg:after{content:'';position:absolute;inset:0;background:rgba(0,0,0,.48)}.hp-news-wrap{position:relative;z-index:2;width:min(100% - 32px,1360px);margin:0 auto;padding:168px 0 170px;color:var(--hp-text)}
        .hp-news-stack{display:grid;gap:28px}.hp-news-card-shell{border:1px solid var(--hp-line);background:linear-gradient(180deg,rgba(14,28,17,.84),rgba(6,14,8,.88));box-shadow:0 34px 105px rgba(0,0,0,.42),inset 0 1px rgba(255,255,255,.035)}
        .hp-news-hero{position:relative;overflow:hidden;border-radius:30px;min-height:430px}.hp-news-hero__image{position:absolute;inset:0 0 0 auto;width:64%;height:100%;background-repeat:no-repeat!important;background-size:cover!important;background-position:center right!important;opacity:.92;filter:saturate(1.05) contrast(1.04);transform:scale(1.01);transition:transform .35s ease}.hp-news-hero:hover .hp-news-hero__image{transform:scale(1.035)}
        .hp-news-hero:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 18% 22%,rgba(var(--prime-accent-rgb),.16),transparent 34%),linear-gradient(90deg,rgba(6,13,8,.98) 0%,rgba(6,13,8,.82) 41%,rgba(6,13,8,.22) 68%,rgba(6,13,8,.04) 100%);z-index:1}.hp-news-hero__content{position:relative;z-index:2;min-height:380px;width:min(760px,60%);display:flex;flex-direction:column;justify-content:center;padding:68px 70px}.hp-kicker{display:inline-flex;align-items:center;gap:10px;text-transform:uppercase;letter-spacing:.085em;font-size:12px;font-weight:950;color:var(--hp-prime);height:34px;padding:0 16px 0 14px;border-radius:999px;background:rgba(var(--prime-accent-rgb),.075);border:1px solid rgba(var(--prime-accent-rgb),.16);width:max-content;max-width:100%}.hp-kicker:before{content:"";width:8px;height:8px;border-radius:50%;background:var(--hp-prime);box-shadow:0 0 22px rgba(var(--prime-accent-rgb),.7)}.hp-news-hero h1{margin:22px 0 18px;font-size:clamp(54px,5.7vw,86px);line-height:.88;letter-spacing:-.075em;font-weight:950}.hp-news-hero p{max-width:570px;margin:0;color:var(--hp-muted);font-size:16px;line-height:1.58;font-weight:780}
        .hp-news-chips{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:16px;padding:24px 30px;border-radius:24px}.hp-news-chip{height:50px;min-width:132px;display:inline-flex;align-items:center;justify-content:center;gap:12px;padding:0 20px;border-radius:15px;background:rgba(255,255,255,.045);border:1px solid var(--hp-line-soft);color:#edf5e8;text-decoration:none;font-weight:950;font-size:13px;transition:.2s ease}.hp-news-chip span{min-width:26px;height:26px;border-radius:999px;display:grid;place-items:center;background:rgba(255,255,255,.06);font-size:12px}.hp-news-chip:hover{transform:translateY(-2px);border-color:rgba(var(--prime-accent-rgb),.28);box-shadow:0 12px 26px rgba(0,0,0,.26)}.hp-news-chip.is-active{background:linear-gradient(180deg,var(--hp-prime),var(--hp-prime-2));color:#071006;box-shadow:0 18px 42px rgba(var(--prime-accent-rgb),.22)}.hp-news-chip.is-active span{background:rgba(0,0,0,.18)}
        .hp-news-feature-grid{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:20px}.hp-news-feature{min-height:400px;position:relative;overflow:hidden;border-radius:28px;border:1px solid rgba(86,191,255,.18);background:#07100b;text-decoration:none;color:#fff;box-shadow:0 28px 90px rgba(0,0,0,.42)}.hp-news-feature__bg{position:absolute;inset:0;background-size:cover!important;background-position:center right!important;background-repeat:no-repeat!important;filter:saturate(1.04) contrast(1.04);transform:scale(1.02);transition:.32s ease}.hp-news-feature:hover .hp-news-feature__bg{transform:scale(1.075)}.hp-news-feature:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(3,8,12,.92) 0%,rgba(3,8,12,.63) 47%,rgba(3,8,12,.10) 100%),linear-gradient(0deg,rgba(0,0,0,.58),transparent 56%)}.hp-news-feature__body{position:absolute;z-index:2;left:42px;right:42px;bottom:38px}.hp-label{display:inline-flex;align-items:center;height:28px;padding:0 12px;border-radius:999px;background:var(--hp-blue);color:#031019;font-size:11px;font-weight:950;text-transform:uppercase;letter-spacing:.05em}.hp-news-feature h2{margin:18px 0 12px;font-size:clamp(36px,4.05vw,58px);line-height:.94;letter-spacing:-.055em;font-weight:950;text-transform:none}.hp-news-feature p{color:rgba(255,255,255,.76);font-weight:750;margin:0 0 15px}.hp-meta{display:flex;flex-wrap:wrap;gap:18px;color:rgba(255,255,255,.75);font-size:12px;font-weight:900}.hp-news-feature__cta{width:max-content;height:46px;margin-top:16px;padding:0 20px;border-radius:14px;display:inline-grid;place-items:center;background:linear-gradient(180deg,var(--hp-prime),var(--hp-prime-2));color:#071006;font-size:12px;font-weight:950;text-transform:uppercase}.hp-news-side{display:grid;gap:18px}.hp-news-side-card{display:grid;grid-template-columns:118px 1fr;gap:15px;align-items:center;padding:14px;border-radius:20px;border:1px solid var(--hp-line-soft);background:rgba(13,27,17,.82);color:#fff;text-decoration:none;min-height:154px;transition:.22s ease;box-shadow:0 18px 46px rgba(0,0,0,.22)}.hp-news-side-card:hover{transform:translateY(-2px);border-color:rgba(var(--prime-accent-rgb),.25)}.hp-news-side-card img{width:118px;height:82px;border-radius:14px;object-fit:cover}.hp-news-side-card small{display:block;color:var(--hp-prime);font-weight:950;font-size:11px}.hp-news-side-card strong{display:block;margin:4px 0;font-size:16px;line-height:1.08}
        .hp-news-main-grid{display:grid;grid-template-columns:318px minmax(0,1fr);gap:24px;align-items:start}.hp-panel{border-radius:24px;border:1px solid var(--hp-line);background:var(--hp-panel);box-shadow:0 24px 74px rgba(0,0,0,.30)}.hp-panel-pad{padding:22px}.hp-sidebar{display:grid;gap:18px}.hp-sidebar h3,.hp-news-list h3{margin:0 0 12px;font-size:12px;color:var(--hp-prime);text-transform:uppercase;letter-spacing:.09em}.hp-search{display:flex;gap:12px;align-items:center}.hp-search input,.hp-select{width:100%;height:58px;border-radius:15px;border:1px solid var(--hp-line-soft);background:rgba(0,0,0,.23);color:#f7fbf3;padding:0 16px;font-weight:850;outline:none}.hp-search input::placeholder{color:rgba(247,251,243,.42)}.hp-search button{width:58px;height:58px;border:0;border-radius:15px;background:linear-gradient(180deg,var(--hp-prime),var(--hp-prime-2));color:#071006;font-weight:950;display:grid;place-items:center;cursor:pointer}.hp-search button svg{width:19px;height:19px}.hp-filter-stack{display:grid;gap:12px}.hp-popular{display:grid;gap:12px}.hp-popular a{display:grid;grid-template-columns:96px 1fr;gap:13px;align-items:center;padding:13px;border-radius:16px;background:rgba(255,255,255,.045);color:#fff;text-decoration:none;transition:.18s ease}.hp-popular a:hover{transform:translateY(-2px);background:rgba(255,255,255,.062)}.hp-popular img{width:92px;height:64px;border-radius:12px;object-fit:cover}.hp-popular strong{font-size:13px;line-height:1.12}.hp-all-btn{height:48px;border-radius:14px;display:grid;place-items:center;background:rgba(var(--prime-accent-rgb),.13);border:1px solid rgba(var(--prime-accent-rgb),.18);color:var(--hp-prime);text-decoration:none;text-transform:uppercase;font-size:11px;font-weight:950;margin-top:12px}
        .hp-news-list{padding:28px}.hp-news-list h2{margin:0;font-size:32px;line-height:1;font-weight:950;letter-spacing:-.04em}.hp-list-sub{margin:7px 0 22px;color:rgba(247,251,243,.62);font-weight:850}.hp-card-list{display:grid;gap:16px}.hp-news-item{display:grid;grid-template-columns:250px minmax(0,1fr) auto;gap:26px;align-items:center;min-height:176px;padding:18px;border-radius:22px;border:1px solid rgba(255,255,255,.075);background:rgba(255,255,255,.035);color:#fff;text-decoration:none;transition:.22s ease}.hp-news-item:hover{transform:translateY(-4px);border-color:rgba(var(--prime-accent-rgb),.28);background:rgba(255,255,255,.055);box-shadow:0 23px 58px rgba(0,0,0,.30)}.hp-news-img{position:relative;height:140px;border-radius:18px;overflow:hidden;background:#102}.hp-news-img img{width:100%;height:100%;object-fit:cover;transition:.25s ease}.hp-news-item:hover .hp-news-img img{transform:scale(1.055)}.hp-news-img .hp-label{position:absolute;left:10px;bottom:10px}.hp-news-item h3{margin:0 0 9px;font-size:29px;line-height:1.05;letter-spacing:-.04em;text-transform:none;color:#fff}.hp-news-item p{margin:0 0 12px;color:rgba(247,251,243,.68);font-weight:760;line-height:1.43}.hp-item-meta{display:flex;gap:14px;flex-wrap:wrap;color:rgba(247,251,243,.58);font-size:12px;font-weight:900}.hp-stats{display:flex;gap:9px;flex-direction:column;align-items:flex-end}.hp-stat{height:34px;min-width:68px;padding:0 10px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;gap:6px;background:rgba(255,255,255,.045);border:1px solid var(--hp-line-soft);color:rgba(247,251,243,.74);font-weight:950;font-size:12px}.hp-empty{padding:32px;border-radius:20px;background:rgba(255,255,255,.04);color:rgba(247,251,243,.7);font-weight:850}.hp-news-pager{margin-top:28px;display:flex!important;flex-wrap:wrap!important;justify-content:center!important;align-items:center!important;gap:10px!important;min-height:44px!important;max-height:none!important;overflow:visible!important}.hp-news-pager__btn{height:42px!important;min-height:42px!important;max-height:42px!important;min-width:42px!important;width:auto!important;flex:0 0 auto!important;padding:0 15px!important;border-radius:14px!important;border:1px solid var(--hp-line-soft)!important;background:rgba(255,255,255,.045)!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;color:#f7fbf3!important;text-decoration:none!important;font-weight:950!important;line-height:1!important;font-size:14px!important;box-sizing:border-box!important}.hp-news-pager__btn.is-current{background:linear-gradient(180deg,var(--hp-prime),var(--hp-prime-2))!important;color:#071006!important;box-shadow:0 14px 28px rgba(var(--prime-accent-rgb),.18)!important}.hp-news-pager__btn.is-disabled{opacity:.45;pointer-events:none}.hp-news-pager__info{margin-left:12px;color:rgba(247,251,243,.56);font-size:12px;font-weight:850;white-space:nowrap}.hp-news-pager__ellipsis{color:rgba(247,251,243,.55);font-weight:900}
        @media(max-width:980px){.hp-news-wrap{width:min(100% - 22px,1360px);padding-top:132px;padding-bottom:140px}.hp-news-hero__content{width:100%;min-height:330px;padding:38px}.hp-news-hero__image{width:100%;opacity:.28}.hp-news-feature-grid,.hp-news-main-grid{grid-template-columns:1fr}.hp-news-side{grid-template-columns:repeat(2,minmax(0,1fr))}.hp-news-item{grid-template-columns:1fr}.hp-news-img{height:196px}.hp-stats{align-items:flex-start;flex-direction:row}}@media(max-width:640px){.hp-news-side{grid-template-columns:1fr}.hp-news-hero h1{font-size:42px}.hp-news-feature h2{font-size:34px}.hp-news-feature__body{left:22px;right:22px}.hp-news-feature{min-height:390px}.hp-news-pager__info{flex-basis:100%;margin-left:0;text-align:center}}
    </style>

    <div class="hp-news-bg"></div>
    <div class="hp-news-wrap hp-news-stack">
        <section class="hp-news-hero hp-news-card-shell">
            <div class="hp-news-hero__image" style="background-image:url('{{ $newsHeroArtwork }}')"></div>
            <div class="hp-news-hero__content">
                <div class="hp-kicker">Habbo Prime Newsroom</div>
                <h1>Neuigkeiten aus dem Hotel</h1>
                <p>Updates, Events, Community-News und wichtige Ankündigungen an einem zentralen Ort.</p>
            </div>
        </section>

        <nav class="hp-news-chips hp-news-card-shell" aria-label="News Kategorien">
            <a href="{{ route('article.index') }}" class="hp-news-chip {{ $activeCategory === 'all' ? 'is-active' : '' }}">Alle <span>{{ $allArticlesCount }}</span></a>
            @foreach($dbCategories as $category)
                <a href="{{ route('article.index', ['category' => $category->slug]) }}" class="hp-news-chip {{ $activeCategory === $category->slug ? 'is-active' : '' }}">{{ $category->name }} <span>{{ $categoryCounts[$category->slug] ?? 0 }}</span></a>
            @endforeach
        </nav>

        @if($featuredArticle)
            <section class="hp-news-feature-grid">
                <a class="hp-news-feature" href="{{ route('article.show', $featuredArticle->slug) }}">
                    <div class="hp-news-feature__bg" style="background-image:url('{{ $imageUrl($featuredArticle) }}')"></div>
                    <div class="hp-news-feature__body">
                        <span class="hp-label">Top News</span>
                        <h2>{{ $displayTitle($featuredArticle->title) }}</h2>
                        <p>{{ $featuredArticle->short_story }}</p>
                        <div class="hp-meta"><span>▣ {{ optional($featuredArticle->created_at)->format('d.m.Y') }}</span><span>♟ {{ $featuredArticle->user->username ?? '[SYSTEM]' }}</span><span>☁ {{ $metric($featuredArticle, 'comments') }} Kommentare</span><span>👁 {{ number_format($metric($featuredArticle, 'views'), 0, ',', '.') }} Aufrufe</span></div>
                        <span class="hp-news-feature__cta">Weiterlesen</span>
                    </div>
                </a>
                <div class="hp-news-side">
                    @foreach($sideArticles as $article)
                        <a class="hp-news-side-card" href="{{ route('article.show', $article->slug) }}"><img src="{{ $imageUrl($article) }}" alt="{{ $article->title }}"><span><small>{{ optional($article->created_at)->format('d.m.Y') }}</small><strong>{{ $displayTitle($article->title) }}</strong><small>{{ $article->user->username ?? '[SYSTEM]' }}</small></span></a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="hp-news-main-grid">
            <aside class="hp-sidebar">
                <div class="hp-panel hp-panel-pad"><h3>Suche</h3><form class="hp-search" action="{{ route('article.index') }}" method="GET"><input type="text" name="search" value="{{ request('search') }}" placeholder="News suchen..." aria-label="News durchsuchen"><button type="submit" aria-label="Suchen"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4.2-4.2"></path></svg></button></form></div>
                <div class="hp-panel hp-panel-pad"><h3>Filter</h3><form class="hp-filter-stack" action="{{ route('article.index') }}" method="GET"><select class="hp-select" name="category" aria-label="Kategorie filtern" onchange="this.form.submit()"><option value="all">Alle Kategorien</option>@foreach($dbCategories as $category)<option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>@endforeach</select><select class="hp-select" name="author" aria-label="Autor filtern" onchange="this.form.submit()"><option value="all">Alle Autoren</option>@foreach($authors as $authorName)<option value="{{ $authorName }}" @selected(request('author') === $authorName)>{{ $authorName }}</option>@endforeach</select><select class="hp-select" name="sort" aria-label="Sortierung wählen" onchange="this.form.submit()"><option value="latest" @selected(request('sort') !== 'popular' && request('sort') !== 'comments')>Neueste zuerst</option><option value="popular" @selected(request('sort') === 'popular')>Beliebteste zuerst</option><option value="comments" @selected(request('sort') === 'comments')>Meiste Kommentare</option></select></form></div>
                <div class="hp-panel hp-panel-pad"><h3>Beliebte News</h3><div class="hp-popular">@foreach($popularArticles as $article)<a href="{{ route('article.show', $article->slug) }}"><img src="{{ $imageUrl($article) }}" alt="{{ $article->title }}"><strong>{{ \Illuminate\Support\Str::limit($displayTitle($article->title), 42) }}</strong></a>@endforeach</div><a class="hp-all-btn" href="{{ route('article.index') }}">Alle News ansehen</a></div>
            </aside>

            <div class="hp-panel hp-news-list"><h3>Aktuelles</h3><h2>Alle News</h2><div class="hp-list-sub">{{ $allArticlesCount }} Artikel gefunden</div><div class="hp-card-list">
                    @forelse($articles as $article)
                        <a class="hp-news-item" href="{{ route('article.show', $article->slug) }}"><div class="hp-news-img"><img src="{{ $imageUrl($article) }}" alt="{{ $article->title }}"><span class="hp-label">Update</span></div><div><h3>{{ $displayTitle($article->title) }}</h3><p>{{ $article->short_story }}</p><div class="hp-item-meta"><span>{{ optional($article->created_at)->format('d.m.Y') }}</span><span>{{ $article->user->username ?? '[SYSTEM]' }}</span><span>{{ $metric($article, 'comments') }} Kommentare</span></div></div><div class="hp-stats"><span class="hp-stat">👁 {{ number_format($metric($article, 'views'), 0, ',', '.') }}</span><span class="hp-stat">♡ {{ $metric($article, 'reactions') }}</span></div></a>
                    @empty
                        <div class="hp-empty">Aktuell wurden keine News gefunden.</div>
                    @endforelse
                </div>
                @if(method_exists($articles, 'lastPage') && $articles->lastPage() > 1)
                    @php
                        $newsCurrentPage = $articles->currentPage();
                        $newsLastPage = $articles->lastPage();
                        $newsPageStart = max(1, $newsCurrentPage - 2);
                        $newsPageEnd = min($newsLastPage, $newsCurrentPage + 2);
                    @endphp
                    <nav class="hp-news-pager" aria-label="News-Seiten">
                        @if($articles->onFirstPage())<span class="hp-news-pager__btn is-disabled" aria-disabled="true">←</span>@else<a class="hp-news-pager__btn" href="{{ $articles->previousPageUrl() }}" aria-label="Vorherige Seite">←</a>@endif
                        @if($newsPageStart > 1)<a class="hp-news-pager__btn" href="{{ $articles->url(1) }}">1</a>@if($newsPageStart > 2)<span class="hp-news-pager__ellipsis">…</span>@endif@endif
                        @for($i = $newsPageStart; $i <= $newsPageEnd; $i++)<a class="hp-news-pager__btn {{ $newsCurrentPage === $i ? 'is-current' : '' }}" href="{{ $articles->url($i) }}" @if($newsCurrentPage === $i) aria-current="page" @endif>{{ $i }}</a>@endfor
                        @if($newsPageEnd < $newsLastPage)@if($newsPageEnd < $newsLastPage - 1)<span class="hp-news-pager__ellipsis">…</span>@endif<a class="hp-news-pager__btn" href="{{ $articles->url($newsLastPage) }}">{{ $newsLastPage }}</a>@endif
                        @if($articles->hasMorePages())<a class="hp-news-pager__btn" href="{{ $articles->nextPageUrl() }}" aria-label="Nächste Seite">→</a>@else<span class="hp-news-pager__btn is-disabled" aria-disabled="true">→</span>@endif
                        <span class="hp-news-pager__info">Seite {{ $newsCurrentPage }} von {{ $newsLastPage }}</span>
                    </nav>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>
