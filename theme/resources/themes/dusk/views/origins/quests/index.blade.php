<x-app-layout>
    @push('title', 'Quests')

    <section class="hp-origins hp-origins--quests">
        <header class="hp-quest-hero">
            <div class="hp-quest-hero__copy">
                <span class="hp-origins-kicker">
                    <i aria-hidden="true"></i>
                    HABBO PRIME ORIGINS · QUESTS
                </span>

                <h1>
                    Kleine Aufgaben.
                    <em>Großer Fortschritt.</em>
                </h1>

                <p>
                    Erledige tägliche und wöchentliche Aufgaben direkt im
                    Hotel. Dein Fortschritt wird automatisch aus echten
                    Hotelaktivitäten übernommen. Sobald eine Quest vollständig
                    ist, kannst du ihre Belohnung sicher abholen.
                </p>

                <div class="hp-quest-hero__actions">
                    @auth
                        <a
                            class="hp-origins-button hp-origins-button--primary"
                            href="#quest-focus"
                        >
                            Aktuelle Aufgaben ansehen
                        </a>
                    @else
                        <a
                            class="hp-origins-button hp-origins-button--primary"
                            href="{{ route('login') }}"
                        >
                            Anmelden und Quests starten
                        </a>
                    @endauth

                    <a
                        class="hp-origins-button"
                        href="#daily-quests"
                    >
                        Alle Quests entdecken
                    </a>
                </div>
            </div>

            <aside class="hp-quest-summary">
                <div class="hp-quest-summary__identity">
                    @auth
                        <span>
                            <img
                                src="{{ setting('avatar_imager') }}/{{ $viewer->look }}&direction=2&head_direction=2&gesture=sml"
                                alt=""
                            >
                        </span>
                        <div>
                            <small>DEIN QUESTBOARD</small>
                            <strong>{{ $viewer->username }}</strong>
                            <em>
                                {{ $questStats['completed'] }}
                                von
                                {{ $questStats['active'] }}
                                Quests erledigt
                            </em>
                        </div>
                    @else
                        <span class="is-guest">◆</span>
                        <div>
                            <small>ÖFFENTLICHES QUESTBOARD</small>
                            <strong>Aufgaben entdecken</strong>
                            <em>
                                Anmelden, um Fortschritt zu sammeln
                            </em>
                        </div>
                    @endauth
                </div>

                <div class="hp-quest-summary__stats">
                    <article>
                        <span>Aktive Quests</span>
                        <strong>{{ $questStats['active'] }}</strong>
                    </article>
                    <article>
                        <span>Abholbereit</span>
                        <strong>{{ $questStats['claimable'] }}</strong>
                    </article>
                    <article>
                        <span>Abgeholt</span>
                        <strong>{{ $questStats['claimed'] }}</strong>
                    </article>
                </div>

                <div class="hp-quest-summary__periods">
                    <span>
                        <i>◷</i>
                        <b>Täglich</b>
                        <small>
                            {{ $questStats['daily_completed'] }}
                            /
                            {{ $dailyQuests->count() }}
                            erledigt
                        </small>
                    </span>
                    <span>
                        <i>◆</i>
                        <b>Wöchentlich</b>
                        <small>
                            {{ $questStats['weekly_completed'] }}
                            /
                            {{ $weeklyQuests->count() }}
                            erledigt
                        </small>
                    </span>
                </div>
            </aside>
        </header>

        @if(session('success'))
            <section class="hp-quest-alert is-success">
                <span>✓</span>
                <p>{{ session('success') }}</p>
            </section>
        @endif

        @if($errors->has('message'))
            <section class="hp-quest-alert is-error">
                <span>!</span>
                <p>{{ $errors->first('message') }}</p>
            </section>
        @endif

        @guest
            <section class="hp-quest-login-note">
                <span>◎</span>
                <div>
                    <strong>Deine persönlichen Quests warten.</strong>
                    <p>
                        Der Katalog ist öffentlich sichtbar. Nach der Anmeldung
                        werden Aufgaben erstellt und ab diesem Zeitpunkt
                        automatisch verfolgt.
                    </p>
                </div>
                <a href="{{ route('login') }}">Jetzt anmelden</a>
            </section>
        @endguest

        @if($featuredQuests->isNotEmpty())
            <section class="hp-quest-focus" id="quest-focus">
                <div class="hp-origins-section-head">
                    <span>
                        <small>DEIN FOKUS</small>
                        <h2>Aktuelle Quest-Ziele</h2>
                        <p>
                            Abholbereite Aufgaben zuerst, danach aktive
                            Quests mit dem größten persönlichen Fortschritt.
                        </p>
                    </span>
                    <b>
                        {{ $featuredQuests->count() }}
                        aktuelle
                        {{ $featuredQuests->count() === 1 ? 'Aufgabe' : 'Aufgaben' }}
                    </b>
                </div>

                <div class="hp-quest-focus__grid">
                    @foreach($featuredQuests as $card)
                        @include(
                            'origins.quests.partials.quest-card',
                            [
                                'card' => $card,
                                'variant' => 'focus',
                            ]
                        )
                    @endforeach
                </div>
            </section>
        @endif

        <section class="hp-quest-board" id="daily-quests">
            <div class="hp-origins-section-head">
                <span>
                    <small>TÄGLICHE QUESTS</small>
                    <h2>Heute im Hotel</h2>
                    <p>
                        Tägliche Aufgaben erneuern sich um 00:00 Uhr lokaler
                        Hotelzeit. Nicht abgeholte Belohnungen verfallen mit
                        dem Tageswechsel.
                    </p>
                </span>
                <b title="Quest-Zeitzone: {{ $questTimezone }}">
                    Neue Aufgaben täglich ab 00:00 Uhr
                </b>
            </div>

            <div class="hp-quest-grid">
                @forelse($dailyQuests as $card)
                    @include(
                        'origins.quests.partials.quest-card',
                        [
                            'card' => $card,
                            'variant' => 'standard',
                        ]
                    )
                @empty
                    <div class="hp-quest-empty">
                        <span>◷</span>
                        <h3>Keine täglichen Quests aktiv</h3>
                        <p>
                            Das Team bereitet aktuell neue Aufgaben vor.
                        </p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="hp-quest-board" id="weekly-quests">
            <div class="hp-origins-section-head">
                <span>
                    <small>WÖCHENTLICHE QUESTS</small>
                    <h2>Deine Wochenziele</h2>
                    <p>
                        Größere Aufgaben mit stärkeren Belohnungen. Der neue
                        Wochenzyklus beginnt montags um 00:00 Uhr.
                    </p>
                </span>
                <b>Neue Wochenquests jeden Montag</b>
            </div>

            <div class="hp-quest-grid">
                @forelse($weeklyQuests as $card)
                    @include(
                        'origins.quests.partials.quest-card',
                        [
                            'card' => $card,
                            'variant' => 'standard',
                        ]
                    )
                @empty
                    <div class="hp-quest-empty">
                        <span>◆</span>
                        <h3>Keine wöchentlichen Quests aktiv</h3>
                        <p>
                            Das Team bereitet aktuell neue Wochenziele vor.
                        </p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="hp-quest-history">
            <div class="hp-origins-section-head">
                <span>
                    <small>DEIN QUESTVERLAUF</small>
                    <h2>Abgeholte Belohnungen</h2>
                    <p>
                        Deine zuletzt erfolgreich abgeschlossenen und
                        eingelösten Quests.
                    </p>
                </span>
                @auth
                    <b>
                        {{ $questHistory->count() }}
                        {{ $questHistory->count() === 1 ? 'Eintrag' : 'Einträge' }}
                    </b>
                @endauth
            </div>

            <div class="hp-quest-history__list">
                @auth
                    @forelse($questHistory as $assignment)
                        <article>
                            <span class="hp-quest-history__icon">
                                {{ $assignment->quest?->icon ?: '◆' }}
                            </span>
                            <span>
                                <strong>
                                    {{ $assignment->quest?->title ?? 'Quest' }}
                                </strong>
                                <small>
                                    {{ $assignment->claimed_at?->format('d.m.Y H:i') }}
                                    ·
                                    {{ $assignment->quest?->period_type === 'weekly'
                                        ? 'Wöchentlich'
                                        : 'Täglich' }}
                                </small>
                            </span>
                            <b>
                                {{ $assignment->reward_snapshot['summary']
                                    ?? $assignment->quest?->rewardSummary()
                                    ?? 'Belohnung' }}
                            </b>
                        </article>
                    @empty
                        <div class="hp-quest-history__empty">
                            <span>◇</span>
                            <p>
                                Noch keine Quest-Belohnung abgeholt. Dein
                                Verlauf beginnt mit der ersten abgeschlossenen
                                Aufgabe.
                            </p>
                        </div>
                    @endforelse
                @else
                    <div class="hp-quest-history__empty">
                        <span>◎</span>
                        <p>
                            Melde dich an, um deinen persönlichen
                            Questverlauf zu sehen.
                        </p>
                    </div>
                @endauth
            </div>
        </section>
    </section>

    @push('scripts')
        <script>
            (() => {
                document
                    .querySelectorAll('[data-quest-claim-form]')
                    .forEach((form) => {
                        form.addEventListener('submit', () => {
                            const button = form.querySelector(
                                'button[type="submit"]'
                            );

                            if (!button) {
                                return;
                            }

                            button.disabled = true;
                            button.textContent =
                                'Belohnung wird zugestellt …';
                        });
                    });
            })();
        </script>
    @endpush
</x-app-layout>
