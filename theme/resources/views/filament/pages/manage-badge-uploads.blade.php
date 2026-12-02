<x-filament-panels::page>
    <div class="hp-hk-upload-layout">
        <section class="hp-hk-resource-card hp-hk-resource-card--form">
            <div class="hp-hk-resource-card__head">
                <div>
                    <span class="hp-hk-resource-card__eyebrow">Neue Hotel-Badges</span>
                    <h2>GIF-Dateien hochladen</h2>
                    <p>Bis zu 20 Dateien gleichzeitig. Badge-Codes werden aus den Dateinamen übernommen.</p>
                </div>
                <span class="hp-hk-resource-count">GIF</span>
            </div>

            <form wire:submit.prevent="save" class="hp-hk-resource-form">
                {{ $this->form }}

                <div class="hp-hk-resource-actions">
                    <x-filament::button type="submit" icon="heroicon-o-arrow-up-tray">
                        Badges hochladen
                    </x-filament::button>
                </div>
            </form>
        </section>

        <aside class="hp-hk-resource-card">
            <div class="hp-hk-resource-card__head">
                <div>
                    <span class="hp-hk-resource-card__eyebrow">Badge-Verzeichnis</span>
                    <h2>Dateibestand</h2>
                    <p>
                        {{ number_format($this->badgeFileCount, 0, ',', '.') }} GIF-Dateien erkannt ·
                        {{ number_format($this->missingTextCount, 0, ',', '.') }} ohne gepflegten Text
                    </p>
                </div>
                <span class="hp-hk-resource-count">{{ $this->badgeFileCount }}</span>
            </div>

            <div class="hp-hk-badge-file-search">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="search"
                        wire:model.live.debounce.300ms="badgeSearch"
                        placeholder="Badge-Code oder Dateiname suchen …"
                    />
                </x-filament::input.wrapper>
            </div>

            @if ($this->badgeFiles->isEmpty())
                <div class="hp-hk-compact-empty">
                    <x-filament::icon icon="heroicon-o-photo" />
                    <strong>Keine passenden GIF-Badges gefunden</strong>
                    <span>Prüfe den Suchbegriff, den Badge-Pfad oder lade die erste Datei hoch.</span>
                </div>
            @else
                <div class="hp-hk-badge-file-grid">
                    @foreach ($this->badgeFiles as $file)
                        <article class="hp-hk-badge-file-card">
                            <div class="hp-hk-badge-file-card__preview">
                                <img
                                    src="{{ $file['url'] }}"
                                    alt="Badge {{ $file['code'] }}"
                                    loading="lazy"
                                    onerror="this.closest('article').classList.add('has-preview-error')"
                                >
                            </div>
                            <div class="hp-hk-badge-file-card__body">
                                <strong>{{ $file['code'] }}</strong>
                                <small>{{ number_format($file['size'] / 1024, 1, ',', '.') }} KB</small>
                                <span class="hp-hk-badge-file-status {{ $file['has_text'] ? 'is-complete' : 'is-missing' }}">
                                    {{ $file['has_text'] ? 'Text gepflegt' : 'Text fehlt' }}
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($this->badgeFileCount > 30)
                    <p class="hp-hk-resource-note">Es werden die ersten 30 Treffer angezeigt. Nutze die Suche, um weitere Badge-Codes zu finden.</p>
                @endif
            @endif
        </aside>
    </div>
</x-filament-panels::page>
