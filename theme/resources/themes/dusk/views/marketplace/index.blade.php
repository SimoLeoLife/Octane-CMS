<x-app-layout>
    @push('title', 'Marktplatz')

    @php
        $fee = (float) config('hubbo-prime.marketplace.sale_fee_percent', 0);
        $featuredWatched = $featured && isset($watchedIds) ? $watchedIds->contains($featured->id) : false;
    @endphp

    <div class="hpm-page hp-container">
        <header class="hpm-page-head">
            <div>
                <span class="hpm-kicker">HABBO PRIME BAZAAR</span>
                <h1>Marktplatz für echte <em>Hotelraritäten.</em></h1>
                <p>Möbel aus dem echten Inventar versteigern, live mitbieten und Transaktionen sicher in Talern abschließen.</p>
            </div>
            <div class="hpm-trust-strip">
                <article><i>◆</i><span><strong>Echte Auktionen</strong><small>Nur reale Möbelinstanzen.</small></span></article>
                <article><i>✓</i><span><strong>Sicheres Escrow</strong><small>Item und Gebot werden reserviert.</small></span></article>
                <article><i>T</i><span><strong>Taler-Wirtschaft</strong><small>{{ number_format($fee, 0, ',', '.') }} % Verkaufsgebühr aktuell.</small></span></article>
            </div>
        </header>

        @if(session('success'))
            <div class="hpm-alert"><strong>Erledigt.</strong><span>{{ session('success') }}</span></div>
        @endif

        @if($errors->any())
            <div class="hpm-alert hpm-alert--error"><strong>Aktion nicht möglich.</strong><span>{{ $errors->first() }}</span></div>
        @endif

        @if($featured)
            @include('marketplace.partials.auction-focus', ['auction' => $featured, 'isWatched' => $featuredWatched, 'circulationCount' => $featuredCirculation])
        @else
            <section class="hpm-empty-hero">
                <div class="hpm-empty-hero__icon">◆</div>
                <div><span class="hpm-kicker">DER BAZAAR IST BEREIT</span><h2>Noch keine laufende Auktion.</h2><p>Die ersten handelbaren Möbel können jetzt von Bewohnern eingestellt werden. Es werden keine Demo-Auktionen oder erfundenen Preise angezeigt.</p></div>
                @auth
                    <a class="hpm-button hpm-button--primary" href="{{ route('marketplace.create') }}">Erste Auktion erstellen</a>
                @else
                    <a class="hpm-button hpm-button--primary" href="{{ route('login') }}">Einloggen</a>
                @endauth
            </section>
        @endif

        <section class="hpm-market-layout">
            <aside class="hpm-filter-panel">
                <div class="hpm-panel-title"><span>Suchen & filtern</span><small>{{ number_format($stats['active'], 0, ',', '.') }} aktiv</small></div>
                <form method="GET" action="{{ route('marketplace.index') }}">
                    <label class="hpm-search"><span>⌕</span><input type="search" name="q" value="{{ $search }}" placeholder="Items, Verkäufer …"></label>
                    <label><span>Kategorie</span><select name="type"><option value="all" {{ $type === 'all' ? 'selected' : '' }}>Alle Kategorien</option><option value="floor" {{ $type === 'floor' ? 'selected' : '' }}>Bodenmöbel</option><option value="wall" {{ $type === 'wall' ? 'selected' : '' }}>Wandobjekte</option><option value="limited" {{ $type === 'limited' ? 'selected' : '' }}>Limitierte Items</option></select></label>
                    <label><span>Sortierung</span><select name="sort"><option value="ending" {{ $sort === 'ending' ? 'selected' : '' }}>Endet bald</option><option value="bids" {{ $sort === 'bids' ? 'selected' : '' }}>Meiste Gebote</option><option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Höchstes Gebot</option><option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Niedrigster Preis</option><option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Neu eingestellt</option></select></label>
                    <button class="hpm-button hpm-button--primary hpm-button--wide" type="submit">Filter anwenden</button>
                    @if($search !== '' || $type !== 'all' || $sort !== 'ending')
                        <a class="hpm-reset" href="{{ route('marketplace.index') }}">Filter zurücksetzen</a>
                    @endif
                </form>

                <div class="hpm-market-stats">
                    <article><span>Aktive Auktionen</span><strong>{{ number_format($stats['active'], 0, ',', '.') }}</strong></article>
                    <article><span>Höchstes Gebot heute</span><strong>{{ number_format($stats['highest_today'], 0, ',', '.') }} T</strong></article>
                    <article><span>Verkauft · 24h</span><strong>{{ number_format($stats['sold_24h'], 0, ',', '.') }}</strong></article>
                    <article><span>Volumen · 24h</span><strong>{{ number_format($stats['volume_24h'], 0, ',', '.') }} T</strong></article>
                </div>
            </aside>

            <div class="hpm-auction-browser">
                <div class="hpm-browser-head">
                    <div><span class="hpm-kicker">ALLE AUKTIONEN</span><h2>Entdecken & mitbieten</h2></div>
                    @auth
                        <div class="hpm-browser-actions"><a href="{{ route('marketplace.activity') }}">Meine Aktivitäten</a><a class="hpm-button hpm-button--primary" href="{{ route('marketplace.create') }}">Auktion erstellen</a></div>
                    @endauth
                </div>

                @if($auctions->isNotEmpty())
                    <div class="hpm-auction-grid {{ $auctions->count() <= 2 ? 'is-sparse' : '' }}">
                        @foreach($auctions as $auction)
                            @include('marketplace.partials.auction-card', ['auction' => $auction, 'watchedIds' => $watchedIds])
                        @endforeach
                    </div>
                    <div class="hpm-pagination">{{ $auctions->links() }}</div>
                @else
                    <div class="hpm-empty"><strong>Keine passenden Auktionen.</strong><span>Ändere die Filter oder stelle selbst ein handelbares Möbel ein.</span></div>
                @endif
            </div>
        </section>

        @auth
            <section class="hpm-bottom-grid">
                <article class="hpm-activity-teaser">
                    <div class="hpm-panel-title"><span>Meine Aktivitäten</span><small>Alles im Blick</small></div>
                    <div class="hpm-mini-stats">
                        <div><span>Aktive Höchstgebote</span><strong>{{ $activity['active_bids'] }}</strong></div>
                        <div><span>Gewonnene Auktionen</span><strong>{{ $activity['won'] }}</strong></div>
                        <div><span>Aktive Verkäufe</span><strong>{{ $activity['active_sales'] }}</strong></div>
                        <div><span>Beobachtet</span><strong>{{ $activity['watched'] }}</strong></div>
                    </div>
                    <a class="hpm-button hpm-button--ghost hpm-button--wide" href="{{ route('marketplace.activity') }}">Meine Aktivitäten verwalten</a>
                </article>
                <article class="hpm-create-teaser">
                    <div class="hpm-panel-title"><span>Auktion erstellen</span><small>In vier Schritten</small></div>
                    <ol><li><b>1</b><span><strong>Item wählen</strong><small>Nur handelbare Inventarmöbel.</small></span></li><li><b>2</b><span><strong>Details</strong><small>Startpreis und Gebotsschritt.</small></span></li><li><b>3</b><span><strong>Optionen</strong><small>Mindestpreis, Sofortkauf, Dauer.</small></span></li><li><b>4</b><span><strong>Veröffentlichen</strong><small>Das Item wandert ins Escrow.</small></span></li></ol>
                    <a class="hpm-button hpm-button--primary hpm-button--wide" href="{{ route('marketplace.create') }}">Jetzt Auktion erstellen</a>
                </article>
            </section>
        @endauth
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/hubbo-marketplace.js') }}?v={{ config('hubbo-prime.asset_version', '40.2.0.3.1') }}" defer></script>
        <script src="{{ asset('assets/js/hubbo-nitro-furniture-preview.js') }}?v={{ config('hubbo-prime.asset_version', '40.2.0.3.1') }}" defer></script>
    @endpush
</x-app-layout>
