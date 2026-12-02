<x-app-layout>
    @push('title', 'Meine Marktplatz-Aktivitäten')

    <div class="hpm-page hp-container">
        <nav class="hpm-breadcrumb">
            <a href="{{ route('marketplace.index') }}">Marktplatz</a>
            <span>›</span>
            <strong>Meine Aktivitäten</strong>
        </nav>

        <header class="hpm-subpage-head">
            <span class="hpm-kicker">MEIN BAZAAR</span>
            <h1>Gebote, Verkäufe &amp; Watchlist.</h1>
            <p>Dein kompletter Marktplatzstatus ohne versteckte Reservierungen oder erfundene Marktwerte.</p>
        </header>

        @if(session('success'))
            <div class="hpm-alert"><strong>Erledigt.</strong><span>{{ session('success') }}</span></div>
        @endif

        @if($errors->any())
            <div class="hpm-alert hpm-alert--error"><strong>Aktion nicht möglich.</strong><span>{{ $errors->first() }}</span></div>
        @endif

        <section class="hpm-activity-stats">
            <article><span>Aktive Höchstgebote</span><strong>{{ $snapshot['active_bids'] }}</strong></article>
            <article><span>Gewonnene Auktionen</span><strong>{{ $snapshot['won'] }}</strong></article>
            <article><span>Aktive Verkäufe</span><strong>{{ $snapshot['active_sales'] }}</strong></article>
            <article><span>Beobachtet</span><strong>{{ $snapshot['watched'] }}</strong></article>
            <article><span>Verkaufsvolumen</span><strong>{{ number_format($snapshot['sales_volume'], 0, ',', '.') }} T</strong></article>
        </section>

        <section class="hpm-activity-section">
            <div class="hpm-browser-head"><div><span class="hpm-kicker">MEINE GEBOTE</span><h2>Mitgeboten &amp; gewonnen</h2></div></div>
            @if($myBids->isNotEmpty())
                <div class="hpm-auction-grid hpm-auction-grid--four">
                    @foreach($myBids as $auction)
                        @include('marketplace.partials.auction-card', ['auction' => $auction, 'watchedIds' => collect()])
                    @endforeach
                </div>
            @else
                <div class="hpm-empty">Du hast noch auf keine Auktion geboten.</div>
            @endif
        </section>

        <section class="hpm-activity-section">
            <div class="hpm-browser-head">
                <div><span class="hpm-kicker">MEINE VERKÄUFE</span><h2>Aktiv &amp; abgeschlossen</h2></div>
                <a class="hpm-button hpm-button--primary" href="{{ route('marketplace.create') }}">Neue Auktion</a>
            </div>
            @if($mySales->isNotEmpty())
                <div class="hpm-auction-grid hpm-auction-grid--four">
                    @foreach($mySales as $auction)
                        @include('marketplace.partials.auction-card', ['auction' => $auction, 'watchedIds' => collect()])
                    @endforeach
                </div>
            @else
                <div class="hpm-empty">Du hast noch kein Möbel über den Bazaar angeboten.</div>
            @endif
        </section>

        <section class="hpm-activity-section">
            <div class="hpm-browser-head"><div><span class="hpm-kicker">WATCHLIST</span><h2>Beobachtete Auktionen</h2></div></div>
            @if($watchlist->isNotEmpty())
                <div class="hpm-auction-grid hpm-auction-grid--four">
                    @foreach($watchlist as $auction)
                        @include('marketplace.partials.auction-card', ['auction' => $auction, 'watchedIds' => collect($watchlist->pluck('id'))])
                    @endforeach
                </div>
            @else
                <div class="hpm-empty">Deine Beobachtungsliste ist leer.</div>
            @endif
        </section>

        @if($events->isNotEmpty())
            <section class="hpm-activity-section">
                <div class="hpm-browser-head"><div><span class="hpm-kicker">VERLAUF</span><h2>Letzte Marktaktivitäten</h2></div></div>
                <div class="hpm-event-log">
                    @foreach($events as $event)
                        <article>
                            <span>{{ $event->created_at?->format('d.m.Y · H:i') }}</span>
                            <strong>{{ $event->auction?->item_name ?? 'Auktion' }}</strong>
                            <em>
                                {{ str_replace('_', ' ', $event->type) }}
                                @if($event->amount)
                                    · {{ number_format((int) $event->amount, 0, ',', '.') }} Taler
                                @endif
                            </em>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/hubbo-marketplace.js') }}?v={{ config('hubbo-prime.asset_version', '40.2.0') }}" defer></script>
    @endpush
</x-app-layout>
