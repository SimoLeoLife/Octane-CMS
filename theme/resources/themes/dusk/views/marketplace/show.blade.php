<x-app-layout>
    @push('title', $auction->item_name . ' · Marktplatz')

    <div class="hpm-page hp-container">
        <nav class="hpm-breadcrumb"><a href="{{ route('marketplace.index') }}">Marktplatz</a><span>›</span><strong>{{ $auction->item_name }}</strong></nav>

        @if(session('success'))
            <div class="hpm-alert"><strong>Erledigt.</strong><span>{{ session('success') }}</span></div>
        @endif

        @if($errors->any())
            <div class="hpm-alert hpm-alert--error"><strong>Aktion nicht möglich.</strong><span>{{ $errors->first() }}</span></div>
        @endif

        @include('marketplace.partials.auction-focus', ['auction' => $auction, 'isWatched' => $isWatched, 'circulationCount' => $circulationCount])

        <section class="hpm-detail-grid">
            <article class="hpm-detail-panel">
                <div class="hpm-panel-title"><span>Marktinfo zu diesem Möbel</span><small>Echte abgeschlossene Verkäufe</small></div>
                @if($recentSales->isNotEmpty())
                    @php
                        $average = (int) round($recentSales->avg('final_price'));
                        $highest = (int) $recentSales->max('final_price');
                        $lowest = (int) $recentSales->min('final_price');
                    @endphp
                    <div class="hpm-price-stats"><div><span>Durchschnitt</span><strong>{{ number_format($average, 0, ',', '.') }} Taler</strong></div><div><span>Höchster Verkauf</span><strong>{{ number_format($highest, 0, ',', '.') }} Taler</strong></div><div><span>Niedrigster Verkauf</span><strong>{{ number_format($lowest, 0, ',', '.') }} Taler</strong></div></div>
                    <div class="hpm-recent-sales">
                        @foreach($recentSales as $sale)
                            <span><b>{{ number_format((int) $sale->final_price, 0, ',', '.') }} T</b><small>{{ $sale->sold_at?->diffForHumans() }}</small></span>
                        @endforeach
                    </div>
                @else
                    <div class="hpm-empty hpm-empty--compact">Für dieses Möbel gibt es noch keine abgeschlossenen Marktplatzverkäufe. Der Bazaar erfindet keine Vergleichspreise.</div>
                @endif
            </article>

            <aside class="hpm-seller-panel">
                <div class="hpm-panel-title"><span>Verkäufer</span><small>{{ $sellerStats['completed_sales'] }} Verkäufe</small></div>
                @if($auction->seller)
                    <div class="hpm-seller-profile"><img src="{{ setting('avatar_imager') }}/{{ $auction->seller->look }}&direction=2&head_direction=2&gesture=sml" alt=""><div><strong>{{ $auction->seller->username }}</strong><span>Mitglied seit {{ \Illuminate\Support\Carbon::createFromTimestamp((int) $auction->seller->account_created)->format('d.m.Y') }}</span></div></div>
                    <div class="hpm-seller-stats"><span><b>{{ $sellerStats['completed_sales'] }}</b> erfolgreiche Verkäufe</span><span><b>{{ $sellerStats['active_sales'] }}</b> laufende Auktionen</span></div>
                @endif
            </aside>
        </section>

        @if($similar->isNotEmpty())
            <section class="hpm-similar">
                <div class="hpm-browser-head"><div><span class="hpm-kicker">WEITERE AUKTIONEN</span><h2>Könnte dich auch interessieren</h2></div><a href="{{ route('marketplace.index') }}">Alle Auktionen →</a></div>
                <div class="hpm-auction-grid hpm-auction-grid--four">
                    @foreach($similar as $item)
                        @include('marketplace.partials.auction-card', ['auction' => $item, 'watchedIds' => collect()])
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/hubbo-marketplace.js') }}?v={{ config('hubbo-prime.asset_version', '40.2.0.3.1') }}" defer></script>
        <script src="{{ asset('assets/js/hubbo-nitro-furniture-preview.js') }}?v={{ config('hubbo-prime.asset_version', '40.2.0.3.1') }}" defer></script>
    @endpush
</x-app-layout>
