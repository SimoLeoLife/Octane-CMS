@php
    $images = collect($images ?? [])->values();
    $selectedState = $get('image');

    if (is_array($selectedState)) {
        $selectedState = collect($selectedState)->filter()->first();
    }

    $selectedImage = $images->firstWhere('path', $selectedState);
    $containerStatePath = $schemaComponent->getContainer()->getStatePath();
    $targetStatePath = filled($containerStatePath) ? "{$containerStatePath}.image" : 'image';
    $modalId = 'hp-news-image-library-' . $operation . '-' . ($record?->getKey() ?? 'new');

    $formatBytes = static function (int $bytes): string {
        if ($bytes <= 0) {
            return 'Größe unbekannt';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return number_format($value, $power === 0 ? 0 : 1, ',', '.') . ' ' . $units[$power];
    };

    /*
     * Only one gallery page is mounted at a time. The previous cumulative
     * "load more" implementation remounted every earlier lazy image whenever
     * the limit changed. Chromium could then leave all previews as empty
     * checkerboards. A fixed page of eager previews avoids that browser issue
     * and keeps large archives predictable.
     */
    $clientImages = $images
        ->map(static fn (array $image): array => [
            'path' => (string) $image['path'],
            'url' => (string) $image['url'],
            'name' => (string) $image['name'],
            'sizeLabel' => $formatBytes((int) ($image['size'] ?? 0)),
        ])
        ->values()
        ->all();
@endphp

<div class="hp-news-library-picker">
    <div class="hp-news-library-picker__summary">
        <div>
            <span class="hp-news-library-picker__eyebrow">Zentrales News-Archiv</span>
            <strong>Vorhandenes Bild auswählen</strong>
            <p>{{ $images->count() }} Bilder stehen allen berechtigten Mitarbeitern zur Verfügung.</p>
        </div>

        @if ($selectedImage)
            <div class="hp-news-library-picker__selected">
                <img src="{{ $selectedImage['url'] }}" alt="">
                <span>
                    <small>Aktuell ausgewählt</small>
                    <strong title="{{ $selectedImage['name'] }}">{{ $selectedImage['name'] }}</strong>
                </span>
            </div>
        @endif
    </div>

    <x-filament::modal
        :id="$modalId"
        close-button
        sticky-header
        teleport="body"
        width="7xl"
        class="hp-news-library-modal"
    >
        <x-slot name="trigger">
            <x-filament::button
                type="button"
                color="gray"
                icon="heroicon-o-photo"
                :disabled="$images->isEmpty()"
            >
                Bildarchiv öffnen
            </x-filament::button>
        </x-slot>

        <x-slot name="heading">
            News-Bildarchiv
        </x-slot>

        <x-slot name="description">
            Suche nach einem Dateinamen und wähle ein Bild in größerer Vorschau als Titelbild aus.
        </x-slot>

        <div
            x-data="{
                query: '',
                page: 1,
                perPage: 36,
                selectedPath: @js($selectedState),
                selectingPath: null,
                images: @js($clientImages),
                get filteredImages() {
                    const needle = this.query.trim().toLocaleLowerCase('de-DE');

                    if (needle === '') {
                        return this.images;
                    }

                    return this.images.filter((image) => image.name.toLocaleLowerCase('de-DE').includes(needle));
                },
                get pageCount() {
                    return Math.max(1, Math.ceil(this.filteredImages.length / this.perPage));
                },
                get pageImages() {
                    const start = (this.page - 1) * this.perPage;

                    return this.filteredImages.slice(start, start + this.perPage);
                },
                get rangeStart() {
                    return this.filteredImages.length === 0 ? 0 : ((this.page - 1) * this.perPage) + 1;
                },
                get rangeEnd() {
                    return Math.min(this.page * this.perPage, this.filteredImages.length);
                },
                changePage(targetPage) {
                    this.page = Math.min(Math.max(1, targetPage), this.pageCount);

                    this.$nextTick(() => {
                        this.$refs.gallery?.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                },
            }"
            x-effect="query; page = 1"
            class="hp-news-library-modal__body"
        >
            <label class="hp-news-library-modal__search">
                <x-filament::icon icon="heroicon-o-magnifying-glass" />
                <input
                    type="search"
                    x-model.debounce.180ms="query"
                    placeholder="Bilder durchsuchen …"
                    autocomplete="off"
                >
                <span>
                    <strong x-text="filteredImages.length"></strong>
                    <span x-text="filteredImages.length === 1 ? 'Bild' : 'Bilder'"></span>
                </span>
            </label>

            @if ($images->isNotEmpty())
                <div class="hp-news-library-results">
                    <div
                        class="hp-news-library-grid"
                        x-ref="gallery"
                        x-show="filteredImages.length > 0"
                    >
                        <template x-for="image in pageImages" :key="image.path">
                            <button
                                type="button"
                                class="hp-news-library-card"
                                x-bind:class="{ 'hp-selected': selectedPath === image.path }"
                                x-bind:disabled="selectingPath !== null"
                                x-on:click="
                                    if (selectingPath !== null) return;

                                    selectingPath = image.path;

                                    $wire.set(@js($targetStatePath), [image.path])
                                        .then(() => {
                                            selectedPath = image.path;
                                            $dispatch('close-modal', { id: @js($modalId) });
                                        })
                                        .catch(() => {})
                                        .finally(() => {
                                            selectingPath = null;
                                        });
                                "
                            >
                                <span class="hp-news-library-card__preview">
                                    <img
                                        x-bind:src="image.url"
                                        x-bind:alt="image.name"
                                        loading="eager"
                                        decoding="async"
                                    >
                                    <span
                                        class="hp-news-library-card__check"
                                        x-show="selectedPath === image.path"
                                        x-cloak
                                    >
                                        <x-filament::icon icon="heroicon-s-check" />
                                    </span>
                                </span>
                                <span class="hp-news-library-card__copy">
                                    <strong x-bind:title="image.name" x-text="image.name"></strong>
                                    <small x-text="image.sizeLabel"></small>
                                </span>
                            </button>
                        </template>
                    </div>

                    <div class="hp-news-library-modal__no-results" x-show="filteredImages.length === 0" x-cloak>
                        <x-filament::icon icon="heroicon-o-photo" />
                        <strong>Keine passenden Bilder gefunden</strong>
                        <span>Versuche einen anderen Dateinamen.</span>
                    </div>

                    <div class="hp-news-library-pagination" x-show="filteredImages.length > 0">
                        <span>
                            Bilder
                            <strong x-text="rangeStart"></strong>
                            bis
                            <strong x-text="rangeEnd"></strong>
                            von
                            <strong x-text="filteredImages.length"></strong>
                        </span>

                        <div class="hp-news-library-pagination__controls">
                            <button
                                type="button"
                                class="hp-news-library-page-button"
                                x-bind:disabled="page <= 1"
                                x-on:click="changePage(page - 1)"
                            >
                                Zurück
                            </button>

                            <span class="hp-news-library-page-indicator">
                                Seite <strong x-text="page"></strong> von <strong x-text="pageCount"></strong>
                            </span>

                            <button
                                type="button"
                                class="hp-news-library-page-button"
                                x-bind:disabled="page >= pageCount"
                                x-on:click="changePage(page + 1)"
                            >
                                Weiter
                            </button>
                        </div>
                    </div>
                </div>
            @else
                <div class="hp-news-library-modal__empty">
                    <x-filament::icon icon="heroicon-o-photo" />
                    <strong>Noch keine Bilder im News-Archiv</strong>
                    <span>Lade links zuerst ein neues Bild hoch. Es steht danach auch anderen Mitarbeitern zur Verfügung.</span>
                </div>
            @endif
        </div>
    </x-filament::modal>

    @if ($images->isEmpty())
        <p class="hp-news-library-picker__empty-note">
            Das Archiv ist noch leer. Hochgeladene Newsbilder erscheinen anschließend automatisch hier.
        </p>
    @endif
</div>
