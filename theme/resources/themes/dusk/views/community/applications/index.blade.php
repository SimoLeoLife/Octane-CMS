<x-app-layout>
    @push('title', 'Bewerbungsportal')

    @push('meta')
        <style>@media (min-width: 1101px) {.hp-ascend-card-grid > .hp-ascend-position:last-child:nth-child(odd) { grid-column: 1 / -1; }.hp-ascend-card-grid > .hp-ascend-position:last-child:nth-child(odd) .hp-ascend-position__description { max-width: 72%; }}</style>
    @endpush

    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-applications.css') }}?v={{ config('hubbo-prime.asset_version', '38.7.2') }}">

    <div class="hp-ascend-bg" aria-hidden="true"></div>

    <div class="hp-ascend-shell">
        <section class="hp-ascend-hero">
            <div class="hp-ascend-hero__content">
                <span class="hp-ascend-kicker"><i></i> v38.7 Ascend</span>
                <h1>Bewerbungsportal</h1>
                <p>
                    Dein Weg ins Team: offene Bereiche, klare Anforderungen, transparente Prüfung und ein Status,
                    der jederzeit im Portal sichtbar bleibt.
                </p>

                <div class="hp-ascend-actions">
                    <a class="hp-ascend-btn hp-ascend-btn--primary" href="#open-positions">Offene Stellen ansehen</a>
                    @auth
                        <a class="hp-ascend-btn hp-ascend-btn--ghost" href="#my-applications">Meine Bewerbungen</a>
                    @else
                        <a class="hp-ascend-btn hp-ascend-btn--ghost" href="{{ route('login') }}">Einloggen und bewerben</a>
                    @endauth
                </div>
            </div>

            <div class="hp-ascend-hero__panel">
                <div class="hp-ascend-orb">
                    <span>ASCEND</span>
                    <strong>Team</strong>
                    <small>Bewerben. Prüfen. Aufsteigen.</small>
                </div>
                <div class="hp-ascend-stat-grid">
                    <div><strong>{{ $stats['open'] }}</strong><span>offen</span></div>
                    <div><strong>{{ $stats['rank'] }}</strong><span>Staff</span></div>
                    <div><strong>{{ $stats['team'] }}</strong><span>Teams</span></div>
                    <div><strong>{{ $stats['mine'] }}</strong><span>von dir</span></div>
                </div>
            </div>
        </section>

        @if(session('status'))
            <div class="hp-ascend-alert hp-ascend-alert--success">{{ session('status') }}</div>
        @endif

        <section class="hp-ascend-tabs" aria-label="Bewerbungsfilter">
            <a class="{{ $filter === 'all' ? 'is-active' : '' }}" href="{{ route('applications.index') }}">Alle</a>
            <a class="{{ $filter === 'rank' ? 'is-active' : '' }}" href="{{ route('applications.index', ['type' => 'rank']) }}">Staff-Ränge</a>
            <a class="{{ $filter === 'team' ? 'is-active' : '' }}" href="{{ route('applications.index', ['type' => 'team']) }}">Teams</a>
        </section>

        <section id="open-positions" class="hp-ascend-grid">
            <div class="hp-ascend-main">
                <div class="hp-ascend-section-head">
                    <div>
                        <span>Offene Bewerbungsrunden</span>
                        <h2>Wähle den Bereich, der zu dir passt.</h2>
                    </div>
                    <small>{{ $cards->count() }} Bereiche gefunden</small>
                </div>

                <div class="hp-ascend-card-grid">
                    @forelse($cards as $card)
                        <article class="hp-ascend-position is-{{ $card['state'] }} {{ $card['existing_application'] ? 'has-application' : '' }}">
                            <div class="hp-ascend-position__top">
                                <span class="hp-ascend-position__badge" style="--accent: {{ $card['color'] }}">
                                    @if($card['badge'])
                                        <img src="{{ asset(sprintf('%s/%s.gif', setting('badges_path'), $card['badge'])) }}" alt="">
                                    @else
                                        <b>{{ $card['kind'] === 'rank' ? 'S' : 'T' }}</b>
                                    @endif
                                </span>
                                <div>
                                    <small>{{ $card['kind_label'] }}</small>
                                    <h3>{{ $card['title'] }}</h3>
                                    <p>{{ $card['subtitle'] }}</p>
                                </div>
                            </div>

                            <div class="hp-ascend-position__meta">
                                <span class="hp-ascend-pill hp-ascend-pill--{{ $card['state'] }}">{{ $card['state_label'] }}</span>
                                <span>{{ $card['applications_count'] }} {{ $card['applications_count'] === 1 ? 'Bewerbung' : 'Bewerbungen' }}</span>
                                <span>{{ $card['deadline_label'] }}</span>
                            </div>

                            <p class="hp-ascend-position__description">
                                {{ $card['teaser'] }}
                            </p>

                            <div class="hp-ascend-position__footer">
                                @if($card['existing_application'])
                                    <span class="hp-ascend-status hp-ascend-status--{{ $card['existing_application']->status }}">
                                        {{ $card['existing_status_label'] }}
                                    </span>
                                @elseif($card['state'] !== 'open')
                                    <span class="hp-ascend-status hp-ascend-status--muted">Nicht verfügbar</span>
                                @elseif(auth()->check())
                                    <a class="hp-ascend-btn hp-ascend-btn--small" href="{{ $card['url'] }}">Jetzt bewerben</a>
                                @else
                                    <a class="hp-ascend-btn hp-ascend-btn--small hp-ascend-btn--ghost" href="{{ route('login') }}">Einloggen</a>
                                @endif

                                @if($card['has_more'] || ! $card['can_apply'])
                                    <a class="hp-ascend-link" href="{{ $card['url'] }}">Mehr erfahren</a>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="hp-ascend-empty">
                            <span>✦</span>
                            <strong>Aktuell keine offenen Bewerbungen</strong>
                            <p>Sobald neue Bereiche Bewerbungen öffnen, erscheinen sie hier automatisch.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <aside class="hp-ascend-side" id="my-applications">
                <div class="hp-ascend-side-card">
                    <span>So läuft es ab</span>
                    <h3>3 Schritte bis zur Prüfung</h3>
                    <ol class="hp-ascend-steps">
                        <li><b>1</b><span><strong>Bereich wählen</strong><small>Staff-Rang oder Community-Team auswählen.</small></span></li>
                        <li><b>2</b><span><strong>Bewerbung schreiben</strong><small>Motivation, Erfahrung, Verfügbarkeit und Stärken eintragen.</small></span></li>
                        <li><b>3</b><span><strong>Status verfolgen</strong><small>Dein Stand bleibt im Portal sichtbar.</small></span></li>
                    </ol>
                </div>

                <div class="hp-ascend-side-card">
                    <span>Meine Bewerbungen</span>
                    <h3>Dein Status</h3>
                    @auth
                        <div class="hp-ascend-application-list">
                            @forelse($myApplications as $application)
                                @php
                                    $applicationTitle = $application->rank?->rank_name ?? $application->team?->rank_name ?? 'Bewerbung';
                                    $applicationStatus = match($application->status) {
                                        'approved' => 'Angenommen',
                                        'rejected' => 'Abgelehnt',
                                        default => 'In Prüfung',
                                    };
                                @endphp
                                <div class="hp-ascend-application-item">
                                    <strong>{{ $applicationTitle }}</strong>
                                    <span class="hp-ascend-status hp-ascend-status--{{ $application->status }}">{{ $applicationStatus }}</span>
                                    <small>Eingereicht am {{ $application->created_at?->format('d.m.Y') }} um {{ $application->created_at?->format('H:i') }} Uhr</small>
                                </div>
                            @empty
                                <p class="hp-ascend-muted">Du hast noch keine Bewerbung eingereicht.</p>
                            @endforelse
                        </div>
                    @else
                        <p class="hp-ascend-muted">Melde dich an, um deine Bewerbungen und deren Status zu sehen.</p>
                        <a class="hp-ascend-btn hp-ascend-btn--small" href="{{ route('login') }}">Einloggen</a>
                    @endauth
                </div>
            </aside>
        </section>
    </div>
</x-app-layout>
