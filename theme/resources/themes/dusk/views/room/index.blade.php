<x-app-layout>
    @push('title', $room->name ?: 'Raumdetails')

    @php
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
        $placeholder = asset('/assets/images/profile/room_placeholder.png');
        $roomImage = filled($room->room_photo_url ?? null)
            ? (string) $room->room_photo_url
            : $placeholder;
        $roomImageFor = static fn ($candidate): string => filled($candidate->room_photo_url ?? null)
            ? (string) $candidate->room_photo_url
            : $placeholder;
        $ownerAvatar = $room->owner && $avatarImager !== '' && trim((string) $room->owner->look) !== ''
            ? $avatarImager . '/' . $room->owner->look . '&direction=2&head_direction=2&gesture=sml&size=l'
            : asset('/assets/images/dusk/me_circle_image.png');
        $groupBadgePath = rtrim((string) setting('group_badge_path', '/client/flash/c_images/Badgeparts/generated'), '/');
        $visitorAvatar = static function ($visitor) use ($avatarImager): string {
            if ($avatarImager === '' || trim((string) ($visitor->look ?? '')) === '') {
                return asset('/assets/images/dusk/me_circle_image.png');
            }

            return $avatarImager . '/' . $visitor->look
                . '&direction=2&head_direction=2&gesture=sml&size=m';
        };
    @endphp

    <div class="hp-frontier-bg" aria-hidden="true"></div>

    <div class="hp-frontier hp-frontier-detail">
        <nav class="hp-frontier-breadcrumb" aria-label="Brotkrümelnavigation">
            <a href="{{ route('community.index') }}">Community</a>
            <span>›</span>
            <a href="{{ route('community.rooms.index') }}">Räume</a>
            <span>›</span>
            <strong>{{ \Illuminate\Support\Str::limit($room->name ?: 'Raum', 34) }}</strong>
        </nav>

        <section class="hp-frontier-detail-hero">
            <div
                class="hp-frontier-detail-hero__image {{ blank($room->room_photo_url ?? null) ? 'is-placeholder' : '' }}"
                data-room-id="{{ $room->id }}"
            >
                <img
                    src="{{ $roomImage }}"
                    alt="{{ $room->name }}"
                    onerror="this.onerror=null;this.parentElement.classList.add('is-placeholder');this.src='{{ $placeholder }}';"
                >
                <span class="hp-frontier-room-state is-{{ $room->state_tone }}">
                    {{ $room->state_label }}
                </span>
                @if($roomEvent)
                    <span class="hp-frontier-event-badge is-{{ $roomEvent->state }}">
                        {{ $roomEvent->state_label }}
                    </span>
                @endif
                @if($room->is_staff_pick)
                    <span class="hp-frontier-staff-pick">Team-Auswahl</span>
                @endif
            </div>

            <div class="hp-frontier-detail-hero__copy">
                <span class="hp-frontier-kicker"><i></i> Raum #{{ $room->id }}</span>
                <h1>{{ $room->name ?: 'Unbenannter Raum' }}</h1>
                <p>{{ $room->description_display }}</p>

                <div class="hp-frontier-detail-owner">
                    @if($room->owner)
                        <a class="hp-frontier-detail-owner__avatar" href="{{ route('profile.show', $room->owner->username) }}">
                            <img src="{{ $ownerAvatar }}" alt="{{ $room->owner->username }}">
                        </a>
                    @else
                        <span class="hp-frontier-detail-owner__avatar">
                            <img src="{{ $ownerAvatar }}" alt="">
                        </span>
                    @endif

                    <span>
                        <small>Raumbesitzer</small>
                        @if($room->owner)
                            <a href="{{ route('profile.show', $room->owner->username) }}">{{ $room->owner_display }}</a>
                        @else
                            <strong>{{ $room->owner_display }}</strong>
                        @endif
                        <em>{{ number_format($ownerRoomCount, 0, ',', '.') }} öffentliche {{ $ownerRoomCount === 1 ? 'Raumseite' : 'Raumseiten' }}</em>
                    </span>
                </div>

                <div class="hp-frontier-detail-actions">
                    <a class="hp-frontier-button hp-frontier-button--primary" href="{{ $room->hotel_url }}">
                        Raum betreten
                    </a>

                    @auth
                        <form
                            method="POST"
                            action="{{ $room->is_favorite
                                ? route('community.rooms.favorite.destroy', ['roomId' => $room->id])
                                : route('community.rooms.favorite.store', ['roomId' => $room->id]) }}"
                        >
                            @csrf
                            @if($room->is_favorite) @method('DELETE') @else @method('PUT') @endif
                            <button class="hp-frontier-button hp-frontier-button--favorite {{ $room->is_favorite ? 'is-active' : '' }}" type="submit">
                                <span aria-hidden="true">{{ $room->is_favorite ? '★' : '☆' }}</span>
                                {{ $room->is_favorite ? 'Favorit' : 'Raum merken' }}
                            </button>
                        </form>
                    @else
                        <a class="hp-frontier-button hp-frontier-button--favorite" href="{{ route('login') }}">
                            <span aria-hidden="true">☆</span>
                            Raum merken
                        </a>
                    @endauth

                    <a class="hp-frontier-button" href="{{ route('community.rooms.index') }}">
                        Weitere Räume
                    </a>
                </div>
            </div>
        </section>

        <section class="hp-frontier-detail-stats" aria-label="Raumdetails">
            <article>
                <span>Aktuelle Besucher</span>
                <strong>{{ number_format((int) ($room->users ?? 0), 0, ',', '.') }}</strong>
                <small>von {{ number_format((int) ($room->users_max ?? 0), 0, ',', '.') }} Plätzen</small>
            </article>
            <article>
                <span>Auslastung</span>
                <strong>{{ number_format((int) $room->occupancy_percent, 0, ',', '.') }}%</strong>
                <small>aktuelle Belegung</small>
            </article>
            <article>
                <span>Raumpunkte</span>
                <strong>{{ number_format((int) ($room->score ?? 0), 0, ',', '.') }}</strong>
                <small>Bewertung im Hotel</small>
            </article>
            <article>
                <span>Favoriten</span>
                <strong>{{ number_format((int) $room->favorite_count, 0, ',', '.') }}</strong>
                <small>von Bewohnern gemerkt</small>
            </article>
            <article>
                <span>Website-Bewertung</span>
                <strong>
                    {{ $room->rating_count > 0
                        ? number_format((float) $room->rating_average, 1, ',', '.')
                        : '–' }}
                </strong>
                <small>{{ number_format((int) $room->rating_count, 0, ',', '.') }} Bewertungen</small>
            </article>
        </section>

        <div class="hp-frontier-detail-grid">
            <section class="hp-frontier-card hp-frontier-room-info">
                <div class="hp-frontier-card__head">
                    <div><small>RAUMPROFIL</small><h2>Informationen</h2></div>
                </div>

                <div class="hp-frontier-occupancy">
                    <div>
                        <span>Raumauslastung</span>
                        <strong>{{ number_format((int) ($room->users ?? 0), 0, ',', '.') }} / {{ number_format((int) ($room->users_max ?? 0), 0, ',', '.') }}</strong>
                    </div>
                    <span><i style="width: {{ $room->occupancy_percent }}%"></i></span>
                </div>

                <dl class="hp-frontier-detail-list">
                    <div><dt>Raum-ID</dt><dd>#{{ $room->id }}</dd></div>
                    <div><dt>Status</dt><dd>{{ $room->state_label }}</dd></div>
                    <div><dt>Favoriten</dt><dd>{{ number_format((int) $room->favorite_count, 0, ',', '.') }}</dd></div>
                    <div>
                        <dt>Website-Bewertung</dt>
                        <dd>
                            {{ $room->rating_count > 0
                                ? number_format((float) $room->rating_average, 1, ',', '.') . ' / 5'
                                : 'Noch keine' }}
                        </dd>
                    </div>
                    <div><dt>Besitzer</dt><dd>{{ $room->owner_display }}</dd></div>
                    <div><dt>Maximale Besucher</dt><dd>{{ number_format((int) ($room->users_max ?? 0), 0, ',', '.') }}</dd></div>
                </dl>

                @if($room->public_tags->isNotEmpty())
                    <div class="hp-frontier-detail-tags">
                        <small>RAUM-TAGS</small>
                        <div>
                            @foreach($room->public_tags as $tag)
                                <span>{{ $tag }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            @if($room->guild)
                <section class="hp-frontier-card hp-frontier-guild">
                    <div class="hp-frontier-card__head">
                        <div><small>RAUMGRUPPE</small><h2>{{ $room->guild->name }}</h2></div>
                    </div>

                    <div class="hp-frontier-guild__content">
                        <span class="hp-frontier-guild__badge">
                            @if($groupBadgePath !== '' && trim((string) $room->guild->badge) !== '')
                                <img
                                    src="{{ $groupBadgePath }}/{{ rawurlencode((string) $room->guild->badge) }}.png"
                                    alt=""
                                    onerror="this.remove();"
                                >
                            @else
                                ◆
                            @endif
                        </span>
                        <div>
                            <strong>{{ $room->guild->name }}</strong>
                            <p>{{ $room->guild->description ?: 'Diese Gruppe ist mit dem Raum verbunden.' }}</p>
                        </div>
                    </div>
                </section>
            @else
                <section class="hp-frontier-card hp-frontier-visit-card">
                    <div>
                        <small>DIREKT INS HOTEL</small>
                        <h2>Besuche diesen Raum</h2>
                        <p>Öffne den Nitro-Client und betrete den Raum über seine eindeutige Raum-ID.</p>
                    </div>
                    <a class="hp-frontier-button hp-frontier-button--primary" href="{{ $room->hotel_url }}">Jetzt betreten</a>
                </section>
            @endif
        </div>

        <section class="hp-frontier-rating-grid">
            <article class="hp-frontier-card hp-frontier-rating-overview">
                <div class="hp-frontier-card__head">
                    <div>
                        <small>COMMUNITY-BEWERTUNG</small>
                        <h2>So gefällt der Raum</h2>
                    </div>
                    <span class="hp-frontier-rating-total">
                        {{ number_format((int) $room->rating_count, 0, ',', '.') }}
                        {{ $room->rating_count === 1 ? 'Stimme' : 'Stimmen' }}
                    </span>
                </div>

                <div class="hp-frontier-rating-overview__content">
                    <div class="hp-frontier-rating-score">
                        <strong>
                            {{ $room->rating_count > 0
                                ? number_format((float) $room->rating_average, 1, ',', '.')
                                : '–' }}
                        </strong>
                        <span aria-label="{{ $room->rating_count > 0 ? number_format((float) $room->rating_average, 1, ',', '.') . ' von 5 Sternen' : 'Noch keine Bewertung' }}">
                            @for($star = 1; $star <= 5; $star++)
                                <i class="{{ $room->rating_average >= $star - 0.25 ? 'is-filled' : '' }}">★</i>
                            @endfor
                        </span>
                        <small>von 5 Sternen</small>
                    </div>

                    <div class="hp-frontier-rating-bars">
                        @foreach($ratingDistribution as $distribution)
                            <div>
                                <span>{{ $distribution['rating'] }} ★</span>
                                <b><i style="width: {{ $distribution['percentage'] }}%"></i></b>
                                <em>{{ number_format($distribution['count'], 0, ',', '.') }}</em>
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>

            <article class="hp-frontier-card hp-frontier-rating-action">
                <div>
                    <small>DEINE MEINUNG</small>
                    <h2>Raum bewerten</h2>
                    <p>Bewerte Gestaltung, Atmosphäre und Gesamteindruck dieser Raumseite.</p>
                </div>

                @auth
                    @if($room->viewer_can_rate)
                        <form
                            method="POST"
                            action="{{ route('community.rooms.rating.store', ['roomId' => $room->id]) }}"
                        >
                            @csrf
                            @method('PUT')

                            <fieldset class="hp-frontier-star-picker">
                                <legend>Bewertung auswählen</legend>

                                @for($rating = 5; $rating >= 1; $rating--)
                                    <input
                                        id="room-rating-{{ $rating }}"
                                        type="radio"
                                        name="rating"
                                        value="{{ $rating }}"
                                        {{ (int) $room->viewer_rating === $rating ? 'checked' : '' }}
                                        required
                                    >
                                    <label
                                        for="room-rating-{{ $rating }}"
                                        title="{{ $rating }} von 5 Sternen"
                                        aria-label="{{ $rating }} von 5 Sternen"
                                    >★</label>
                                @endfor
                            </fieldset>

                            <button class="hp-frontier-button hp-frontier-button--primary" type="submit">
                                {{ $room->viewer_rating > 0 ? 'Bewertung aktualisieren' : 'Bewertung speichern' }}
                            </button>
                        </form>

                        @if($room->viewer_rating > 0)
                            <form
                                class="hp-frontier-rating-remove"
                                method="POST"
                                action="{{ route('community.rooms.rating.destroy', ['roomId' => $room->id]) }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit">Bewertung entfernen</button>
                            </form>
                        @endif
                    @else
                        <div class="hp-frontier-rating-message">
                            <span aria-hidden="true">◆</span>
                            <div>
                                <strong>Dein eigener Raum</strong>
                                <p>Eigene Räume können nicht bewertet werden.</p>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="hp-frontier-rating-message">
                        <span aria-hidden="true">★</span>
                        <div>
                            <strong>Anmelden und bewerten</strong>
                            <p>Mit deinem Habbo-Konto kannst du einmalig 1 bis 5 Sterne vergeben.</p>
                            <a href="{{ route('login') }}">Jetzt anmelden →</a>
                        </div>
                    </div>
                @endauth
            </article>
        </section>

        <section class="hp-frontier-live-grid">
            <article class="hp-frontier-card hp-frontier-live-card">
                <div class="hp-frontier-card__head">
                    <div>
                        <small>LIVE IM RAUM</small>
                        <h2>Aktuelle Besucher</h2>
                    </div>
                    <span class="hp-frontier-live-count {{ (int) ($room->users ?? 0) > 0 ? 'is-online' : '' }}">
                        {{ number_format((int) ($room->users ?? 0), 0, ',', '.') }} online
                    </span>
                </div>

                @if($liveVisitors->isNotEmpty())
                    <div class="hp-frontier-visitor-grid">
                        @foreach($liveVisitors as $visitor)
                            <a class="hp-frontier-visitor" href="{{ route('profile.show', $visitor->username) }}">
                                <span>
                                    <img src="{{ $visitorAvatar($visitor) }}" alt="{{ $visitor->username }}" loading="lazy">
                                </span>
                                <strong>{{ $visitor->username }}</strong>
                            </a>
                        @endforeach
                    </div>

                    @if((int) ($room->users ?? 0) > $liveVisitors->count())
                        <p class="hp-frontier-live-note">
                            Zusätzlich sind {{ number_format((int) $room->users - $liveVisitors->count(), 0, ',', '.') }} weitere Bewohner im Raum.
                        </p>
                    @endif
                @elseif((int) ($room->users ?? 0) > 0)
                    <div class="hp-frontier-live-empty is-online">
                        <span aria-hidden="true">●</span>
                        <div>
                            <strong>{{ number_format((int) $room->users, 0, ',', '.') }} Bewohner sind gerade hier</strong>
                            <p>Die Namen konnten aus dem aktuellen Raumsitzungsprotokoll nicht aufgelöst werden.</p>
                        </div>
                    </div>
                @else
                    <div class="hp-frontier-live-empty">
                        <span aria-hidden="true">○</span>
                        <div>
                            <strong>Aktuell ist es ruhig</strong>
                            <p>Sei der erste Bewohner, der diesen Raum besucht.</p>
                        </div>
                    </div>
                @endif
            </article>

            <article class="hp-frontier-card hp-frontier-event-card {{ $roomEvent ? 'has-event is-' . $roomEvent->state : '' }}">
                @if($roomEvent)
                    <div class="hp-frontier-event-card__status">
                        <span aria-hidden="true">{{ $roomEvent->state === 'live' ? '●' : '◷' }}</span>
                        {{ $roomEvent->state_label }}
                    </div>
                    <small>RAUM-EVENT</small>
                    <h2>{{ $roomEvent->title }}</h2>
                    <p>
                        {{ $roomEvent->short_description
                            ?: 'Für diesen Raum ist ein Community-Event angekündigt.' }}
                    </p>

                    <dl>
                        <div><dt>Zeit</dt><dd>{{ $roomEvent->time_label }}</dd></div>
                        <div><dt>Veranstalter</dt><dd>{{ $roomEvent->host_display }}</dd></div>
                    </dl>

                    <div class="hp-frontier-event-card__actions">
                        <a class="hp-frontier-button" href="{{ $roomEvent->url }}">Event ansehen</a>
                        @if($roomEvent->state === 'live')
                            <a class="hp-frontier-button hp-frontier-button--primary" href="{{ $roomEvent->client_url }}">Jetzt teilnehmen</a>
                        @endif
                    </div>
                @else
                    <div class="hp-frontier-event-card__empty">
                        <span aria-hidden="true">◷</span>
                        <div>
                            <small>RAUM-EVENTS</small>
                            <h2>Kein Event geplant</h2>
                            <p>Für diesen Raum läuft aktuell kein veröffentlichtes Event und in den nächsten sieben Tagen ist keines angekündigt.</p>
                            <a href="{{ route('community.events.index') }}">Zum Eventplan →</a>
                        </div>
                    </div>
                @endif
            </article>
        </section>

        @if($relatedRooms->isNotEmpty())
            <section class="hp-frontier-section">
                <div class="hp-frontier-section__head">
                    <div>
                        <small>MEHR VON {{ mb_strtoupper($room->owner_display) }}</small>
                        <h2>Weitere Räume des Besitzers</h2>
                    </div>
                </div>

                <div class="hp-frontier-mini-grid">
                    @foreach($relatedRooms as $related)
                        <a
                            class="hp-frontier-mini-room {{ blank($related->room_photo_url ?? null) ? 'is-placeholder' : '' }}"
                            href="{{ route('community.rooms.show', ['roomId' => $related->id]) }}"
                            data-room-id="{{ $related->id }}"
                        >
                            <img
                                src="{{ $roomImageFor($related) }}"
                                alt="{{ $related->name }}"
                                loading="lazy"
                                onerror="this.onerror=null;this.parentElement.classList.add('is-placeholder');this.src='{{ $placeholder }}';"
                            >
                            <span>
                                <strong>{{ \Illuminate\Support\Str::limit($related->name ?: 'Unbenannter Raum', 34) }}</strong>
                                <small>{{ number_format((int) ($related->users ?? 0), 0, ',', '.') }} Besucher · {{ number_format((int) ($related->score ?? 0), 0, ',', '.') }} Punkte</small>
                            </span>
                            <i>→</i>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if($recommendedRooms->isNotEmpty())
            <section class="hp-frontier-section">
                <div class="hp-frontier-section__head">
                    <div>
                        <small>{{ $recommendationsPersonalized ? 'FÜR DICH AUSGEWÄHLT' : 'WEITER ENTDECKEN' }}</small>
                        <h2>{{ $recommendationsPersonalized ? 'Das könnte dir gefallen' : 'Empfohlene Räume' }}</h2>
                        <p>
                            {{ $recommendationsPersonalized
                                ? 'Basierend auf deinen Favoriten und guten Bewertungen.'
                                : 'Starke Räume aus Bewertung, Aktivität und Community-Interesse.' }}
                        </p>
                    </div>
                    <a href="{{ route('community.rooms.index', ['mode' => auth()->check() ? 'recommended' : 'popular']) }}">
                        Mehr entdecken →
                    </a>
                </div>

                <div class="hp-frontier-mini-grid hp-frontier-mini-grid--four">
                    @foreach($recommendedRooms as $recommended)
                        <a
                            class="hp-frontier-mini-room hp-frontier-mini-room--recommended {{ blank($recommended->room_photo_url ?? null) ? 'is-placeholder' : '' }}"
                            href="{{ route('community.rooms.show', ['roomId' => $recommended->id]) }}"
                            data-room-id="{{ $recommended->id }}"
                        >
                            <img
                                src="{{ $roomImageFor($recommended) }}"
                                alt="{{ $recommended->name }}"
                                loading="lazy"
                                onerror="this.onerror=null;this.parentElement.classList.add('is-placeholder');this.src='{{ $placeholder }}';"
                            >
                            <span>
                                <strong>{{ \Illuminate\Support\Str::limit($recommended->name ?: 'Unbenannter Raum', 34) }}</strong>
                                <small>
                                    ★ {{ $recommended->rating_count > 0
                                        ? number_format((float) $recommended->rating_average, 1, ',', '.')
                                        : '–' }}
                                    · {{ $recommended->recommendation_reason ?: 'Für dich ausgewählt' }}
                                </small>
                            </span>
                            <i>→</i>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
