<x-app-layout>
    @push('title', 'Shop')

    @php
        $shopUrl = static function (
            ?string $categorySlug = null,
            array $overrides = [],
        ): string {
            $query = array_filter(
                array_merge(
                    request()->only(['q', 'sort']),
                    $overrides
                ),
                static fn ($value): bool => $value !== null && $value !== ''
            );

            $url = $categorySlug
                ? route('shop.index', ['category' => $categorySlug])
                : route('shop.index');

            return $query === []
                ? $url
                : $url . '?' . http_build_query($query);
        };

        $balance = (float) auth()->user()->website_balance;
        $primaryPackage = $primeSelection->first();
        $secondaryPackages = $primeSelection->skip(1)->values();
        $hasCatalogResults = $articles->isNotEmpty();
    @endphp

    <section class="hp-commerce">
        <header class="hp-commerce-hero">
            <div class="hp-commerce-hero__copy">
                <span class="hp-commerce-kicker">HABBO PRIME COMMERCE</span>
                <h1>
                    Besondere Pakete für dein
                    <em>Habbo-Erlebnis.</em>
                </h1>
                <p>
                    Entdecke exklusive Inhalte, sichtbare Vorteile und Geschenke
                    für Freunde. Jeder Kauf unterstützt gleichzeitig den Betrieb
                    und die Weiterentwicklung von Habbo.
                </p>

                <div class="hp-commerce-hero__benefits">
                    <span><i aria-hidden="true">✓</i>Sofortige Gutschrift</span>
                    <span><i aria-hidden="true">✓</i>Klare Paketinhalte</span>
                    <span><i aria-hidden="true">✓</i>Sicher geprüft</span>
                </div>

                <div class="hp-commerce-hero__actions">
                    <a
                        class="hp-commerce-button hp-commerce-button--primary"
                        href="{{ $showPrimeSelection && $primeSelection->isNotEmpty()
                            ? '#commerce-prime-selection'
                            : '#commerce-packages' }}"
                    >
                        Pakete entdecken
                    </a>
                    <a class="hp-commerce-button" href="#commerce-balance">
                        Guthaben aufladen
                    </a>
                </div>
            </div>

            <aside class="hp-commerce-wallet">
                <div class="hp-commerce-wallet__head">
                    <span aria-hidden="true">€</span>
                    <div>
                        <small>DEIN SHOP-GUTHABEN</small>
                        <strong>{{ number_format($balance, 2, ',', '.') }} €</strong>
                    </div>
                </div>

                <p>Direkt verfügbar für alle Pakete und Geschenke.</p>

                <div class="hp-commerce-wallet__range">
                    <span>Preisspanne</span>
                    <strong>
                        {{ number_format((float) $priceRange['minimum'], 2, ',', '.') }}
                        –
                        {{ number_format((float) $priceRange['maximum'], 2, ',', '.') }} €
                    </strong>
                </div>

                <div class="hp-commerce-wallet__stats">
                    <article>
                        <span>Pakete</span>
                        <b>{{ number_format((int) $shopStats['packages'], 0, ',', '.') }}</b>
                    </article>
                    <article>
                        <span>Kategorien</span>
                        <b>{{ number_format((int) $shopStats['categories'], 0, ',', '.') }}</b>
                    </article>
                    <article>
                        <span>Verschenkbar</span>
                        <b>{{ number_format((int) $shopStats['giftable'], 0, ',', '.') }}</b>
                    </article>
                </div>

                <span class="hp-commerce-wallet__secure">
                    <i aria-hidden="true"></i>
                    Käufe werden serverseitig geprüft
                </span>
            </aside>
        </header>

        @if($collectibleDesigns->isNotEmpty())
            <section class="hp-commerce-collection" id="commerce-designs">
                <div><span>DESIGN-SAMMLUNG</span><h2>Trage besondere Habbo-Momente.</h2><p>Einmal kaufen, dauerhaft besitzen und jederzeit unter Darstellung aktivieren.</p></div>
                <div class="hp-commerce-collection__grid">
                    @foreach($collectibleDesigns as $design)
                        <article><small>{{ $design->source_label }}</small><strong>{{ $design->name }}</strong><p>{{ $design->description }}</p><footer><b>{{ number_format((int) $design->taler_price, 0, ',', '.') }} Taler</b><form method="POST" action="{{ route('shop.designs.buy', $design) }}">@csrf<button type="submit">Sammeln</button></form></footer></article>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="hp-commerce-discovery">
            <nav class="hp-commerce-categories" aria-label="Shop-Kategorien">
                <a
                    class="{{ $activeCategory === null ? 'is-active' : '' }}"
                    href="{{ $shopUrl(null, ['q' => null]) }}"
                    aria-label="Alle Shop-Pakete anzeigen"
                >
                    <span class="hp-commerce-category__icon">✦</span>
                    <span>
                        <strong>Alle Pakete</strong>
                        <small>{{ number_format((int) $shopStats['packages'], 0, ',', '.') }} verfügbar</small>
                    </span>
                </a>

                @foreach($categories as $category)
                    <a
                        class="{{ $activeCategory?->is($category) ? 'is-active' : '' }}"
                        href="{{ $shopUrl($category->slug, ['q' => null]) }}"
                        aria-label="Shop-Kategorie {{ $category->name }} öffnen"
                    >
                        <span class="hp-commerce-category__icon">
                            @if(filled($category->icon))
                                <img
                                    src="{{ $category->icon }}"
                                    alt=""
                                    loading="lazy"
                                    onerror="this.style.display='none';this.parentElement.classList.add('is-fallback');"
                                >
                            @endif
                            <i>{{ mb_strtoupper(mb_substr($category->name, 0, 1)) }}</i>
                        </span>
                        <span>
                            <strong>{{ $category->name }}</strong>
                            <small>{{ number_format((int) $category->articles_count, 0, ',', '.') }} Pakete</small>
                        </span>
                    </a>
                @endforeach
            </nav>

            <form
                class="hp-commerce-search"
                method="GET"
                action="{{ $activeCategory
                    ? route('shop.index', ['category' => $activeCategory->slug])
                    : route('shop.index') }}"
            >
                <label>
                    <span aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Paket oder Inhalt suchen …"
                        autocomplete="off"
                        aria-label="Shop-Pakete durchsuchen"
                    >
                </label>

                <select name="sort" aria-label="Pakete sortieren">
                    <option value="recommended" {{ $sort === 'recommended' ? 'selected' : '' }}>
                        Empfohlen
                    </option>
                    <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>
                        Preis aufsteigend
                    </option>
                    <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>
                        Preis absteigend
                    </option>
                    <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>
                        Name A–Z
                    </option>
                </select>

                <button type="submit">Anwenden</button>

                @if($search !== '' || $sort !== 'recommended')
                    <a href="{{ $shopUrl($activeCategory?->slug, ['q' => null, 'sort' => null]) }}">
                        Zurücksetzen
                    </a>
                @endif
            </form>
        </div>

        <div class="hp-commerce-layout">
            <div class="hp-commerce-main">
                @if($showPrimeSelection && $primaryPackage)
                    <section
                        class="hp-commerce-prime-selection"
                        id="commerce-prime-selection"
                    >
                        <div class="hp-commerce-section-head">
                            <div>
                                <small>PRIME-AUSWAHL</small>
                                <h2>Unsere empfohlenen Pakete</h2>
                                <p>
                                    Sorgfältig ausgewählt, klar priorisiert
                                    und ohne doppelte Katalogeinträge.
                                </p>
                            </div>
                            <span>{{ $primeSelection->count() }} Empfehlungen</span>
                        </div>

                        <div class="hp-commerce-prime-grid hp-commerce-package-list">
                            @include('shop.partials.package-card', [
                                'article' => $primaryPackage,
                                'balance' => $balance,
                                'variant' => 'primary',
                                'isPrimeSelected' => true,
                            ])

                            @if($secondaryPackages->isNotEmpty())
                                <div class="hp-commerce-prime-grid__secondary">
                                    @foreach($secondaryPackages as $article)
                                        @include('shop.partials.package-card', [
                                            'article' => $article,
                                            'balance' => $balance,
                                            'variant' => 'secondary',
                                            'isPrimeSelected' => true,
                                        ])
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="hp-commerce-support hp-commerce-support--inline">
                        <span aria-hidden="true">♥</span>
                        <div>
                            <small>GEMEINSAM HABBO WEITERENTWICKELN</small>
                            <h2>Dein Kauf unterstützt das Projekt direkt.</h2>
                            <p>
                                Commerce finanziert Server, Infrastruktur,
                                Wartung, Entwicklung und neue Community-Inhalte.
                            </p>
                            <div class="hp-commerce-support__points">
                                <span>Server</span>
                                <span>Entwicklung</span>
                                <span>Community</span>
                            </div>
                        </div>
                    </section>
                @endif

                @if($hasCatalogResults)
                    <section
                        class="hp-commerce-catalog"
                        id="commerce-packages"
                    >
                        <div class="hp-commerce-section-head">
                            <div>
                                <small>
                                    {{ $activeCategory
                                        ? 'KATEGORIE'
                                        : ($search !== '' ? 'SUCHERGEBNISSE' : 'WEITERE PAKETE') }}
                                </small>
                                <h2>{{ $activeCategory?->name ?: ($search !== '' ? 'Passende Pakete' : 'Alle weiteren Pakete') }}</h2>
                                <p>
                                    {{ $search !== ''
                                        ? 'Ergebnisse für „' . $search . '“.'
                                        : 'Paket öffnen, Inhalte prüfen und anschließend sicher kaufen.' }}
                                </p>
                            </div>

                            <span>
                                {{ number_format($articles->count(), 0, ',', '.') }}
                                {{ $articles->count() === 1 ? 'Paket' : 'Pakete' }}
                            </span>
                        </div>

                        <div class="hp-commerce-catalog-grid hp-commerce-package-list {{ $articles->count() === 1 ? 'is-single' : '' }}">
                            @foreach($articles as $article)
                                @include('shop.partials.package-card', [
                                    'article' => $article,
                                    'balance' => $balance,
                                    'variant' => 'standard',
                                    'isPrimeSelected' => false,
                                ])
                            @endforeach
                        </div>
                    </section>
                @elseif(! $showPrimeSelection || $primeSelection->isEmpty())
                    <div class="hp-commerce-empty" id="commerce-packages">
                        <span aria-hidden="true">⌕</span>
                        <strong>Keine passenden Pakete gefunden</strong>
                        <p>
                            Ändere den Suchbegriff oder öffne wieder die vollständige Shop-Auswahl.
                        </p>
                        <a href="{{ route('shop.index') }}">Alle Pakete anzeigen</a>
                    </div>
                @endif
            </div>

            <aside class="hp-commerce-sidebar">
                <section class="hp-commerce-panel hp-commerce-panel--balance" id="commerce-balance">
                    <div class="hp-commerce-panel__head">
                        <span aria-hidden="true">＋</span>
                        <div>
                            <small>GUTHABEN</small>
                            <h2>{{ number_format($balance, 2, ',', '.') }} € verfügbar</h2>
                        </div>
                    </div>

                    <div class="hp-commerce-method-status">
                        @foreach($paymentMethods as $method)
                            <a
                                class="is-{{ $method['status'] }}"
                                href="{{ $method['target'] }}"
                                aria-label="{{ $method['name'] }}: {{ $method['status_label'] }}"
                            >
                                <span>{{ $method['icon'] }}</span>
                                <strong>{{ $method['name'] }}</strong>
                                <small>{{ $method['status_label'] }}</small>
                            </a>
                        @endforeach
                    </div>

                    <div id="commerce-paypal">
                        @if($paypalReady)
                            <form
                                class="hp-commerce-topup"
                                action="{{ route('paypal.process-transaction') }}"
                                method="GET"
                            >
                                @csrf
                                <label for="commerce-topup-amount">PayPal-Aufladung</label>
                                <div>
                                    <input
                                        id="commerce-topup-amount"
                                        name="amount"
                                        type="number"
                                        min="1"
                                        step="1"
                                        value="5"
                                        required
                                    >
                                    <span>€</span>
                                </div>
                                <button
                                    class="hp-commerce-button hp-commerce-button--primary"
                                    type="submit"
                                >
                                    Mit PayPal aufladen
                                </button>
                            </form>
                        @else
                            <div class="hp-commerce-panel__notice">
                                <span aria-hidden="true">○</span>
                                <p>
                                    PayPal-Aufladung ist derzeit nicht verfügbar.
                                    Gutscheine können weiterhin verwendet werden.
                                </p>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="hp-commerce-panel" id="commerce-voucher">
                    <div class="hp-commerce-panel__head">
                        <span aria-hidden="true">◇</span>
                        <div>
                            <small>GUTSCHEIN</small>
                            <h2>Code einlösen</h2>
                        </div>
                    </div>

                    <form
                        class="hp-commerce-voucher"
                        action="{{ route('shop.use-voucher') }}"
                        method="POST"
                    >
                        @csrf
                        <label for="commerce-voucher-code">Gutscheincode</label>
                        <input
                            id="commerce-voucher-code"
                            name="code"
                            type="text"
                            maxlength="255"
                            placeholder="Code eingeben"
                            autocomplete="off"
                            required
                        >

                        <x-site-captchas />

                        <button class="hp-commerce-button" type="submit">
                            Gutschein einlösen
                        </button>
                    </form>
                </section>

                <section class="hp-commerce-panel hp-commerce-panel--trust">
                    <div class="hp-commerce-panel__head">
                        <span aria-hidden="true">✓</span>
                        <div>
                            <small>SICHER EINKAUFEN</small>
                            <h2>Vor dem Kauf</h2>
                        </div>
                    </div>

                    <ul>
                        <li>Paketinhalt vollständig prüfen</li>
                        <li>Empfängernamen exakt schreiben</li>
                        <li>Bei Rangpaketen aktuellen Rang beachten</li>
                        <li>Bei Problemen das Hilfezentrum nutzen</li>
                    </ul>

                    <a href="{{ route('help-center.index') }}">
                        Hilfezentrum öffnen →
                    </a>
                </section>
            </aside>
        </div>

    </section>

    @push('javascript')
        <script>
            document.addEventListener('submit', function (event) {
                const form = event.target.closest('[data-commerce-purchase-form]');

                if (!form) {
                    return;
                }

                const packageName = form.dataset.packageName || 'dieses Paket';
                const receiver = form.querySelector('[name="receiver"]');
                const recipientText = receiver && receiver.value.trim() !== ''
                    ? ' für ' + receiver.value.trim()
                    : '';

                if (!window.confirm('„' + packageName + '“' + recipientText + ' wirklich kaufen?')) {
                    event.preventDefault();
                }
            });

            document.addEventListener('toggle', function (event) {
                const details = event.target;

                if (
                    !(details instanceof HTMLDetailsElement)
                    || !details.classList.contains('hp-commerce-package__details')
                    || !details.open
                ) {
                    return;
                }

                document
                    .querySelectorAll('.hp-commerce-package__details[open]')
                    .forEach(function (otherDetails) {
                        if (otherDetails !== details) {
                            otherDetails.open = false;
                        }
                    });
            }, true);
        </script>
    @endpush
</x-app-layout>
