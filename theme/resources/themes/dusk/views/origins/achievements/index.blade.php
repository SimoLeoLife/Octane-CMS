<x-app-layout>
    @push('title', 'Erfolge & Fortschritt')

    @php
        $filterUrl = static function (array $overrides = []): string {
            $query = array_filter(
                array_merge(
                    request()->only(['q', 'category', 'status']),
                    $overrides
                ),
                static fn ($value): bool =>
                    $value !== null
                    && $value !== ''
                    && $value !== 'all'
            );

            return $query === []
                ? route('achievements.index')
                : route('achievements.index')
                    . '?'
                    . http_build_query($query);
        };
    @endphp

    <section class="hp-origins">
        <header class="hp-origins-hero">
            <div class="hp-origins-hero__copy">
                <span class="hp-origins-kicker">
                    <i aria-hidden="true"></i>
                    HABBO PRIME ORIGINS
                </span>

                <h1>
                    Deine Erfolge erzählen
                    <em>deine Geschichte.</em>
                </h1>

                <p>
                    Verfolge deine Meilensteine aus dem Hotel, entdecke die
                    nächste erreichbare Stufe und sieh auf einen Blick, in
                    welchen Bereichen du bereits besonders weit gekommen bist.
                </p>

                <div class="hp-origins-hero__actions">
                    <a
                        class="hp-origins-button hp-origins-button--primary"
                        href="#origins-catalog"
                    >
                        Erfolge entdecken
                    </a>

                    @auth
                        <a
                            class="hp-origins-button"
                            href="{{ url('/game/nitro') }}"
                        >
                            Fortschritt im Hotel sammeln
                        </a>
                    @else
                        <a
                            class="hp-origins-button"
                            href="{{ route('login') }}"
                        >
                            Für eigenen Fortschritt anmelden
                        </a>
                    @endauth
                </div>
            </div>

            <aside class="hp-origins-summary">
                <div
                    class="hp-origins-progress-ring"
                    style="--hp-origins-progress: {{ $stats['overall_percent'] }}%;"
                >
                    <span>
                        <strong>{{ $stats['overall_percent'] }}%</strong>
                        <small>Gesamtfortschritt</small>
                    </span>
                </div>

                <div class="hp-origins-summary__identity">
                    @auth
                        <span class="hp-origins-summary__avatar">
                            <img
                                src="{{ setting('avatar_imager') }}/{{ $viewer->look }}&direction=2&head_direction=2&gesture=sml"
                                alt=""
                            >
                        </span>
                        <span>
                            <small>DEIN FORTSCHRITT</small>
                            <strong>{{ $viewer->username }}</strong>
                            <em>
                                {{ number_format($stats['earned_levels'], 0, ',', '.') }}
                                von
                                {{ number_format($stats['total_levels'], 0, ',', '.') }}
                                Stufen
                            </em>
                        </span>
                    @else
                        <span class="hp-origins-summary__guest">✦</span>
                        <span>
                            <small>ÖFFENTLICHER KATALOG</small>
                            <strong>Alle Erfolge entdecken</strong>
                            <em>Anmelden, um deinen Fortschritt zu sehen</em>
                        </span>
                    @endauth
                </div>

                <div class="hp-origins-summary__stats">
                    <article>
                        <span>Erfolgsserien</span>
                        <strong>{{ number_format($stats['series'], 0, ',', '.') }}</strong>
                    </article>
                    <article>
                        <span>Abgeschlossen</span>
                        <strong>{{ number_format($stats['completed'], 0, ',', '.') }}</strong>
                    </article>
                    <article>
                        <span>Punkte</span>
                        <strong>{{ number_format($stats['earned_points'], 0, ',', '.') }}</strong>
                    </article>
                </div>

                @if($nextAchievement)
                    <a
                        class="hp-origins-next"
                        href="{{ route('achievements.index', ['q' => $nextAchievement['name']]) }}#origins-catalog"
                    >
                        <span>
                            <small>NÄCHSTER MEILENSTEIN</small>
                            <strong>{{ $nextAchievement['title'] }}</strong>
                        </span>
                        <b>{{ $nextAchievement['percentage'] }}%</b>
                    </a>
                @endif
            </aside>
        </header>

        @guest
            <section class="hp-origins-login-note">
                <span aria-hidden="true">◎</span>
                <div>
                    <strong>Dein persönlicher Fortschritt wartet.</strong>
                    <p>
                        Der Katalog ist öffentlich. Nach der Anmeldung werden
                        deine im Hotel erreichten Stufen und Fortschrittswerte
                        automatisch eingeblendet.
                    </p>
                </div>
                <a href="{{ route('login') }}">Jetzt anmelden</a>
            </section>
        @endguest

        @if(auth()->check() && ! $progressAvailable)
            <section class="hp-origins-system-note">
                <span aria-hidden="true">!</span>
                <p>
                    Deine persönlichen Fortschritte können derzeit nicht
                    geladen werden. Der öffentliche Erfolgskatalog bleibt
                    vollständig verfügbar.
                </p>
            </section>
        @endif

        @if($featured->isNotEmpty())
            <section class="hp-origins-featured">
                <div class="hp-origins-section-head">
                    <span>
                        <small>
                            {{ $progressAvailable
                                ? 'DEINE NÄCHSTEN ZIELE'
                                : 'AUSGEWÄHLTE ERFOLGE' }}
                        </small>
                        <h2>Aktuelle Meilensteine</h2>
                        <p>
                            @if($progressAvailable && $stats['in_progress'] > 0)
                                Dein aktueller Fortschritt und ausgewählte
                                Highlights aus dem Hotel.
                            @else
                                Ausgewählte Erfolge aus verschiedenen Bereichen
                                des Hotels.
                            @endif
                        </p>
                    </span>
                    <b>{{ $featured->count() }} Highlights</b>
                </div>

                <div class="hp-origins-featured__grid">
                    @foreach($featured as $achievement)
                    <article class="hp-origins-feature hp-origins-accent--{{ $achievement['accent'] }}">
                            <div class="hp-origins-feature__top">
                                <span class="hp-origins-badge">
                                    <img
                                        src="{{ $achievement['icon_url'] ?: $achievement['badge_url'] }}"
                                        alt=""
                                        loading="lazy"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                    >
                                    <i style="display:none">
                                        {{ $achievement['category_meta']['icon'] }}
                                    </i>
                                </span>

                                <span class="hp-origins-status hp-origins-status--{{ $achievement['status'] }}">
                                    {{ $achievement['status_label'] }}
                                </span>
                            </div>

                            <small class="hp-origins-feature__category">
                                {{ $achievement['category_meta']['label'] }}
                            </small>
                            <h3>{{ $achievement['title'] }}</h3>
                            <p>{{ $achievement['description'] }}</p>

                            <div class="hp-origins-feature__level">
                                <span>
                                    Stufe
                                    {{ $achievement['current_level'] }}
                                    /
                                    {{ $achievement['max_level'] }}
                                </span>
                                <strong>{{ $achievement['percentage'] }}%</strong>
                            </div>

                            <div class="hp-origins-progress">
                                <i style="width: {{ $achievement['percentage'] }}%"></i>
                            </div>

                            <div class="hp-origins-feature__footer">
                                <span>{{ $achievement['reward_label'] }}</span>
                                <a href="#achievement-{{ \Illuminate\Support\Str::slug($achievement['name']) }}">
                                    Details ansehen →
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="hp-origins-catalog" id="origins-catalog">
            <div class="hp-origins-section-head">
                <span>
                    <small>ERFOLGSKATALOG</small>
                    <h2>Alle Erfolge und Fortschritte</h2>
                    <p>
                        Filtere nach Bereich oder Status und finde genau die
                        Meilensteine, an denen du als Nächstes arbeiten möchtest.
                    </p>
                </span>
                <b>
                    {{ number_format($resultCount, 0, ',', '.') }}
                    Treffer
                </b>
            </div>

            <nav class="hp-origins-categories" aria-label="Erfolgskategorien">
                <a
                    class="{{ $filters['category'] === 'all' ? 'is-active' : '' }}"
                    href="{{ $filterUrl(['category' => null]) }}"
                >
                    <i>✦</i>
                    <span>
                        <strong>Alle Bereiche</strong>
                        <small>{{ $stats['series'] }} Serien</small>
                    </span>
                </a>

                @foreach($categories as $category)
                    <a
                        class="{{ $filters['category'] === $category['key'] ? 'is-active' : '' }}"
                        href="{{ $filterUrl(['category' => $category['key']]) }}"
                    >
                        <i>{{ $category['icon'] }}</i>
                        <span>
                            <strong>{{ $category['label'] }}</strong>
                            <small>{{ $category['count'] }} Serien</small>
                        </span>
                    </a>
                @endforeach
            </nav>

            <form
                class="hp-origins-toolbar"
                method="GET"
                action="{{ route('achievements.index') }}"
            >
                @if($filters['category'] !== 'all')
                    <input
                        type="hidden"
                        name="category"
                        value="{{ $filters['category'] }}"
                    >
                @endif

                <label>
                    <span aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Erfolg, Kategorie oder Hinweis suchen …"
                        autocomplete="off"
                        aria-label="Erfolgskatalog durchsuchen"
                    >
                </label>

                <select name="status" aria-label="Fortschrittsstatus">
                    <option value="all" @selected($filters['status'] === 'all')>
                        Alle Status
                    </option>
                    <option value="in_progress" @selected($filters['status'] === 'in_progress')>
                        In Arbeit
                    </option>
                    <option value="locked" @selected($filters['status'] === 'locked')>
                        Noch nicht begonnen
                    </option>
                    <option value="completed" @selected($filters['status'] === 'completed')>
                        Abgeschlossen
                    </option>
                </select>

                <button type="submit">Anwenden</button>

                @if(
                    $filters['q'] !== ''
                    || $filters['category'] !== 'all'
                    || $filters['status'] !== 'all'
                )
                    <a href="{{ route('achievements.index') }}">
                        Zurücksetzen
                    </a>
                @endif
            </form>

            <div class="hp-origins-grid">
                @forelse($achievements as $achievement)
                    <article
                        class="hp-origins-card hp-origins-accent--{{ $achievement['accent'] }} is-{{ $achievement['status'] }}"
                        id="achievement-{{ \Illuminate\Support\Str::slug($achievement['name']) }}"
                    >
                        <div class="hp-origins-card__visual">
                            <span class="hp-origins-badge hp-origins-badge--large">
                                <img
                                    src="{{ $achievement['icon_url'] ?: $achievement['badge_url'] }}"
                                    alt=""
                                    loading="lazy"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                >
                                <i style="display:none">
                                    {{ $achievement['category_meta']['icon'] }}
                                </i>
                            </span>

                            <span class="hp-origins-card__level">
                                Stufe
                                {{ $achievement['current_level'] }}
                                /
                                {{ $achievement['max_level'] }}
                            </span>
                        </div>

                        <div class="hp-origins-card__body">
                            <div class="hp-origins-card__meta">
                                <span>
                                    {{ $achievement['category_meta']['icon'] }}
                                    {{ $achievement['category_meta']['label'] }}
                                </span>
                                <span class="hp-origins-status hp-origins-status--{{ $achievement['status'] }}">
                                    {{ $achievement['status_label'] }}
                                </span>
                            </div>

                            <h3>{{ $achievement['title'] }}</h3>
                            <p>{{ $achievement['description'] }}</p>

                            <div class="hp-origins-card__numbers">
                                <span>
                                    <small>Fortschritt</small>
                                    <strong>
                                        {{ number_format($achievement['progress'], 0, ',', '.') }}
                                        /
                                        {{ number_format($achievement['target'], 0, ',', '.') }}
                                    </strong>
                                </span>
                                <span>
                                    <small>Nächste Stufe</small>
                                    <strong>{{ $achievement['next_level'] }}</strong>
                                </span>
                                <span>
                                    <small>Belohnung</small>
                                    <strong>{{ $achievement['reward_label'] }}</strong>
                                </span>
                            </div>

                            <div class="hp-origins-progress hp-origins-progress--large">
                                <i style="width: {{ $achievement['percentage'] }}%"></i>
                            </div>

                            <div class="hp-origins-card__progress-label">
                                <span>{{ $achievement['percentage'] }}% erreicht</span>
                                <strong>
                                    {{ number_format($achievement['earned_points'], 0, ',', '.') }}
                                    /
                                    {{ number_format($achievement['total_points'], 0, ',', '.') }}
                                    Punkte
                                </strong>
                            </div>

                            <details class="hp-origins-hint">
                                <summary>
                                    Fortschrittshinweis
                                    <i>+</i>
                                </summary>
                                <p>{{ $achievement['hint'] }}</p>
                            </details>
                        </div>
                    </article>
                @empty
                    <div class="hp-origins-empty">
                        <span aria-hidden="true">◇</span>
                        <h3>Keine passenden Erfolge gefunden</h3>
                        <p>
                            Ändere den Suchbegriff oder setze die ausgewählten
                            Filter zurück.
                        </p>
                        <a href="{{ route('achievements.index') }}">
                            Alle Erfolge anzeigen
                        </a>
                    </div>
                @endforelse
            </div>

            @if(method_exists($achievements, 'hasPages') && $achievements->hasPages())
                <nav class="hp-origins-pagination" aria-label="Erfolgskatalog-Seiten">
                    @if($achievements->onFirstPage())
                        <span aria-disabled="true">← Zurück</span>
                    @else
                        <a href="{{ $achievements->previousPageUrl() }}">← Zurück</a>
                    @endif
                    <strong>Seite {{ $achievements->currentPage() }} von {{ $achievements->lastPage() }}</strong>
                    @if($achievements->hasMorePages())
                        <a href="{{ $achievements->nextPageUrl() }}">Weiter →</a>
                    @else
                        <span aria-disabled="true">Weiter →</span>
                    @endif
                </nav>
            @endif
        </section>
    </section>
</x-app-layout>
