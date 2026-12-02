<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Karriere bei {{ setting('hotel_name', 'Habbo') }} – Gemeinsam von Anfang an</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite([
        'resources/themes/' . setting('theme') . '/css/app.css',
        'resources/themes/' . setting('theme') . '/js/app.js',
    ], 'build')
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-launch.css') }}?v={{ config('hubbo-prime.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-launch-recruitment.css') }}?v={{ config('hubbo-prime.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-public-contexts.css') }}?v=40.3.1.9.20">
</head>
@php
    $primePublicThemeContext = app(\App\Support\PrimePublicThemeContext::class)->resolve();
    $primePublicStyleVars = $primePublicThemeContext['style_vars'];
    $primePublicSeasonalClass = $primePublicThemeContext['seasonal_class'];
    $primePublicSeasonalTheme = $primePublicThemeContext['seasonal_theme'];
    $primePublicLogo = $primePublicThemeContext['logo'];
    $hotelName = setting('hotel_name', 'Habbo');
    $discordUrl = trim((string) setting('launch_discord_url', 'https://discord.gg/hubbo')) ?: 'https://discord.gg/hubbo';
@endphp
<body style="{{ $primePublicStyleVars }}" @if($primePublicSeasonalTheme) data-seasonal-theme="{{ $primePublicSeasonalTheme['key'] ?? '' }}" @endif class="hp-launch-body hp-recruit-body {{ $primePublicSeasonalClass }}">
    <div class="hp-launch-bg" aria-hidden="true">
        <span class="hp-launch-bg__glow hp-launch-bg__glow--one"></span>
        <span class="hp-launch-bg__glow hp-launch-bg__glow--two"></span>
    </div>

    <div class="hp-launch-shell hp-recruit-shell">
        <header class="hp-launch-topbar hp-recruit-topbar">
            <a href="{{ route('launch.show') }}" class="hp-launch-brand" aria-label="Zur Gründungsseite">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span>
                    <strong>{{ $hotelName }} Prime</strong>
                    <small>Teamaufbau</small>
                </span>
            </a>

            <div class="hp-launch-topbar__phase hp-recruit-phase">
                <i></i>
                <span>Karriereportal</span>
            </div>

            <nav class="hp-launch-topbar__actions" aria-label="Karriere-Navigation">
                <a href="{{ route('launch.show') }}" class="hp-launch-button hp-launch-button--ghost hp-launch-button--small">Gründungsseite</a>
                <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hp-launch-button hp-launch-button--primary hp-launch-button--small">Discord</a>
            </nav>
        </header>

        <main class="hp-recruit-main">
            @if(session('status'))
                <div class="hp-launch-alert" role="status">
                    <strong>Bewerbungsportal</strong>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <section class="hp-recruit-hero">
                <div class="hp-recruit-hero__copy">
                    <span class="hp-launch-eyebrow"><i></i> {{ $hotelName }} entsteht – das Team ebenfalls</span>
                    <h1>Baue {{ $hotelName }} <em>mit uns auf.</em></h1>
                    <p>
                        Noch bevor die Türen öffnen, suchen wir zuverlässige Menschen, die Ideen, Verantwortung und echte Community-Leidenschaft mitbringen.
                        Dieses Karriereportal ist bewusst von der fertigen Website getrennt.
                    </p>
                    <div class="hp-recruit-hero__actions">
                        <a href="#offene-positionen" class="hp-launch-button hp-launch-button--primary">Offene Positionen ansehen</a>
                        <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hp-launch-button hp-launch-button--secondary">Habbo auf Discord</a>
                    </div>
                    <div class="hp-recruit-trust-row">
                        <span><b>{{ $openCount }}</b> {{ $openCount === 1 ? 'offene Position' : 'offene Positionen' }}</span>
                        <span><b>Ohne Account</b> bewerben</span>
                        <span><b>Direkter Kontakt</b> per E-Mail & Discord</span>
                    </div>
                </div>

                <aside class="hp-recruit-hero__panel">
                    <span class="hp-recruit-panel__eyebrow">Gemeinsam starten</span>
                    <h2>Du musst Habbo nicht schon kennen.</h2>
                    <p>Wichtig sind Verlässlichkeit, respektvolle Kommunikation und der Wille, etwas Neues gemeinsam aufzubauen.</p>
                    <ol>
                        <li><b>01</b><span><strong>Position auswählen</strong><small>Finde den Bereich, der zu dir passt.</small></span></li>
                        <li><b>02</b><span><strong>Ehrlich bewerben</strong><small>Erzähl uns, was du mitbringst.</small></span></li>
                        <li><b>03</b><span><strong>Persönlich sprechen</strong><small>Wir melden uns über deine Kontaktdaten.</small></span></li>
                    </ol>
                </aside>
            </section>

            <section class="hp-recruit-positions" id="offene-positionen" tabindex="-1">
                <div class="hp-recruit-section-head">
                    <div>
                        <span>Aktuell gesucht</span>
                        <h2>Offene Positionen</h2>
                        <p>Nur Bereiche, für die gerade wirklich Verstärkung gesucht wird.</p>
                    </div>
                    <b>{{ $openCount }} {{ $openCount === 1 ? 'Position' : 'Positionen' }}</b>
                </div>

                @if($cards->isNotEmpty())
                    <div class="hp-recruit-position-grid">
                        @foreach($cards as $card)
                            <article class="hp-recruit-position-card" style="--position-accent: {{ $card['color'] }}">
                                <div class="hp-recruit-position-card__top">
                                    <span class="hp-recruit-position-icon">
                                        @if($card['badge'])
                                            <img src="{{ asset(sprintf('%s/%s.gif', setting('badges_path'), $card['badge'])) }}" alt="">
                                        @else
                                            <b>{{ $card['kind'] === 'rank' ? 'S' : 'T' }}</b>
                                        @endif
                                    </span>
                                    <div>
                                        <small>{{ $card['kind_label'] }}</small>
                                        <h3>{{ $card['title'] }}</h3>
                                    </div>
                                </div>
                                <p>{{ $card['subtitle'] }}</p>
                                <div class="hp-recruit-position-card__meta">
                                    <span>{{ $card['deadline_label'] }}</span>
                                    <span>Extern bewerben</span>
                                </div>
                                <a href="{{ $card['url'] }}" class="hp-recruit-position-card__link">
                                    Position ansehen
                                    <span aria-hidden="true">→</span>
                                </a>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="hp-recruit-empty">
                        <strong>Aktuell ist keine Bewerbungsrunde geöffnet.</strong>
                        <p>Folge {{ $hotelName }} auf Discord. Dort erfährst du zuerst, wenn neue Positionen freigeschaltet werden.</p>
                        <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hp-launch-button hp-launch-button--primary">Discord öffnen</a>
                    </div>
                @endif
            </section>

            <section class="hp-recruit-values">
                <article>
                    <span>01</span>
                    <h3>Aufbau statt Routine</h3>
                    <p>Du gestaltest Abläufe und Standards mit, statt nur ein fertiges System zu übernehmen.</p>
                </article>
                <article>
                    <span>02</span>
                    <h3>Community vor Titel</h3>
                    <p>Ein Rang allein zählt nicht. Entscheidend ist, wie du mit Menschen umgehst.</p>
                </article>
                <article>
                    <span>03</span>
                    <h3>Klare Trennung</h3>
                    <p>Das Bewerbungsportal zeigt keine internen oder fertigen Websitebereiche von {{ $hotelName }}.</p>
                </article>
            </section>
        </main>

        <footer class="hp-launch-footer hp-recruit-footer">
            <div class="hp-launch-footer__brand">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span><strong>{{ $hotelName }}</strong><small>Wir bauen auch das Team.</small></span>
            </div>
            <p>© {{ now()->year }} {{ $hotelName }} — Alle Rechte vorbehalten.</p>
            <nav>
                <a href="{{ route('impressum') }}">Impressum</a>
                <a href="{{ route('privacy') }}">Datenschutz</a>
                <a href="{{ route('rules.legacy') }}">Regeln</a>
            </nav>
        </footer>
    </div>
</body>
</html>
