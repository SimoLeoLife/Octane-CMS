@php
    $badgeCodes = $article->badgeCodes();
    $furnitureEntries = $article->furnitureEntries();
    $furnitureItems = $article->furniItems()->keyBy('id');
    $canAfford = $balance >= (float) $article->price();
    $isPurchasable = $article->isPurchasable();
    $variant = $variant ?? 'standard';
    $isPrimeSelected = (bool) ($isPrimeSelected ?? false);

    $contentHighlights = collect();

    if ((int) $article->credits > 0) {
        $contentHighlights->push(
            number_format((int) $article->credits, 0, ',', '.') . ' Taler'
        );
    }

    if ((int) $article->duckets > 0) {
        $contentHighlights->push(
            number_format((int) $article->duckets, 0, ',', '.') . ' Duckets'
        );
    }

    if ((int) $article->diamonds > 0) {
        $contentHighlights->push(
            number_format((int) $article->diamonds, 0, ',', '.') . ' Diamanten'
        );
    }

    if ($article->rank) {
        $contentHighlights->push($article->rank->rank_name . '-Rang');
    }

    if ($badgeCodes->isNotEmpty()) {
        $contentHighlights->push(
            number_format($badgeCodes->count(), 0, ',', '.')
                . ($badgeCodes->count() === 1 ? ' Badge' : ' Badges')
        );
    }

    if ($furnitureEntries->isNotEmpty()) {
        $contentHighlights->push(
            number_format($furnitureEntries->sum('amount'), 0, ',', '.')
                . ' Möbelstücke'
        );
    }
@endphp

<article class="hp-commerce-package hp-commerce-package--{{ $variant }}">
    <div class="hp-commerce-package__visual">
        @if($isPrimeSelected)
            <span class="hp-commerce-package__selection">
                <i aria-hidden="true">✦</i>
                {{ $article->recommendationLabel() }}
            </span>
        @elseif($article->is_giftable)
            <span class="hp-commerce-package__selection">
                <i aria-hidden="true">◇</i>
                Verschenkbar
            </span>
        @endif

        <img
            src="{{ $article->icon_url }}"
            alt="{{ $article->presentationName() }}"
            loading="lazy"
            onerror="this.style.display='none';this.parentElement.classList.add('is-placeholder');"
        >

        <span class="hp-commerce-package__fallback" aria-hidden="true">
            <i>H</i>
            <small>PRIME</small>
        </span>
    </div>

    <div class="hp-commerce-package__body">
        <div class="hp-commerce-package__headline">
            <div>
                <small>{{ $isPrimeSelected ? 'HABBO PRIME EMPFEHLUNG' : 'COMMERCE-PAKET' }}</small>
                <h3>{{ $article->presentationName() }}</h3>
            </div>
            <strong>{{ $article->formattedPrice() }} <span>€</span></strong>
        </div>

        <p>
            {{ \Illuminate\Support\Str::limit(
                trim($article->presentationDescription()),
                $variant === 'primary' ? 185 : 125
            ) }}
        </p>

        @if($contentHighlights->isNotEmpty())
            <div class="hp-commerce-package__highlights">
                @foreach($contentHighlights->take($variant === 'primary' ? 5 : 4) as $highlight)
                    <span>{{ $highlight }}</span>
                @endforeach
            </div>
        @endif

        @if($article->features->isNotEmpty())
            <ul class="hp-commerce-package__features">
                @foreach($article->features->take($variant === 'primary' ? 3 : 2) as $feature)
                    <li>
                        <span aria-hidden="true">✓</span>
                        {{ $feature->content }}
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="hp-commerce-package__status">
            @if(! $isPurchasable)
                <span class="is-sold-out">
                    {{ $article->availabilityLabel() }}
                </span>
            @elseif($canAfford)
                <span class="is-ready">
                    <i></i>
                    Guthaben ausreichend
                </span>
            @else
                <span class="is-missing">
                    Noch
                    {{ number_format(
                        max(0, (float) $article->price() - $balance),
                        2,
                        ',',
                        '.'
                    ) }}
                    € erforderlich
                </span>
            @endif
        </div>

        <div class="hp-commerce-package__actions">
            @if(! $isPurchasable)
                <button
                    class="hp-commerce-button hp-commerce-button--disabled"
                    type="button"
                    disabled
                >
                    {{ $article->availabilityLabel() }}
                    <strong>{{ $article->formattedPrice() }} €</strong>
                </button>
            @elseif($canAfford)
                <form
                    action="{{ route('shop.buy', $article) }}"
                    method="POST"
                    data-commerce-purchase-form
                    data-package-name="{{ $article->presentationName() }}"
                >
                    @csrf
                    <button
                        class="hp-commerce-button hp-commerce-button--primary"
                        type="submit"
                    >
                        Jetzt kaufen
                        <strong>{{ $article->formattedPrice() }} €</strong>
                    </button>
                </form>
            @else
                <a
                    class="hp-commerce-button hp-commerce-button--primary"
                    href="#commerce-balance"
                >
                    Guthaben aufladen
                    <strong>{{ $article->formattedPrice() }} €</strong>
                </a>
            @endif
        </div>

        <details class="hp-commerce-package__details">
            <summary>
                <span>Paketdetails und Geschenkoption</span>
                <i aria-hidden="true">＋</i>
            </summary>

            <div class="hp-commerce-package__details-content">
                <section>
                    <h4>Paketinhalt</h4>

                    <div class="hp-commerce-content-list">
                        @if((int) $article->credits > 0)
                            <div>
                                <span aria-hidden="true">T</span>
                                <p>
                                    <strong>{{ number_format((int) $article->credits, 0, ',', '.') }} Taler</strong>
                                    <small>Hotelwährung</small>
                                </p>
                            </div>
                        @endif

                        @if((int) $article->duckets > 0)
                            <div>
                                <span aria-hidden="true">D</span>
                                <p>
                                    <strong>{{ number_format((int) $article->duckets, 0, ',', '.') }} Duckets</strong>
                                    <small>Aktivitätswährung</small>
                                </p>
                            </div>
                        @endif

                        @if((int) $article->diamonds > 0)
                            <div>
                                <span aria-hidden="true">◆</span>
                                <p>
                                    <strong>{{ number_format((int) $article->diamonds, 0, ',', '.') }} Diamanten</strong>
                                    <small>Premiumwährung</small>
                                </p>
                            </div>
                        @endif

                        @if($article->rank)
                            <div>
                                <span aria-hidden="true">♛</span>
                                <p>
                                    <strong>{{ $article->rank->rank_name }}</strong>
                                    <small>Hotelrang</small>
                                </p>
                            </div>
                        @endif
                    </div>
                </section>

                @if($badgeCodes->isNotEmpty())
                    <section>
                        <h4>Enthaltene Badges</h4>
                        <div class="hp-commerce-assets">
                            @foreach($badgeCodes as $badge)
                                <span title="{{ $badge }}">
                                    <img
                                        src="/client/flash/c_images/album1584/{{ $badge }}.gif"
                                        alt="{{ $badge }}"
                                        loading="lazy"
                                    >
                                    <small>{{ $badge }}</small>
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($furnitureEntries->isNotEmpty())
                    <section>
                        <h4>Enthaltene Möbel</h4>
                        <div class="hp-commerce-assets">
                            @foreach($furnitureEntries as $entry)
                                @php($furni = $furnitureItems->get($entry['item_id']))
                                <span title="{{ $furni?->public_name ?: 'Möbel #' . $entry['item_id'] }}">
                                    @if($furni)
                                        <img
                                            src="{{ $furni->icon() }}"
                                            alt="{{ $furni->public_name }}"
                                            loading="lazy"
                                        >
                                    @else
                                        <i aria-hidden="true">?</i>
                                    @endif
                                    <small>{{ $entry['amount'] }}×</small>
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($article->features->count() > 2)
                    <section>
                        <h4>Weitere Vorteile</h4>
                        <ul class="hp-commerce-package__features hp-commerce-package__features--all">
                            @foreach($article->features->skip(2) as $feature)
                                <li>
                                    <span aria-hidden="true">✓</span>
                                    {{ $feature->content }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if($article->is_giftable && $isPurchasable)
                    <section class="hp-commerce-gift">
                        <h4>Paket verschenken</h4>
                        <form
                            action="{{ route('shop.buy', $article) }}"
                            method="POST"
                            data-commerce-purchase-form
                            data-package-name="{{ $article->presentationName() }}"
                        >
                            @csrf
                            <label for="commerce-receiver-{{ $article->id }}">
                                Empfänger
                            </label>
                            <input
                                id="commerce-receiver-{{ $article->id }}"
                                name="receiver"
                                type="text"
                                maxlength="25"
                                placeholder="Exakter Benutzername"
                                required
                            >

                            @if($canAfford)
                                <button class="hp-commerce-button" type="submit">
                                    Paket verschenken
                                </button>
                            @else
                                <a
                                    class="hp-commerce-button"
                                    href="#commerce-balance"
                                >
                                    Erst Guthaben aufladen
                                </a>
                            @endif
                        </form>
                    </section>
                @endif
            </div>
        </details>
    </div>
</article>
