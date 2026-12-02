<x-app-layout>
    @push('title', 'Räume entdecken')

    @php
        $hotelName = setting('hotel_name', 'Habbo Hotel');
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
        $placeholder = asset('/assets/images/profile/room_placeholder.png');

        /*
         * RoomExplorerService resolves the newest visible camera_web record
         * whose room_id matches the room. This prevents room IDs from being
         * misinterpreted as unrelated camera photo IDs.
         */
        $roomImage = static fn ($room): string => filled($room->room_photo_url ?? null)
            ? (string) $room->room_photo_url
            : $placeholder;

        $avatar = static function ($user) use ($avatarImager): string {
            if (! $user || $avatarImager === '' || trim((string) ($user->look ?? '')) === '') {
                return asset('/assets/images/dusk/me_circle_image.png');
            }

            return $avatarImager . '/' . $user->look
                . '&direction=2&head_direction=2&gesture=sml&size=l';
        };

        $modeUrl = static fn (string $value): string => route(
            'community.rooms.index',
            array_filter([
                'mode' => $value,
                'q' => $query !== '' ? $query : null,
            ])
        );
    @endphp

    <div class="hp-frontier-bg" aria-hidden="true"></div>

    <div class="hp-frontier">
        <section class="hp-frontier-hero">
            <div class="hp-frontier-hero__copy">
                <span class="hp-frontier-kicker"><i></i> Habbo Prime Frontier</span>
                <h1>Entdecke die Räume von <strong>{{ $hotelName }}.</strong></h1>
                <p>
                    Finde belebte Treffpunkte, kreative Bauwerke und neue Lieblingsräume.
                    Alle Angaben stammen direkt aus dem Hotel.
                </p>

                <form class="hp-frontier-search" action="{{ route('community.rooms.index') }}" method="GET">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <label>
                        <span aria-hidden="true">⌕</span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $query }}"
                            maxlength="60"
                            placeholder="Raum, Besitzer oder Tag suchen …"
                            autocomplete="off"
                        >
                    </label>
                    <button type="submit">Räume suchen</button>
                </form>

                <div class="hp-frontier-hero__actions">
                    <a class="hp-frontier-button hp-frontier-button--primary" href="{{ url('/game/nitro') }}">
                        Hotel betreten
                    </a>
                    <a class="hp-frontier-button" href="{{ route('community.index') }}">
                        Community
                    </a>
                </div>
            </div>

            <div class="hp-frontier-hero__stats" aria-label="Raumstatistiken">
                <article>
                    <span>Öffentliche Räume</span>
                    <strong>{{ number_format($stats['total'], 0, ',', '.') }}</strong>
                    <small>aktuell sichtbar</small>
                </article>
                <article>
                    <span>Gerade besucht</span>
                    <strong>{{ number_format($stats['occupied'], 0, ',', '.') }}</strong>
                    <small>mit Bewohnern</small>
                </article>
                <article>
                    <span>Besucher</span>
                    <strong>{{ number_format($stats['visitors'], 0, ',', '.') }}</strong>
                    <small>in öffentlichen Räumen</small>
                </article>
                <article>
                    <span>Team-Auswahl</span>
                    <strong>{{ number_format($stats['staff_picks'], 0, ',', '.') }}</strong>
                    <small>besonders empfohlen</small>
                </article>
            </div>
        </section>

        <nav class="hp-frontier-modes" aria-label="Raumsortierung">
            @auth
                <a class="{{ $mode === 'recommended' ? 'is-active' : '' }}" href="{{ $modeUrl('recommended') }}">
                    <strong>Für dich</strong>
                    <small>Persönliche Empfehlungen</small>
                </a>
            @else
                <a class="is-locked" href="{{ route('login') }}">
                    <strong>Für dich</strong>
                    <small>Zum Empfehlen anmelden</small>
                </a>
            @endauth

            @foreach([
                'popular' => ['Beliebt', 'Besucher und Raumpunkte'],
                'occupied' => ['Jetzt besucht', 'Nur aktuell belebte Räume'],
                'events' => ['Events', 'Laufende und kommende Events'],
                'rated' => ['Bestbewertet', 'Nach Website-Bewertungen'],
                'new' => ['Neu gebaut', 'Neueste Räume zuerst'],
            ] as $modeKey => [$label, $description])
                <a class="{{ $mode === $modeKey ? 'is-active' : '' }}" href="{{ $modeUrl($modeKey) }}">
                    <strong>{{ $label }}</strong>
                    <small>{{ $description }}</small>
                </a>
            @endforeach

            @auth
                <a class="{{ $mode === 'favorites' ? 'is-active' : '' }}" href="{{ $modeUrl('favorites') }}">
                    <strong>Meine Favoriten</strong>
                    <small>Von dir gemerkte Räume</small>
                </a>
            @else
                <a class="is-locked" href="{{ route('login') }}">
                    <strong>Meine Favoriten</strong>
                    <small>Zum Merken anmelden</small>
                </a>
            @endauth
        </nav>

        @if($featuredRooms->isNotEmpty() && $query === '' && $rooms->currentPage() === 1)
            <section class="hp-frontier-section">
                <div class="hp-frontier-section__head">
                    <div>
                        <small>FRONTIER-AUSWAHL</small>
                        <h2>Räume zum Entdecken</h2>
                        <p>Aktuell belebte und besonders beliebte Räume aus der Community.</p>
                    </div>
                </div>

                @php
                    $featuredCount = max(1, min(3, $featuredRooms->count()));
                @endphp

                <div class="hp-frontier-featured hp-frontier-featured--{{ $featuredCount }}">
                    @foreach($featuredRooms as $room)
                        <article class="hp-frontier-feature">
                            <a
                                class="hp-frontier-feature__image {{ blank($room->room_photo_url ?? null) ? 'is-placeholder' : '' }}"
                                href="{{ route('community.rooms.show', ['roomId' => $room->id]) }}"
                                data-room-id="{{ $room->id }}"
                            >
                                <img
                                    src="{{ $roomImage($room) }}"
                                    alt="{{ $room->name }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.parentElement.classList.add('is-placeholder');this.src='{{ $placeholder }}';"
                                >
                                <span class="hp-frontier-room-state is-{{ $room->state_tone }}">
                                    {{ $room->state_label }}
                                </span>
                                @if($room->room_event)
                                    <span class="hp-frontier-event-badge is-{{ $room->room_event->state }}">
                                        {{ $room->room_event->state_label }}
                                    </span>
                                @endif
                                @if($room->is_staff_pick)
                                    <span class="hp-frontier-staff-pick">Team-Auswahl</span>
                                @endif
                            </a>

                            <div class="hp-frontier-feature__body">
                                <div>
                                    <small>Öffentlicher Raum</small>
                                    <h3>
                                        <a href="{{ route('community.rooms.show', ['roomId' => $room->id]) }}">
                                            {{ \Illuminate\Support\Str::limit($room->name ?: 'Unbenannter Raum', 42) }}
                                        </a>
                                    </h3>
                                    <p>{{ \Illuminate\Support\Str::limit($room->description_display, 100) }}</p>
                                </div>

                                @if($room->room_event)
                                    <a class="hp-frontier-event-strip is-{{ $room->room_event->state }}" href="{{ $room->room_event->url }}">
                                        <span aria-hidden="true">{{ $room->room_event->state === 'live' ? '●' : '◷' }}</span>
                                        <div>
                                            <small>{{ $room->room_event->time_label }}</small>
                                            <strong>{{ \Illuminate\Support\Str::limit($room->room_event->title, 48) }}</strong>
                                        </div>
                                        <i>→</i>
                                    </a>
                                @endif

                                <div class="hp-frontier-owner">
                                    <span class="hp-frontier-owner__avatar">
                                        <img src="{{ $avatar($room->owner) }}" alt="" loading="lazy">
                                    </span>
                                    <span>
                                        <small>Erstellt von</small>
                                        <strong>{{ $room->owner_display }}</strong>
                                    </span>
                                </div>

                                <div class="hp-frontier-feature__metrics">
                                    <span><b>{{ number_format((int) ($room->users ?? 0), 0, ',', '.') }}</b> Besucher</span>
                                    <span><b>{{ number_format((int) ($room->score ?? 0), 0, ',', '.') }}</b> Raumpunkte</span>
                                    <span><b>{{ number_format((int) $room->favorite_count, 0, ',', '.') }}</b> Favoriten</span>
                                    <span>
                                        <b>{{ $room->rating_count > 0 ? number_format((float) $room->rating_average, 1, ',', '.') : '–' }}</b>
                                        Bewertung
                                    </span>
                                </div>

                                <div class="hp-frontier-favorite-row">
                                    @auth
                                        <form
                                            method="POST"
                                            action="{{ $room->is_favorite
                                                ? route('community.rooms.favorite.destroy', ['roomId' => $room->id])
                                                : route('community.rooms.favorite.store', ['roomId' => $room->id]) }}"
                                        >
                                            @csrf
                                            @if($room->is_favorite) @method('DELETE') @else @method('PUT') @endif
                                            <button class="hp-frontier-favorite-button {{ $room->is_favorite ? 'is-active' : '' }}" type="submit">
                                                <span aria-hidden="true">{{ $room->is_favorite ? '★' : '☆' }}</span>
                                                {{ $room->is_favorite ? 'Favorit' : 'Raum merken' }}
                                            </button>
                                        </form>
                                    @else
                                        <a class="hp-frontier-favorite-button" href="{{ route('login') }}">
                                            <span aria-hidden="true">☆</span>
                                            Raum merken
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="hp-frontier-section hp-frontier-section--results">
            <div class="hp-frontier-section__head">
                <div>
                    <small>ÖFFENTLICHER NAVIGATOR</small>
                    <h2>
                        @if($query !== '')
                            Ergebnisse für „{{ $query }}“
                        @else
                            Alle Räume
                        @endif
                    </h2>
                    <p>{{ number_format($rooms->total(), 0, ',', '.') }} passende Räume gefunden.</p>
                </div>

                @if($query !== '')
                    <a href="{{ route('community.rooms.index', ['mode' => $mode]) }}">Suche zurücksetzen</a>
                @endif
            </div>

            <div class="hp-frontier-room-grid">
                @forelse($rooms as $room)
                    <article class="hp-frontier-room-card">
                        <a
                            class="hp-frontier-room-card__image {{ blank($room->room_photo_url ?? null) ? 'is-placeholder' : '' }}"
                            href="{{ route('community.rooms.show', ['roomId' => $room->id]) }}"
                            data-room-id="{{ $room->id }}"
                        >
                            <img
                                src="{{ $roomImage($room) }}"
                                alt="{{ $room->name }}"
                                loading="lazy"
                                onerror="this.onerror=null;this.parentElement.classList.add('is-placeholder');this.src='{{ $placeholder }}';"
                            >
                            <span class="hp-frontier-room-state is-{{ $room->state_tone }}">
                                {{ $room->state_label }}
                            </span>
                            @if($room->room_event)
                                <span class="hp-frontier-event-badge is-{{ $room->room_event->state }}">
                                    {{ $room->room_event->state === 'live' ? 'Event live' : 'Event' }}
                                </span>
                            @endif
                            <b>{{ number_format((int) ($room->users ?? 0), 0, ',', '.') }} / {{ number_format((int) ($room->users_max ?? 0), 0, ',', '.') }}</b>
                        </a>

                        <div class="hp-frontier-room-card__body">
                            <small>von {{ $room->owner_display }}</small>
                            <h3>
                                <a href="{{ route('community.rooms.show', ['roomId' => $room->id]) }}">
                                    {{ \Illuminate\Support\Str::limit($room->name ?: 'Unbenannter Raum', 38) }}
                                </a>
                            </h3>
                            <p>{{ \Illuminate\Support\Str::limit($room->description_display, 90) }}</p>

                            @if($room->room_event)
                                <a class="hp-frontier-card-event is-{{ $room->room_event->state }}" href="{{ $room->room_event->url }}">
                                    <span aria-hidden="true">{{ $room->room_event->state === 'live' ? '●' : '◷' }}</span>
                                    <strong>{{ \Illuminate\Support\Str::limit($room->room_event->title, 34) }}</strong>
                                    <small>{{ $room->room_event->time_label }}</small>
                                </a>
                            @endif

                            @if($room->recommendation_reason)
                                <div class="hp-frontier-recommendation-reason">
                                    <span aria-hidden="true">✦</span>
                                    {{ $room->recommendation_reason }}
                                </div>
                            @endif

                            @if($room->public_tags->isNotEmpty())
                                <div class="hp-frontier-tags">
                                    @foreach($room->public_tags->take(3) as $tag)
                                        <span>{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="hp-frontier-room-card__footer">
                                <span class="hp-frontier-rating-summary">
                                    <b>★ {{ $room->rating_count > 0 ? number_format((float) $room->rating_average, 1, ',', '.') : '–' }}</b>
                                    <small>{{ number_format((int) $room->rating_count, 0, ',', '.') }}</small>
                                </span>
                                <span class="hp-frontier-favorite-count">
                                    <b>{{ number_format((int) $room->favorite_count, 0, ',', '.') }}</b> ★
                                </span>
                                <div class="hp-frontier-room-card__actions">
                                    @auth
                                        <form
                                            method="POST"
                                            action="{{ $room->is_favorite
                                                ? route('community.rooms.favorite.destroy', ['roomId' => $room->id])
                                                : route('community.rooms.favorite.store', ['roomId' => $room->id]) }}"
                                        >
                                            @csrf
                                            @if($room->is_favorite) @method('DELETE') @else @method('PUT') @endif
                                            <button
                                                class="hp-frontier-card-favorite {{ $room->is_favorite ? 'is-active' : '' }}"
                                                type="submit"
                                                title="{{ $room->is_favorite ? 'Aus Favoriten entfernen' : 'Raum merken' }}"
                                                aria-label="{{ $room->is_favorite ? 'Aus Favoriten entfernen' : 'Raum merken' }}"
                                            >{{ $room->is_favorite ? '★' : '☆' }}</button>
                                        </form>
                                    @else
                                        <a class="hp-frontier-card-favorite" href="{{ route('login') }}" title="Zum Merken anmelden">☆</a>
                                    @endauth
                                    <a href="{{ route('community.rooms.show', ['roomId' => $room->id]) }}">Details →</a>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="hp-frontier-empty">
                        <span aria-hidden="true">
                            {{ $mode === 'favorites'
                                ? '☆'
                                : ($mode === 'events'
                                    ? '◷'
                                    : ($mode === 'recommended' ? '✦' : '⌂')) }}
                        </span>
                        <strong>
                            {{ $mode === 'favorites'
                                ? 'Noch keine Raumfavoriten'
                                : ($mode === 'events'
                                    ? 'Aktuell keine Eventräume'
                                    : ($mode === 'recommended'
                                        ? 'Noch keine Empfehlungen verfügbar'
                                        : 'Keine passenden Räume gefunden')) }}
                        </strong>
                        <p>
                            {{ $mode === 'favorites'
                                ? 'Markiere interessante Räume mit dem Stern, damit sie hier gesammelt erscheinen.'
                                : ($mode === 'events'
                                    ? 'Sobald ein veröffentlichtes Event läuft oder in den nächsten sieben Tagen startet, erscheint der Raum hier.'
                                    : ($mode === 'recommended'
                                        ? 'Favorisiere oder bewerte einige Räume, damit Frontier deinen Geschmack besser kennenlernt.'
                                        : 'Ändere den Suchbegriff oder öffne wieder die vollständige Raumübersicht.')) }}
                        </p>
                        <a href="{{ route('community.rooms.index') }}">Alle Räume anzeigen</a>
                    </div>
                @endforelse
            </div>

            @if($rooms->hasPages())
                <nav class="hp-frontier-pagination" aria-label="Ergebnisseiten">
                    @if($rooms->onFirstPage())
                        <span aria-disabled="true">← Zurück</span>
                    @else
                        <a href="{{ $rooms->previousPageUrl() }}" rel="prev">← Zurück</a>
                    @endif

                    <strong>Seite {{ $rooms->currentPage() }} von {{ $rooms->lastPage() }}</strong>

                    @if($rooms->hasMorePages())
                        <a href="{{ $rooms->nextPageUrl() }}" rel="next">Weiter →</a>
                    @else
                        <span aria-disabled="true">Weiter →</span>
                    @endif
                </nav>
            @endif
        </section>
    </div>
</x-app-layout>
