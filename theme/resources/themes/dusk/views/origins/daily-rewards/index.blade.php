<x-app-layout>
    @push('title', 'Tägliche Belohnungen')

    <section class="hp-origins hp-origins--daily">
        <header class="hp-daily-hero">
            <div class="hp-daily-hero__copy">
                <span class="hp-origins-kicker">
                    <i aria-hidden="true"></i>
                    HABBO PRIME ORIGINS · DAILY REWARDS
                </span>

                <h1>
                    Jeden Tag ein Stück
                    <em>mehr Habbo.</em>
                </h1>

                <p>
                    Hole täglich eine neue Belohnung ab, halte deine Serie
                    aktiv und erreiche am siebten Tag das große Prime-Finale.
                    Verpasst du einen vollständigen Kalendertag, beginnt die
                    Serie wieder bei Tag eins.
                </p>

                <div class="hp-daily-hero__actions">
                    @auth
                        <a
                            class="hp-origins-button hp-origins-button--primary"
                            href="#daily-claim"
                        >
                            {{ $dailyRewardClaimedToday
                                ? 'Nächste Belohnung ansehen'
                                : 'Heutige Belohnung ansehen' }}
                        </a>
                    @else
                        <a
                            class="hp-origins-button hp-origins-button--primary"
                            href="{{ route('login') }}"
                        >
                            Anmelden und Serie starten
                        </a>
                    @endauth

                    <a
                        class="hp-origins-button"
                        href="#daily-calendar"
                    >
                        7-Tage-Zyklus entdecken
                    </a>
                </div>
            </div>

            <aside class="hp-daily-summary">
                <div class="hp-daily-summary__streak">
                    <span aria-hidden="true">🔥</span>
                    <div>
                        <small>AKTUELLE SERIE</small>
                        <strong>
                            {{ $dailyRewardStats['current_streak'] }}
                            {{ $dailyRewardStats['current_streak'] === 1 ? 'Tag' : 'Tage' }}
                        </strong>
                        <em>
                            Rekord:
                            {{ $dailyRewardStats['longest_streak'] }}
                            Tage
                        </em>
                    </div>
                </div>

                <div class="hp-daily-summary__stats">
                    <article>
                        <span>Abholungen</span>
                        <strong>{{ $dailyRewardStats['total_claims'] }}</strong>
                    </article>
                    <article>
                        <span>Zyklen abgeschlossen</span>
                        <strong>{{ $dailyRewardStats['cycles_completed'] }}</strong>
                    </article>
                    <article>
                        <span>Nächster Tag</span>
                        <strong>{{ $dailyRewardStats['next_day'] }}</strong>
                    </article>
                </div>

                <div class="hp-daily-summary__status">
                    @auth
                        @if($dailyRewardClaimedToday)
                            <span class="is-complete">✓</span>
                            <div>
                                <small>HEUTE ABGEHOLT</small>
                                <strong>Deine Serie ist gesichert.</strong>
                                <em
                                    data-daily-reset="{{ $dailyRewardNextAvailableAt->toIso8601String() }}"
                                >
                                    Neue Belohnung ab 00:00 Uhr
                                </em>
                            </div>
                        @elseif($dailyRewardClaimable)
                            <span class="is-ready">✦</span>
                            <div>
                                <small>JETZT VERFÜGBAR</small>
                                <strong>
                                    Tag {{ $dailyRewardStats['next_day'] }}
                                    wartet auf dich.
                                </strong>
                                <em>Einlösen, bevor der Kalendertag endet</em>
                            </div>
                        @else
                            <span>!</span>
                            <div>
                                <small>NICHT VERFÜGBAR</small>
                                <strong>Konfiguration wird vorbereitet.</strong>
                            </div>
                        @endif
                    @else
                        <span>◎</span>
                        <div>
                            <small>GASTANSICHT</small>
                            <strong>Deine persönliche Serie wartet.</strong>
                            <em>Nach der Anmeldung sofort startklar</em>
                        </div>
                    @endauth
                </div>
            </aside>
        </header>

        @if(session('success'))
            <section class="hp-daily-alert hp-daily-alert--success">
                <span aria-hidden="true">✓</span>
                <p>{{ session('success') }}</p>
            </section>
        @endif

        @if($errors->has('message'))
            <section class="hp-daily-alert hp-daily-alert--error">
                <span aria-hidden="true">!</span>
                <p>{{ $errors->first('message') }}</p>
            </section>
        @endif

        @if($dailyRewardResetOccurred)
            <section class="hp-daily-alert hp-daily-alert--notice">
                <span aria-hidden="true">↻</span>
                <p>
                    Seit deiner letzten Abholung lag mindestens ein
                    vollständiger Kalendertag. Deine Serie startet deshalb
                    wieder bei Tag eins.
                </p>
            </section>
        @endif

        <section class="hp-daily-calendar" id="daily-calendar">
            <div class="hp-origins-section-head">
                <span>
                    <small>DEIN 7-TAGE-ZYKLUS</small>
                    <h2>Jeden Tag wird die Belohnung größer</h2>
                    <p>
                        Alle Inhalte werden direkt und überprüfbar an deinen
                        Hotelaccount zugestellt. Der siebte Tag schließt den
                        Zyklus ab; am Folgetag beginnt er wieder bei Tag eins.
                    </p>
                </span>
                <b
                    title="Daily-Reward-Zeitzone: {{ $dailyRewardTimezone }}"
                >
                    Neue Belohnung täglich ab 00:00 Uhr · lokale Hotelzeit
                </b>
            </div>

            <div class="hp-daily-days">
                @foreach($dailyRewardDays as $day)
                    <article
                        class="hp-daily-day hp-origins-accent--{{ $day['accent'] }} is-{{ $day['status'] }}"
                    >
                        <header>
                            <span>TAG {{ $day['day_number'] }}</span>
                            <b>{{ $day['status_label'] }}</b>
                        </header>

                        <div class="hp-daily-day__visual">
                            @if($day['icon_url'] !== '')
                                <img
                                    src="{{ $day['icon_url'] }}"
                                    alt=""
                                    loading="lazy"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                >
                                <i style="display:none">
                                    {{ $day['icon'] }}
                                </i>
                            @else
                                <i>{{ $day['icon'] }}</i>
                            @endif
                        </div>

                        <h3>{{ $day['title'] }}</h3>
                        <p>{{ $day['description'] }}</p>

                        <div class="hp-daily-day__rewards">
                            @forelse($day['reward_items'] as $item)
                                <span>
                                    <i>{{ $item['icon'] }}</i>
                                    <b>{{ $item['value'] }}</b>
                                    <small>{{ $item['label'] }}</small>
                                </span>
                            @empty
                                <span class="is-empty">
                                    Noch keine Belohnung konfiguriert
                                </span>
                            @endforelse
                        </div>

                        @if($day['status'] === 'claimed')
                            <footer>✓ Erfolgreich abgeholt</footer>
                        @elseif($day['status'] === 'current')
                            <footer>Jetzt verfügbar</footer>
                        @elseif($day['status'] === 'next')
                            <footer>Morgen verfügbar</footer>
                        @else
                            <footer>
                                Zuerst vorherigen Tag abholen
                            </footer>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="hp-daily-claim" id="daily-claim">
            <div class="hp-daily-claim__content">
                <span class="hp-origins-kicker">
                    <i aria-hidden="true"></i>
                    {{ $dailyRewardClaimedToday
                        ? 'NÄCHSTE BELOHNUNG'
                        : 'HEUTIGER ANSPRUCH' }}
                </span>

                @if($dailyRewardClaimDay)
                    <h2>
                        Tag {{ $dailyRewardClaimDay->day_number }}:
                        {{ $dailyRewardClaimDay->title }}
                    </h2>
                    <p>{{ $dailyRewardClaimDay->description }}</p>

                    <div class="hp-daily-claim__items">
                        @foreach($dailyRewardClaimDay->rewardItems() as $item)
                            <span>
                                <i>{{ $item['icon'] }}</i>
                                <strong>{{ $item['value'] }}</strong>
                                <small>{{ $item['label'] }}</small>
                            </span>
                        @endforeach
                    </div>
                @else
                    <h2>Belohnung wird vorbereitet</h2>
                    <p>
                        Für den nächsten Tag ist derzeit keine aktive
                        Belohnung hinterlegt.
                    </p>
                @endif
            </div>

            <aside class="hp-daily-claim__action">
                @guest
                    <span class="hp-daily-claim__icon">◎</span>
                    <small>ANMELDUNG ERFORDERLICH</small>
                    <strong>Starte deine persönliche Serie.</strong>
                    <p>
                        Nach der Anmeldung kannst du Tag eins sofort abholen.
                    </p>
                    <a
                        class="hp-origins-button hp-origins-button--primary"
                        href="{{ route('login') }}"
                    >
                        Jetzt anmelden
                    </a>
                @else
                    @if($dailyRewardClaimedToday)
                        <span class="hp-daily-claim__icon is-complete">✓</span>
                        <small>HEUTE ERLEDIGT</small>
                        <strong>Belohnung erfolgreich abgeholt.</strong>
                        <p data-daily-countdown>
                            Die nächste Belohnung wird um 00:00 Uhr
                            freigeschaltet.
                        </p>
                        <button
                            class="hp-origins-button"
                            type="button"
                            disabled
                        >
                            Heute bereits abgeholt
                        </button>
                    @elseif($dailyRewardClaimable)
                        <span class="hp-daily-claim__icon is-ready">✦</span>
                        <small>JETZT VERFÜGBAR</small>
                        <strong>
                            Serie auf Tag
                            {{ $dailyRewardStats['next_day'] }}
                            fortsetzen.
                        </strong>
                        <p>
                            Die Zustellung wird vollständig geprüft, bevor
                            dein täglicher Anspruch gespeichert wird.
                        </p>
                        <form
                            action="{{ route('daily-rewards.claim') }}"
                            method="POST"
                            data-daily-claim-form
                        >
                            @csrf
                            <button
                                class="hp-origins-button hp-origins-button--primary"
                                type="submit"
                            >
                                Belohnung sicher abholen
                            </button>
                        </form>
                    @else
                        <span class="hp-daily-claim__icon">!</span>
                        <small>DERZEIT NICHT BEREIT</small>
                        <strong>Belohnung noch nicht verfügbar.</strong>
                        <p>
                            Das Team bereitet die nächste Daily-Reward-Stufe
                            vor.
                        </p>
                    @endif
                @endguest
            </aside>
        </section>

        <section class="hp-daily-history">
            <div class="hp-origins-section-head">
                <span>
                    <small>DEINE SERIE</small>
                    <h2>Abholverlauf und Bestwerte</h2>
                    <p>
                        Deine letzten erfolgreichen Abholungen und die
                        wichtigsten Werte deiner persönlichen Daily-Serie.
                    </p>
                </span>
            </div>

            <div class="hp-daily-history__layout">
                <div class="hp-daily-history__stats">
                    <article>
                        <span>Aktuelle Serie</span>
                        <strong>
                            {{ $dailyRewardStats['current_streak'] }}
                        </strong>
                        <small>Tage am Stück</small>
                    </article>
                    <article>
                        <span>Persönlicher Rekord</span>
                        <strong>
                            {{ $dailyRewardStats['longest_streak'] }}
                        </strong>
                        <small>Tage am Stück</small>
                    </article>
                    <article>
                        <span>Gesamte Abholungen</span>
                        <strong>
                            {{ $dailyRewardStats['total_claims'] }}
                        </strong>
                        <small>erhaltene Belohnungen</small>
                    </article>
                    <article>
                        <span>Abgeschlossene Zyklen</span>
                        <strong>
                            {{ $dailyRewardStats['cycles_completed'] }}
                        </strong>
                        <small>vollständige Wochen</small>
                    </article>
                </div>

                <div class="hp-daily-history__list">
                    @auth
                        @forelse($dailyRewardHistory as $claim)
                            <article>
                                <span>
                                    <i>✓</i>
                                    <b>
                                        Tag {{ $claim->cycle_day }} ·
                                        {{ $claim->day?->title ?? 'Daily Reward' }}
                                    </b>
                                    <small>
                                        {{ $claim->claim_date?->format('d.m.Y') }}
                                    </small>
                                </span>
                                <strong>
                                    {{ $claim->rewardSummary() }}
                                </strong>
                            </article>
                        @empty
                            <div class="hp-daily-history__empty">
                                <span>◷</span>
                                <p>
                                    Noch keine Belohnung abgeholt. Dein
                                    Verlauf beginnt mit Tag eins.
                                </p>
                            </div>
                        @endforelse
                    @else
                        <div class="hp-daily-history__empty">
                            <span>◎</span>
                            <p>
                                Melde dich an, um deine Serie und deinen
                                persönlichen Verlauf zu sehen.
                            </p>
                        </div>
                    @endauth
                </div>
            </div>
        </section>
    </section>

    @push('scripts')
        <script>
            (() => {
                const resetNode = document.querySelector(
                    '[data-daily-reset]'
                );
                const countdownNode = document.querySelector(
                    '[data-daily-countdown]'
                );

                if (resetNode && countdownNode) {
                    const resetAt = new Date(
                        resetNode.dataset.dailyReset
                    );

                    const renderCountdown = () => {
                        const remaining = Math.max(
                            0,
                            resetAt.getTime() - Date.now()
                        );
                        const hours = Math.floor(
                            remaining / 3_600_000
                        );
                        const minutes = Math.floor(
                            (remaining % 3_600_000) / 60_000
                        );

                        countdownNode.textContent =
                            remaining > 0
                                ? `Nächste Belohnung in ${hours} Std. ${minutes} Min.`
                                : 'Die nächste Belohnung ist jetzt verfügbar.';
                    };

                    renderCountdown();
                    window.setInterval(renderCountdown, 30_000);
                }

                document
                    .querySelectorAll('[data-daily-claim-form]')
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
