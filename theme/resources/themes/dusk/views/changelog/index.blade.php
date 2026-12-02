<x-app-layout>
    @push('title', 'Changelog - ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $typeMeta = [
            'new' => ['label' => 'Neu', 'icon' => '+', 'class' => 'is-new'],
            'feature' => ['label' => 'Feature', 'icon' => '◆', 'class' => 'is-feature'],
            'design' => ['label' => 'Design', 'icon' => '✦', 'class' => 'is-design'],
            'improvement' => ['label' => 'Verbessert', 'icon' => '↑', 'class' => 'is-improvement'],
            'change' => ['label' => 'Geändert', 'icon' => '↻', 'class' => 'is-change'],
            'fix' => ['label' => 'Behoben', 'icon' => '✓', 'class' => 'is-fix'],
            'security' => ['label' => 'Sicherheit', 'icon' => '▣', 'class' => 'is-security'],
            'accessibility' => ['label' => 'Barrierefreiheit', 'icon' => '◎', 'class' => 'is-improvement'],
            'prime' => ['label' => 'Prime', 'icon' => '★', 'class' => 'is-prime'],
        ];

        $statusMeta = [
            'stable' => ['label' => 'Stabil', 'class' => 'is-stable'],
            'rc' => ['label' => 'Release Candidate', 'class' => 'is-rc'],
            'beta' => ['label' => 'Beta', 'class' => 'is-beta'],
            'hotfix' => ['label' => 'Hotfix', 'class' => 'is-hotfix'],
        ];

        $categoryLabels = [
            'dashboard' => 'Dashboard',
            'website' => 'Website',
            'prime' => 'Habbo Prime',
            'shop' => 'Shop',
            'community' => 'Community',
            'help-center' => 'Hilfezentrum',
            'news' => 'News',
            'bugfix' => 'Fehlerbehebungen',
            'security' => 'Sicherheit',
            'quality' => 'Qualität',
        ];

        $filtersActive = $search !== '' || $activeCategory !== 'all' || $activeType !== 'all';
    @endphp

    <section class="hp-changelog-page">
        <div class="hp-changelog-bg"></div>

        <div class="hp-container hp-changelog-hero">
            <div class="hp-changelog-hero__copy">
                <span class="hp-changelog-kicker"><i></i> Habbo Prime Release Center</span>
                <h1>Was ist neu?</h1>
                <p>Hier findest du die abgeschlossenen Habbo-Prime-Releases. Interne Teststände und kleine Entwicklungsschritte werden bewusst zusammengefasst, damit die Übersicht klar und verständlich bleibt.</p>

                <div class="hp-changelog-hero__facts" aria-label="Changelog-Übersicht">
                    <span><strong>{{ method_exists($versions, 'total') ? $versions->total() : $versions->count() }}</strong> {{ (method_exists($versions, 'total') ? $versions->total() : $versions->count()) === 1 ? 'Release' : 'Releases' }}</span>
                    <span><strong>{{ $categories->count() }}</strong> Bereiche</span>
                    <span><strong>{{ $types->sum('total') }}</strong> Änderungen</span>
                </div>
            </div>

            <aside class="hp-changelog-current">
                <span>Aktueller öffentlicher Stand</span>
                @if($currentVersion)
                    <strong>{{ $currentVersion->version }}</strong>
                    <em>{{ $currentVersion->codename ?: 'Habbo Prime' }}</em>
                    @if($currentVersion->summary)
                        <p>{{ $currentVersion->summary }}</p>
                    @endif
                    <div class="hp-changelog-current__meta">
                        <small>{{ optional(\Illuminate\Support\Carbon::parse($currentVersion->release_date))->format('d.m.Y') }}</small>
                        @php($currentStatus = $statusMeta[$currentVersion->status] ?? ['label' => ucfirst($currentVersion->status), 'class' => ''])
                        <b class="hp-release-status {{ $currentStatus['class'] }}">{{ $currentStatus['label'] }}</b>
                    </div>
                @else
                    <strong>{{ config('hubbo-prime.version', 'v38.4.38') }}</strong>
                    <em>{{ config('hubbo-prime.codename', 'Summit') }}</em>
                    <p>Der veröffentlichte Habbo-Prime-Stand wird nach der nächsten Datenbankmigration automatisch synchronisiert.</p>
                @endif
            </aside>
        </div>

        <div class="hp-container hp-changelog-layout">
            <aside class="hp-changelog-sidebar">
                <form class="hp-changelog-search" method="GET" action="{{ route('changelog.index') }}">
                    <label for="changelog-search">Changelog durchsuchen</label>
                    <div>
                        <input id="changelog-search" type="search" name="q" value="{{ $search }}" placeholder="Version oder Funktion ...">
                        <button type="submit">Suchen</button>
                    </div>
                    @if($activeCategory !== 'all')
                        <input type="hidden" name="category" value="{{ $activeCategory }}">
                    @endif
                    @if($activeType !== 'all')
                        <input type="hidden" name="type" value="{{ $activeType }}">
                    @endif
                </form>

                @if($filtersActive)
                    <a class="hp-changelog-reset" href="{{ route('changelog.index') }}">Alle Filter zurücksetzen</a>
                @endif

                <div class="hp-changelog-filter-card">
                    <span>Bereiche</span>
                    <a class="{{ $activeCategory === 'all' ? 'is-active' : '' }}" href="{{ route('changelog.index', array_filter(['q' => $search, 'type' => $activeType !== 'all' ? $activeType : null])) }}">Alle</a>
                    @foreach($categories as $category)
                        <a class="{{ $activeCategory === $category->category ? 'is-active' : '' }}" href="{{ route('changelog.index', array_filter(['q' => $search, 'category' => $category->category, 'type' => $activeType !== 'all' ? $activeType : null])) }}">
                            {{ $categoryLabels[$category->category] ?? ucfirst($category->category) }}
                            <small>{{ $category->total }}</small>
                        </a>
                    @endforeach
                </div>

                <div class="hp-changelog-filter-card">
                    <span>Änderungsarten</span>
                    <a class="{{ $activeType === 'all' ? 'is-active' : '' }}" href="{{ route('changelog.index', array_filter(['q' => $search, 'category' => $activeCategory !== 'all' ? $activeCategory : null])) }}">Alle</a>
                    @foreach($types as $filterType)
                        @php($meta = $typeMeta[$filterType->type] ?? ['label' => ucfirst($filterType->type), 'icon' => '•'])
                        <a class="{{ $activeType === $filterType->type ? 'is-active' : '' }}" href="{{ route('changelog.index', array_filter(['q' => $search, 'category' => $activeCategory !== 'all' ? $activeCategory : null, 'type' => $filterType->type])) }}">
                            <span class="hp-changelog-filter-name"><i>{{ $meta['icon'] }}</i>{{ $meta['label'] }}</span>
                            <small>{{ $filterType->total }}</small>
                        </a>
                    @endforeach
                </div>
            </aside>

            <div class="hp-changelog-feed">
                @if($tablesMissing)
                    <div class="hp-changelog-empty">
                        <strong>Changelog noch nicht eingerichtet</strong>
                        <p>Führe <code>php artisan migrate</code> aus. Dabei wird auch der aktuelle Stand v38.4 „Summit“ eingetragen.</p>
                    </div>
                @elseif($versions->isEmpty())
                    <div class="hp-changelog-empty">
                        <strong>Keine passenden Releases gefunden</strong>
                        <p>Entferne einzelne Filter oder verwende einen allgemeineren Suchbegriff.</p>
                        <a href="{{ route('changelog.index') }}">Zur vollständigen Übersicht</a>
                    </div>
                @endif

                @foreach($versions as $version)
                    @php($status = $statusMeta[$version->status] ?? ['label' => ucfirst($version->status), 'class' => ''])
                    <article class="hp-release-card {{ $version->is_current ? 'is-current' : '' }}" id="{{ \Illuminate\Support\Str::slug($version->version) }}">
                        <header class="hp-release-card__head">
                            <div>
                                <span>{{ $categoryLabels[$version->category] ?? ucfirst($version->category) }}</span>
                                <h2>{{ $version->version }} @if($version->codename) <small>— {{ $version->codename }}</small> @endif</h2>
                                @if($version->summary)
                                    <p>{{ $version->summary }}</p>
                                @endif
                            </div>
                            <div class="hp-release-card__meta">
                                @if($version->is_current)
                                    <b class="hp-current-pill">Aktueller Stand</b>
                                @endif
                                <b class="hp-release-status {{ $status['class'] }}">{{ $status['label'] }}</b>
                                <time datetime="{{ $version->release_date }}">{{ optional(\Illuminate\Support\Carbon::parse($version->release_date))->format('d.m.Y') }}</time>
                            </div>
                        </header>

                        <div class="hp-release-entries">
                            @foreach($version->entries as $entry)
                                @php($meta = $typeMeta[$entry->type] ?? ['label' => ucfirst($entry->type), 'icon' => '•', 'class' => ''])
                                <div class="hp-release-entry {{ $meta['class'] }}">
                                    <div class="hp-release-entry__badge" aria-hidden="true">{{ $meta['icon'] }}</div>
                                    <div>
                                        <span>{{ $meta['label'] }}</span>
                                        <strong>{{ $entry->title }}</strong>
                                        @if($entry->description)
                                            <p>{{ $entry->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach

                @if(method_exists($versions, 'hasPages') && $versions->hasPages())
                    <nav class="hp-changelog-pagination" aria-label="Changelog-Seiten">
                        @if($versions->onFirstPage())
                            <span aria-disabled="true">← Neuer</span>
                        @else
                            <a href="{{ $versions->previousPageUrl() }}">← Neuer</a>
                        @endif
                        <strong>Seite {{ $versions->currentPage() }} von {{ $versions->lastPage() }}</strong>
                        @if($versions->hasMorePages())
                            <a href="{{ $versions->nextPageUrl() }}">Älter →</a>
                        @else
                            <span aria-disabled="true">Älter →</span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>
</x-app-layout>
