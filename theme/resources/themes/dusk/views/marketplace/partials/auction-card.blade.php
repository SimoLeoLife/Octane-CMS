@php
    $isWatched = isset($watchedIds) && $watchedIds instanceof \Illuminate\Support\Collection
        ? $watchedIds->contains($auction->id)
        : false;
    $rarity = $auction->rarityLabel();
    $rarityClass = $auction->rarityCssClass();
@endphp
<article class="hpm-auction-card {{ $auction->current_bidder_id === auth()->id() ? 'is-leading' : '' }}">
    <a class="hpm-auction-card__main" href="{{ route('marketplace.show', $auction) }}">
        <div class="hpm-auction-card__visual">
            <span class="hpm-rarity {{ $rarityClass }}">{{ $rarity }}</span>
            <span class="hpm-auction-card__time" data-marketplace-countdown="{{ $auction->ends_at?->toIso8601String() }}" data-compact="1">{{ $auction->ends_at?->diffForHumans(short: true) }}</span>
            @if(filled($auction->item_icon))
                <img src="{{ $auction->item_icon }}" alt="{{ $auction->item_name }}" loading="lazy" onerror="this.style.display='none';this.parentElement.classList.add('is-image-missing');">
            @endif
            <span class="hpm-item-fallback" aria-hidden="true">◆</span>
        </div>
        <div class="hpm-auction-card__body">
            <h3>{{ $auction->item_name }}</h3>
            <div class="hpm-auction-card__price">
                <span>{{ $auction->current_bidder_id ? 'Höchstgebot' : 'Startpreis' }}</span>
                <strong>{{ number_format((int) $auction->current_price, 0, ',', '.') }} <em>Taler</em></strong>
            </div>
            <div class="hpm-auction-card__meta">
                <span>{{ number_format((int) $auction->bid_count, 0, ',', '.') }} Gebote</span>
                <span>{{ number_format((int) $auction->watchers_count, 0, ',', '.') }} Beobachter</span>
            </div>
        </div>
    </a>
    @auth
        <form class="hpm-auction-card__watch" method="POST" action="{{ $isWatched ? route('marketplace.unwatch', $auction) : route('marketplace.watch', $auction) }}">
            @csrf
            @if($isWatched)
                @method('DELETE')
            @endif
            <button type="submit" aria-label="{{ $isWatched ? 'Nicht mehr beobachten' : 'Auktion beobachten' }}" title="{{ $isWatched ? 'Beobachtung entfernen' : 'Beobachten' }}">{{ $isWatched ? '♥' : '♡' }}</button>
        </form>
    @endauth
</article>
