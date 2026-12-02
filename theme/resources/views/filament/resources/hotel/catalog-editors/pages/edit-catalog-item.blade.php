<x-filament-panels::page>
    <section class="hp-hk-catalog-item-summary">
        @if ($this->iconUrl)
            <img
                src="{{ $this->iconUrl }}"
                alt=""
                class="hp-hk-catalog-item-image hp-pixelated"
            />
        @endif

        <div class="hp-hk-catalog-item-summary__copy">
            <span class="hp-hk-resource-card__eyebrow">Katalogmöbel</span>
            <h2>{{ $record->catalog_name }}</h2>
            <p>
                Katalog-ID <code>{{ $record->id }}</code>
                @if ($itemBase)
                    · Basis-ID <code>{{ $itemBase->id }}</code>
                    · <code>{{ $itemBase->item_name }}</code>
                @endif
            </p>
        </div>
    </section>

    <section
        class="hp-hk-catalog-item-editor"
        x-data="{ tab: 'catalog' }"
    >
        <nav class="hp-hk-catalog-item-tabs" role="tablist" aria-label="Möbelbereiche">
            <button
                type="button"
                class="hp-hk-catalog-tab"
                x-bind:class="{ 'is-active': tab === 'catalog' }"
                x-on:click="tab = 'catalog'"
                role="tab"
                x-bind:aria-selected="tab === 'catalog' ? 'true' : 'false'"
            >
                Katalogeintrag
            </button>

            <button
                type="button"
                class="hp-hk-catalog-tab"
                x-bind:class="{ 'is-active': tab === 'base' }"
                x-on:click="tab = 'base'"
                role="tab"
                x-bind:aria-selected="tab === 'base' ? 'true' : 'false'"
                @if (! $itemBase) disabled @endif
            >
                Basisdaten
            </button>

            <button
                type="button"
                class="hp-hk-catalog-tab"
                x-bind:class="{ 'is-active': tab === 'rooms' }"
                x-on:click="tab = 'rooms'"
                role="tab"
                x-bind:aria-selected="tab === 'rooms' ? 'true' : 'false'"
            >
                In Räumen platziert
                <span class="hp-hk-catalog-tab-count">{{ $this->roomPlacements->count() }}</span>
            </button>

            <button
                type="button"
                class="hp-hk-catalog-tab"
                x-bind:class="{ 'is-active': tab === 'owners' }"
                x-on:click="tab = 'owners'"
                role="tab"
                x-bind:aria-selected="tab === 'owners' ? 'true' : 'false'"
            >
                Besitzer
                <span class="hp-hk-catalog-tab-count">{{ $this->ownerSummary->count() }}</span>
            </button>
        </nav>

        <div x-show="tab === 'catalog'" class="hp-hk-catalog-item-panel" role="tabpanel">
            <form wire:submit.prevent="saveCatalog" class="hp-hk-form-stack">
                {{ $this->catalogForm }}
                <div class="hp-hk-form-actions">
                    {{ $this->saveCatalogAction }}
                </div>
            </form>
        </div>

        <div x-show="tab === 'base'" x-cloak class="hp-hk-catalog-item-panel" role="tabpanel">
            @if ($itemBase)
                <form wire:submit.prevent="saveItemBase" class="hp-hk-form-stack">
                    {{ $this->itemBaseForm }}
                    <div class="hp-hk-form-actions">
                        {{ $this->saveItemBaseAction }}
                    </div>
                </form>
            @else
                <div class="hp-hk-inline-notice is-warning">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" />
                    <span>
                        <strong>Basisdatensatz fehlt</strong>
                        <small>
                            Für <code>item_ids = {{ $record->item_ids }}</code> wurde kein passender Eintrag in
                            <code>items_base</code> gefunden. Korrigiere im ersten Tab die Basis-ID.
                        </small>
                    </span>
                </div>
            @endif
        </div>

        <div x-show="tab === 'rooms'" x-cloak class="hp-hk-catalog-item-panel" role="tabpanel">
            @if ($this->roomPlacements->isEmpty())
                <div class="hp-hk-inline-empty">
                    <x-filament::icon icon="heroicon-o-home-modern" />
                    <strong>In keinem Raum platziert</strong>
                    <span>Dieses Möbelstück ist derzeit in keinem Raum vorhanden.</span>
                </div>
            @else
                <div class="hp-hk-data-table-wrap">
                    <table class="hp-hk-data-table">
                        <thead>
                            <tr>
                                <th>Raum</th>
                                <th>Besitzer</th>
                                <th>Status</th>
                                <th class="is-numeric">Anzahl</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->roomPlacements as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['room']?->name ?? '#'.$row['room']?->id }}</strong>
                                        <small>{{ Str::limit($row['room']?->description, 60) }}</small>
                                    </td>
                                    <td>{{ $row['room']?->owner?->username ?? $row['room']?->owner_name ?? '—' }}</td>
                                    <td>{{ $row['room']?->state ?? '—' }}</td>
                                    <td class="is-numeric"><strong>{{ $row['count'] }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div x-show="tab === 'owners'" x-cloak class="hp-hk-catalog-item-panel" role="tabpanel">
            @if ($this->ownerSummary->isEmpty())
                <div class="hp-hk-inline-empty">
                    <x-filament::icon icon="heroicon-o-user-group" />
                    <strong>Keine Besitzer gefunden</strong>
                    <span>Dieses Möbelstück befindet sich derzeit in keinem Inventar.</span>
                </div>
            @else
                <div class="hp-hk-data-table-wrap">
                    <table class="hp-hk-data-table">
                        <thead>
                            <tr>
                                <th>Bewohner</th>
                                <th>Rang</th>
                                <th class="is-numeric">Anzahl</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->ownerSummary as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['user']->username }}</strong>
                                        <small>#{{ $row['user']->id }}</small>
                                    </td>
                                    <td>{{ $row['user']->rank }}</td>
                                    <td class="is-numeric"><strong>{{ $row['count'] }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</x-filament-panels::page>
