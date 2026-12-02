@php
    $viewer = auth()->user();
    $isSeller = $viewer && (int) $viewer->id === (int) $auction->seller_id;
    $isHighest = $viewer && (int) $viewer->id === (int) $auction->current_bidder_id;
    $watched = $isWatched ?? false;
    $bids = $auction->bids ?? collect();
    $visibleBids = request()->routeIs('marketplace.show') ? $bids->take(30) : $bids->take(6);
    $bidReachesBuyNow = $auction->buy_now_price !== null && $auction->nextMinimumBid() >= (int) $auction->buy_now_price;
    $limited = $auction->limitedLabel();
    $rarity = $auction->rarityLabel();
    $rarityLevel = $auction->rarityLevel();
    $rarityClass = $auction->rarityCssClass();
    $circulation = max(0, (int) ($circulationCount ?? 0));
    $nitroFurniName = trim((string) ($auction->itemBase?->item_name ?? ''));
    $nitroFurnitureBaseUrl = rtrim((string) config('hubbo-prime.marketplace.nitro_furniture_base_url', 'https://habbo.li/client/nitro-assets/bundled/furniture'), '/');
@endphp
<section class="hpm-live-auction {{ $auction->status !== \App\Models\Marketplace\WebsiteMarketplaceAuction::STATUS_ACTIVE ? 'is-ended' : '' }}" data-marketplace-live-auction="{{ $auction->id }}" data-marketplace-live-url="{{ route('marketplace.live', $auction) }}" data-marketplace-status="{{ $auction->status }}">
    <div class="hpm-live-auction__item">
        <div class="hpm-live-auction__visual {{ filled($auction->item_icon) ? '' : 'is-image-missing' }}"
             @if($nitroFurniName !== '')
                 data-nitro-furniture-preview
                 data-nitro-furni="{{ $nitroFurniName }}"
                 data-nitro-base-url="{{ $nitroFurnitureBaseUrl }}"
                 data-nitro-preview-url="{{ route('marketplace.nitro-preview', ['furni' => $nitroFurniName]) }}"
             @endif>
            <span class="hpm-rarity {{ $rarityClass }}">{{ mb_strtoupper($rarity) }}</span>

            @if($nitroFurniName !== '')
                <canvas class="hpm-nitro-furniture-canvas" data-nitro-furniture-canvas hidden aria-label="Originalansicht von {{ $auction->item_name }}"></canvas>
                <span class="hpm-nitro-preview-state" data-nitro-preview-state>Originalansicht wird geladen …</span>
            @endif

            @if(filled($auction->item_icon))
                <img class="hpm-nitro-fallback-icon" data-nitro-fallback-icon src="{{ $auction->item_icon }}" alt="{{ $auction->item_name }}" onerror="this.style.display='none';this.parentElement.classList.add('is-image-missing');">
            @endif
            <span class="hpm-item-fallback" aria-hidden="true">◆</span>
        </div>

        <div class="hpm-live-auction__copy">
            @if($auction->status === \App\Models\Marketplace\WebsiteMarketplaceAuction::STATUS_ACTIVE)
                <span class="hpm-live-label"><i></i> Live-Auktion</span>
            @else
                <span class="hpm-live-label is-ended">{{ $auction->statusLabel() }}</span>
            @endif
            @if(request()->routeIs('marketplace.show'))
                <h1>{{ $auction->item_name }}</h1>
            @else
                <h2>{{ $auction->item_name }}</h2>
            @endif
            <p>{{ $auction->seller_note ?: 'Ein echtes Möbelstück aus dem Habbo-Hotelinventar. Sicher im Marktplatz-Escrow hinterlegt und bereit für den nächsten Sammler.' }}</p>

            <dl class="hpm-item-facts">
                <div>
                    <dt>Seltenheit</dt>
                    <dd class="hpm-rarity-value {{ $rarityClass }}">
                        {{ $rarity }}
                        @if($rarityLevel > 0)
                            <small>Stufe {{ $rarityLevel }} von 5</small>
                        @endif
                    </dd>
                </div>
                <div><dt>Im Umlauf</dt><dd><strong data-live-circulation>{{ number_format($circulation, 0, ',', '.') }}</strong> Stück</dd></div>
                <div><dt>Kategorie</dt><dd>{{ $auction->categoryLabel() }}</dd></div>
                @if($limited)
                    <div><dt>Besonderheit</dt><dd>{{ $limited }}</dd></div>
                @else
                    <div><dt>Handel</dt><dd>Marktplatz-freigegeben</dd></div>
                @endif
            </dl>
        </div>
    </div>

    <div class="hpm-live-auction__bidbox">
        <span class="hpm-section-label">{{ $auction->current_bidder_id ? 'Höchstes Gebot' : 'Startpreis' }}</span>
        <strong class="hpm-live-price"><span data-live-price>{{ number_format((int) $auction->current_price, 0, ',', '.') }}</span> <em>Taler</em></strong>
        @if($auction->status === \App\Models\Marketplace\WebsiteMarketplaceAuction::STATUS_ACTIVE)
            <small>Nächstes Mindestgebot: <span data-live-next-minimum>{{ number_format($auction->nextMinimumBid(), 0, ',', '.') }}</span> Taler</small>
            @if($auction->reserve_price !== null)
                <span class="hpm-reserve-state {{ $auction->reserveMet() ? 'is-met' : 'is-open' }}" data-live-reserve-state>
                    {{ $auction->reserveMet() ? '✓ Mindestpreis erreicht' : '◇ Mindestpreis noch nicht erreicht' }}
                </span>
            @endif
        @endif

        <div class="hpm-countdown-wrap">
            <span class="hpm-section-label">{{ $auction->status === \App\Models\Marketplace\WebsiteMarketplaceAuction::STATUS_ACTIVE ? 'Auktion endet in' : 'Auktion beendet' }}</span>
            <div class="hpm-countdown" data-marketplace-countdown="{{ $auction->ends_at?->toIso8601String() }}">
                <div><b data-days>00</b><span>Tage</span></div>
                <div><b data-hours>00</b><span>Std.</span></div>
                <div><b data-minutes>00</b><span>Min.</span></div>
                <div><b data-seconds>00</b><span>Sek.</span></div>
            </div>
        </div>

        <div class="hpm-people-row">
            <article data-live-highest-bidder>
                <span>Höchstbietender</span>
                @if($auction->currentBidder)
                    <div>
                        <img src="{{ setting('avatar_imager') }}/{{ $auction->currentBidder->look }}&direction=2&head_direction=2&gesture=sml" alt="" data-live-highest-avatar>
                        <strong data-live-highest-user>{{ $auction->currentBidder->username }}</strong>
                    </div>
                @else
                    <strong data-live-highest-user>Noch kein Gebot</strong>
                @endif
            </article>
            <article>
                <span>Verkäufer</span>
                <div>
                    @if($auction->seller)
                        <img src="{{ setting('avatar_imager') }}/{{ $auction->seller->look }}&direction=2&head_direction=2&gesture=sml" alt="">
                        <strong>{{ $auction->seller->username }}</strong>
                    @else
                        <strong>Unbekannt</strong>
                    @endif
                </div>
            </article>
        </div>

        @if($auction->status === \App\Models\Marketplace\WebsiteMarketplaceAuction::STATUS_ACTIVE)
            @guest
                <a class="hpm-button hpm-button--primary hpm-button--wide" href="{{ route('login') }}">Einloggen und mitbieten</a>
            @else
                @if($isSeller)
                    <div class="hpm-owner-note">Das ist deine Auktion. Eigene Gebote sind ausgeschlossen.</div>
                    @if((int) $auction->bid_count === 0)
                        <form method="POST" action="{{ route('marketplace.cancel', $auction) }}" data-marketplace-confirm="Auktion wirklich abbrechen? Das Möbel kehrt sofort in dein Inventar zurück.">
                            @csrf
                            @method('DELETE')
                            <button class="hpm-button hpm-button--danger hpm-button--wide" type="submit">Auktion abbrechen</button>
                        </form>
                    @endif
                @else
                    @if(! $bidReachesBuyNow)
                        <form class="hpm-bid-form" method="POST" action="{{ route('marketplace.bid', $auction) }}">
                            @csrf
                            <label>
                                <span>Dein Gebot</span>
                                <div>
                                    <input type="number" name="amount" data-live-bid-input min="{{ $auction->nextMinimumBid() }}" max="{{ $auction->buy_now_price ? min((int) config('hubbo-prime.marketplace.max_price', 1000000000), (int) $auction->buy_now_price - 1) : config('hubbo-prime.marketplace.max_price', 1000000000) }}" step="1" value="{{ old('amount', $auction->nextMinimumBid()) }}" required>
                                    <em>Taler</em>
                                </div>
                            </label>
                            <button class="hpm-button hpm-button--primary" type="submit">Gebot abgeben</button>
                        </form>
                        <small class="hpm-binding-note">Dein Gebot ist verbindlich. Solange du Höchstbietender bist, wird der Betrag sicher reserviert.</small>
                    @else
                        <div class="hpm-owner-note">Das nächste reguläre Gebot würde den Sofortkauf erreichen. Du kannst das Item jetzt direkt zum festen Preis kaufen.</div>
                    @endif
                    @if($auction->buy_now_price)
                        <form class="hpm-buy-now" method="POST" action="{{ route('marketplace.buy-now', $auction) }}" data-marketplace-confirm="Sofortkauf für {{ number_format((int) $auction->buy_now_price, 0, ',', '.') }} Taler wirklich abschließen?">
                            @csrf
                            <button class="hpm-button hpm-button--secondary hpm-button--wide" type="submit">Sofort kaufen · {{ number_format((int) $auction->buy_now_price, 0, ',', '.') }} Taler</button>
                        </form>
                    @endif
                @endif
            @endguest
        @else
            <div class="hpm-owner-note">
                {{ $auction->statusLabel() }}
                @if($auction->buyer)
                    · Käufer: {{ $auction->buyer->username }}
                @endif
            </div>
        @endif
    </div>

    <aside class="hpm-bid-history">
        <div class="hpm-bid-history__head">
            <div><span class="hpm-section-label">Gebotsverlauf</span><strong><span data-live-bid-count>{{ number_format((int) $auction->bid_count, 0, ',', '.') }}</span> Gebote</strong></div>
            <span><span data-live-watchers>{{ number_format((int) $auction->watchers_count, 0, ',', '.') }}</span> Beobachter</span>
        </div>

        <div class="hpm-bid-history__list {{ request()->routeIs('marketplace.show') ? 'is-full-history' : '' }}" data-live-bid-history data-history-limit="{{ request()->routeIs('marketplace.show') ? 30 : 6 }}">
            @forelse($visibleBids as $bid)
                <article class="{{ $loop->first ? 'is-leading' : '' }}">
                    <div class="hpm-bidder">
                        @if($bid->bidder)
                            <img src="{{ setting('avatar_imager') }}/{{ $bid->bidder->look }}&direction=2&head_direction=2&gesture=sml" alt="">
                            <span>
                                <strong>{{ $bid->bidder->username }}</strong>
                                @if($loop->first)
                                    <mark>Höchstbietender</mark>
                                @endif
                                <small>{{ $bid->created_at?->diffForHumans() }}</small>
                            </span>
                        @else
                            <span><strong>Unbekannter Bewohner</strong><small>{{ $bid->created_at?->diffForHumans() }}</small></span>
                        @endif
                    </div>
                    <b>{{ number_format((int) $bid->amount, 0, ',', '.') }} <em>T</em></b>
                </article>
            @empty
                <div class="hpm-empty hpm-empty--compact">Noch keine Gebote. Sei der Erste.</div>
            @endforelse
        </div>

        @if(request()->routeIs('marketplace.index'))
            <a class="hpm-button hpm-button--ghost hpm-button--wide" href="{{ route('marketplace.show', $auction) }}">Gesamten Verlauf anzeigen</a>
        @endif

        @auth
            <form class="hpm-watch-form" method="POST" action="{{ $watched ? route('marketplace.unwatch', $auction) : route('marketplace.watch', $auction) }}">
                @csrf
                @if($watched)
                    @method('DELETE')
                @endif
                <button type="submit" class="hpm-button hpm-button--ghost hpm-button--wide">{{ $watched ? '♥ Beobachtung entfernen' : '♡ Zur Watchlist' }}</button>
            </form>
        @endauth
    </aside>
</section>
