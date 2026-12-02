<x-app-layout>
    @push('title', 'Auktion erstellen · Marktplatz')

    <div class="hpm-page hp-container">
        <nav class="hpm-breadcrumb"><a href="{{ route('marketplace.index') }}">Marktplatz</a><span>›</span><strong>Auktion erstellen</strong></nav>
        <header class="hpm-subpage-head"><span class="hpm-kicker">NEUE AUKTION</span><h1>Dein Möbel. Deine Auktion.</h1><p>Wähle ein echtes Inventaritem, lege die Regeln fest und veröffentliche es sicher im Habbo Bazaar.</p></header>

        @if(session('success'))
            <div class="hpm-alert"><strong>Erledigt.</strong><span>{{ session('success') }}</span></div>
        @endif

        @if($errors->any())
            <div class="hpm-alert hpm-alert--error"><strong>Bitte prüfe deine Angaben.</strong><span>{{ $errors->first() }}</span></div>
        @endif

        <div class="hpm-create-layout">
            <form class="hpm-create-form" method="POST" action="{{ route('marketplace.store') }}" data-marketplace-create-form>
                @csrf
                <section class="hpm-form-section">
                    <div class="hpm-form-section__head"><b>1</b><div><h2>Item wählen</h2><p>Nur Möbel, die frei in deinem Inventar liegen und vom Hotel als handelbar freigegeben sind.</p></div></div>
                    <label class="hpm-search hpm-inventory-search"><span>⌕</span><input type="search" placeholder="Inventar durchsuchen …" data-marketplace-inventory-search></label>
                    @if($items->isNotEmpty())
                        <div class="hpm-inventory-grid" data-marketplace-inventory-grid>
                            @foreach($items as $item)
                                @php
                                    $base = $item->itemBase;
                                    $name = trim((string) ($base?->public_name ?: $base?->item_name ?: 'Unbekanntes Möbel'));
                                    $rarity = \App\Models\Marketplace\WebsiteMarketplaceAuction::rarityLabelForValue($base?->rare);
                                    $rarityLevel = \App\Models\Marketplace\WebsiteMarketplaceAuction::rarityLevelFromValue($base?->rare);
                                    $circulation = (int) ($circulationCounts[$item->item_id] ?? 0);
                                @endphp
                                <label class="hpm-inventory-item" data-name="{{ mb_strtolower($name) }}">
                                    <input type="radio" name="item_instance_id" value="{{ $item->id }}" data-name="{{ $name }}" data-icon="{{ $base?->icon() }}" data-limited="{{ $item->limited_data }}" data-rarity="{{ $rarity }}" data-rarity-level="{{ $rarityLevel }}" data-circulation="{{ $circulation }}" {{ (string) old('item_instance_id') === (string) $item->id ? 'checked' : '' }} required>
                                    <span class="hpm-inventory-item__visual">
                                        @if($base)
                                            <img src="{{ $base->icon() }}" alt="" loading="lazy" onerror="this.style.display='none';">
                                        @endif
                                    </span>
                                    <span>
                                        <strong>{{ $name }}</strong>
                                        <small>
                                            #{{ $item->id }} · {{ $rarity }} · {{ number_format($circulation, 0, ',', '.') }} im Umlauf
                                            @if($item->limited_data !== '0:0')
                                                · LTD {{ $item->limited_data }}
                                            @endif
                                        </small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="hpm-empty"><strong>Keine handelbaren Möbel verfügbar.</strong><span>Nur Items im Inventar mit aktivierter Handels- und Marktplatzfreigabe können eingestellt werden.</span></div>
                    @endif
                </section>

                <section class="hpm-form-section">
                    <div class="hpm-form-section__head"><b>2</b><div><h2>Preis & Gebote</h2><p>Alle Beträge werden in ganzen Talern verarbeitet.</p></div></div>
                    <div class="hpm-form-grid">
                        <label><span>Startpreis *</span><div class="hpm-money-input"><input type="number" name="start_price" value="{{ old('start_price', 1000) }}" min="1" max="{{ config('hubbo-prime.marketplace.max_price', 1000000000) }}" required><em>Taler</em></div><small>Das erste Gebot darf genau diesem Betrag entsprechen.</small></label>
                        <label><span>Gebotsschritt *</span><div class="hpm-money-input"><input type="number" name="minimum_increment" value="{{ old('minimum_increment', 100) }}" min="1" max="{{ config('hubbo-prime.marketplace.max_price', 1000000000) }}" required><em>Taler</em></div><small>Mindesterhöhung für jedes weitere Gebot.</small></label>
                        <label><span>Mindestpreis optional</span><div class="hpm-money-input"><input type="number" name="reserve_price" value="{{ old('reserve_price') }}" min="1"><em>Taler</em></div><small>Wird er nicht erreicht, gibt es keinen Verkauf.</small></label>
                        <label><span>Sofortkauf optional</span><div class="hpm-money-input"><input type="number" name="buy_now_price" value="{{ old('buy_now_price') }}" min="1"><em>Taler</em></div><small>Käufer können die Auktion sofort beenden.</small></label>
                    </div>
                </section>

                <section class="hpm-form-section">
                    <div class="hpm-form-section__head"><b>3</b><div><h2>Laufzeit & Beschreibung</h2><p>Last-Minute-Gebote können die Auktion automatisch kurz verlängern.</p></div></div>
                    <div class="hpm-duration-options">
                        @foreach(config('hubbo-prime.marketplace.allowed_durations_days', [1,3,7]) as $days)
                            <label><input type="radio" name="duration_days" value="{{ $days }}" {{ (int) old('duration_days', 3) === (int) $days ? 'checked' : '' }}><span><strong>{{ $days }} {{ $days === 1 ? 'Tag' : 'Tage' }}</strong><small>{{ $days === 1 ? 'Kurz & intensiv' : ($days === 3 ? 'Empfohlen' : 'Maximale Reichweite') }}</small></span></label>
                        @endforeach
                    </div>
                    <label class="hpm-note-field"><span>Beschreibung optional</span><textarea name="seller_note" maxlength="500" rows="4" placeholder="Was macht dieses Stück besonders? Keine erfundenen Angaben – beschreibe dein echtes Item.">{{ old('seller_note') }}</textarea><small>Maximal 500 Zeichen.</small></label>
                </section>

                <section class="hpm-form-section hpm-form-section--publish">
                    <div class="hpm-form-section__head"><b>4</b><div><h2>Veröffentlichen</h2><p>Beim Start wird das ausgewählte Möbel aus deinem Spielerinventar in das sichere Marktplatz-Escrow verschoben.</p></div></div>
                    <div class="hpm-safety-note"><i>✓</i><span><strong>Kein Duplizieren, kein Doppelverkauf.</strong><small>Das Möbel bleibt dieselbe Datenbankinstanz und wird erst nach Verkauf, Ablauf oder zulässigem Abbruch wieder einem Spieler zugeordnet.</small></span></div>
                    <button class="hpm-button hpm-button--primary hpm-button--wide" type="submit" {{ $items->isEmpty() ? 'disabled' : '' }}>Auktion verbindlich starten</button>
                </section>
            </form>

            <aside class="hpm-create-preview">
                <span class="hpm-kicker">VORSCHAU</span>
                <div class="hpm-preview-item" data-marketplace-preview>
                    <div class="hpm-preview-item__visual"><img src="" alt="" data-preview-icon hidden><span data-preview-placeholder>◆</span></div>
                    <strong data-preview-name>Noch kein Item gewählt</strong>
                    <small data-preview-limited>Wähle links ein Möbelstück.</small>
                </div>
                <div class="hpm-create-rules"><span><b>{{ number_format((float) config('hubbo-prime.marketplace.sale_fee_percent', 0), 0, ',', '.') }} %</b> Verkaufsgebühr aktuell</span><span><b>{{ number_format($activeCount, 0, ',', '.') }}</b> aktive Auktionen von dir</span><span><b>{{ config('hubbo-prime.marketplace.max_active_per_user', 20) }}</b> maximale aktive Auktionen</span></div>
                <a class="hpm-button hpm-button--ghost hpm-button--wide" href="{{ route('marketplace.activity') }}">Meine Verkäufe ansehen</a>
            </aside>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/hubbo-marketplace.js') }}?v={{ config('hubbo-prime.asset_version', '40.2.0.1') }}" defer></script>
    @endpush
</x-app-layout>
