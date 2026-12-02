<x-filament-panels::page>
    <div class="hp-news-media-manager">
        <section class="hp-news-media-manager__upload hp-hk-resource-card">
            <div class="hp-hk-resource-card__head">
                <div>
                    <span class="hp-hk-resource-card__eyebrow">Zentrales News-Archiv</span>
                    <h2>Neue Bilder hinzufügen</h2>
                    <p>Alle hochgeladenen Bilder stehen anschließend im Newsformular zur Wiederverwendung bereit.</p>
                </div>
                <span class="hp-hk-resource-count">{{ number_format($this->mediaTotal, 0, ',', '.') }}</span>
            </div>

            <form wire:submit.prevent="upload" class="hp-hk-resource-form">
                {{ $this->form }}

                <div class="hp-hk-resource-actions">
                    <x-filament::button type="submit" icon="heroicon-o-arrow-up-tray">
                        Bilder hochladen
                    </x-filament::button>
                </div>
            </form>
        </section>

        <section class="hp-news-media-manager__library hp-hk-resource-card">
            <div class="hp-news-media-manager__toolbar">
                <div>
                    <span class="hp-hk-resource-card__eyebrow">Medienbestand</span>
                    <h2>Vorhandene Newsbilder</h2>
                    <p>
                        {{ number_format($this->mediaTotal, 0, ',', '.') }}
                        {{ $this->mediaTotal === 1 ? 'Bild gefunden' : 'Bilder gefunden' }}
                    </p>
                </div>

                <label class="hp-news-media-manager__search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <input
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Dateiname durchsuchen …"
                        autocomplete="off"
                    >
                </label>
            </div>

            @if ($this->mediaItems->isEmpty())
                <div class="hp-hk-compact-empty">
                    <x-filament::icon icon="heroicon-o-photo" />
                    <strong>Keine passenden Bilder gefunden</strong>
                    <span>
                        @if ($search !== '')
                            Ändere den Suchbegriff oder lade ein neues Bild hoch.
                        @else
                            Lade das erste Newsbild über den Bereich oben hoch.
                        @endif
                    </span>
                </div>
            @else
                <div class="hp-news-media-manager__grid">
                    @foreach ($this->mediaItems as $item)
                        <article class="hp-news-media-manager__item" wire:key="news-media-{{ md5($item['path']) }}">
                            <a
                                class="hp-news-media-manager__preview"
                                href="{{ $item['url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="Bild in Originalgröße öffnen"
                            >
                                <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}">
                            </a>

                            <div class="hp-news-media-manager__copy">
                                <strong title="{{ $item['name'] }}">{{ $item['name'] }}</strong>
                                <span>
                                    {{ $item['size'] > 0 ? number_format($item['size'] / 1024, 1, ',', '.') . ' KB' : 'Größe unbekannt' }}
                                    @if ($item['modified'] > 0)
                                        · {{ date('d.m.Y, H:i', $item['modified']) }}
                                    @endif
                                </span>
                            </div>

                            <footer>
                                @if ($item['usage_count'] > 0)
                                    <span class="hp-news-media-manager__usage is-used">
                                        {{ $item['usage_count'] }}× verwendet
                                    </span>
                                @else
                                    <span class="hp-news-media-manager__usage">Ungenutzt</span>
                                @endif

                                <div class="hp-news-media-manager__actions">
                                    <a
                                        href="{{ $item['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label="{{ $item['name'] }} öffnen"
                                    >
                                        <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" />
                                    </a>

                                    @if ($this->canDeleteMedia())
                                        <button
                                            type="button"
                                            wire:click="deleteImage(@js($item['path']))"
                                            wire:confirm="Soll dieses Bild wirklich dauerhaft gelöscht werden?"
                                            @disabled($item['usage_count'] > 0)
                                            aria-label="{{ $item['name'] }} löschen"
                                            title="{{ $item['usage_count'] > 0 ? 'Das Bild wird noch von Newsartikeln verwendet.' : 'Bild löschen' }}"
                                        >
                                            <x-filament::icon icon="heroicon-o-trash" />
                                        </button>
                                    @endif
                                </div>
                            </footer>
                        </article>
                    @endforeach
                </div>

                <div class="hp-news-media-manager__pagination">
                    <span>
                        Bilder {{ $this->mediaRangeStart }} bis {{ $this->mediaRangeEnd }}
                        von {{ $this->mediaTotal }}
                    </span>

                    <div>
                        <button
                            type="button"
                            wire:click="previousMediaPage"
                            @disabled($mediaPage <= 1)
                        >
                            Zurück
                        </button>

                        <span>Seite {{ $mediaPage }} von {{ $this->mediaPageCount }}</span>

                        <button
                            type="button"
                            wire:click="nextMediaPage"
                            @disabled($mediaPage >= $this->mediaPageCount)
                        >
                            Weiter
                        </button>
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
