<x-app-layout>
    @push('title', 'Eventplan')

    @php
        $weekdays = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
        $previousMonth = $month->subMonth()->format('Y-m');
        $nextMonth = $month->addMonth()->format('Y-m');
        $featuredEvent = $upcomingEvents->first();
    @endphp

    <div class="hp-unity-community-bg" aria-hidden="true"></div>

    <div class="hp-event-page">
        <section class="hp-event-hero">
            <div class="hp-event-hero__copy">
                <span class="hp-unity-kicker"><i></i> Habbo Community</span>
                <h1>Dein <strong>Eventplan.</strong></h1>
                <p>Alle Spiele, Shows, Wettbewerbe und Community-Treffen auf einen Blick. Plane deinen Besuch und verpasse kein Highlight.</p>

                <div class="hp-event-hero__actions">
                    <a class="hp-unity-button hp-unity-button--primary" href="#kalender">Kalender öffnen</a>
                    <a class="hp-unity-button hp-unity-button--ghost" href="{{ route('community.index') }}">Zur Community</a>
                    @if($canManageEvents)
                        <a class="hp-unity-button hp-unity-button--manage" href="{{ $manageUrl }}" target="_blank" rel="noopener">Events verwalten</a>
                    @endif
                </div>
            </div>

            <div class="hp-event-hero__next {{ $featuredEvent?->state_key === 'live' ? 'is-live' : '' }}">
                @if($featuredEvent)
                    <span class="hp-event-status hp-event-status--{{ $featuredEvent->state_key }}">{{ $featuredEvent->state_label }}</span>
                    <small>Nächstes Community-Event</small>
                    <h2>{{ $featuredEvent->title }}</h2>
                    <p>{{ \Illuminate\Support\Str::limit($featuredEvent->short_description ?: $featuredEvent->description ?: 'Ein neues Event wartet auf dich.', 130) }}</p>
                    <div class="hp-event-hero__meta">
                        <span><b>{{ $featuredEvent->starts_at?->translatedFormat('d. M') }}</b>{{ $featuredEvent->starts_at?->format('H:i') }} Uhr</span>
                        <span><b>Treffpunkt</b>{{ $featuredEvent->location_display }}</span>
                    </div>
                    <a href="{{ route('community.events.show', $featuredEvent) }}">Event ansehen →</a>
                @else
                    <span class="hp-event-status hp-event-status--planned">Eventplan</span>
                    <small>Aktuell ruhig</small>
                    <h2>Noch kein Event geplant</h2>
                    <p>Sobald das Team einen neuen Termin veröffentlicht, erscheint er hier und direkt auf dem Community-Dashboard.</p>
                    @if($canManageEvents)
                        <a href="{{ $manageUrl }}" target="_blank" rel="noopener">Erstes Event eintragen →</a>
                    @endif
                @endif
            </div>
        </section>

        <section id="kalender" class="hp-event-calendar-panel">
            <div class="hp-event-calendar-panel__head">
                <div>
                    <span>Monatsübersicht</span>
                    <h2>{{ $month->translatedFormat('F Y') }}</h2>
                </div>
                <div class="hp-event-month-nav" aria-label="Monat wechseln">
                    <a href="{{ route('community.events.index', ['month' => $previousMonth]) }}" aria-label="Vorheriger Monat">←</a>
                    <a href="{{ route('community.events.index') }}">Heute</a>
                    <a href="{{ route('community.events.index', ['month' => $nextMonth]) }}" aria-label="Nächster Monat">→</a>
                </div>
            </div>

            <div class="hp-event-calendar" role="grid" aria-label="Eventkalender {{ $month->translatedFormat('F Y') }}">
                @foreach($weekdays as $weekday)
                    <div class="hp-event-calendar__weekday" role="columnheader">{{ $weekday }}</div>
                @endforeach

                @foreach($days as $day)
                    @php
                        $dateKey = $day->format('Y-m-d');
                        $dayEvents = collect($eventsByDay->get($dateKey, []));
                        $outside = $day->month !== $month->month;
                        $today = $day->isToday();
                    @endphp
                    <div class="hp-event-calendar__day {{ $outside ? 'is-outside' : '' }} {{ $today ? 'is-today' : '' }}" role="gridcell">
                        <div class="hp-event-calendar__date">
                            <span>{{ $day->format('d') }}</span>
                            @if($today)<small>Heute</small>@endif
                        </div>

                        <div class="hp-event-calendar__entries">
                            @foreach($dayEvents->take(3) as $event)
                                <a class="hp-event-chip hp-event-chip--{{ $event->state_key }}" href="{{ route('community.events.show', $event) }}" title="{{ $event->title }}">
                                    <time>{{ $event->starts_at?->format('H:i') }}</time>
                                    <span>{{ $event->title }}</span>
                                </a>
                            @endforeach
                            @if($dayEvents->count() > 3)
                                <small class="hp-event-calendar__more">+{{ $dayEvents->count() - 3 }} weitere</small>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="hp-event-upcoming">
            <div class="hp-unity-section-heading">
                <div><span>Demnächst im Hotel</span><h2>Kommende Events</h2></div>
                @if($canManageEvents)
                    <a href="{{ $manageUrl }}" target="_blank" rel="noopener">Event eintragen →</a>
                @endif
            </div>

            <div class="hp-event-upcoming__grid">
                @forelse($upcomingEvents as $event)
                    <article class="hp-event-card {{ $event->is_featured ? 'is-featured' : '' }}">
                        <div class="hp-event-card__date">
                            <strong>{{ $event->starts_at?->format('d') }}</strong>
                            <span>{{ $event->starts_at?->translatedFormat('M') }}</span>
                            <small>{{ $event->starts_at?->format('H:i') }}</small>
                        </div>
                        <div class="hp-event-card__body">
                            <span class="hp-event-status hp-event-status--{{ $event->state_key }}">{{ $event->state_label }}</span>
                            <h3>{{ $event->title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($event->short_description ?: $event->description ?: 'Mehr Informationen folgen.', 120) }}</p>
                            <div class="hp-event-card__facts">
                                <span>⌂ {{ $event->location_display }}</span>
                                <span>♟ {{ $event->host_display_name }}</span>
                            </div>
                        </div>
                        <a class="hp-event-card__link" href="{{ route('community.events.show', $event) }}" aria-label="{{ $event->title }} ansehen">→</a>
                    </article>
                @empty
                    <div class="hp-unity-empty hp-event-upcoming__empty">
                        <strong>Noch keine kommenden Events</strong>
                        <p>Der Kalender ist bereit. Neue Termine werden nach der Veröffentlichung automatisch angezeigt.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
