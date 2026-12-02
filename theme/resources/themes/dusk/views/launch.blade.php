<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ setting('hotel_name', 'Habbo') }} – Gründungsphase & geschlossene Beta</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite([
        'resources/themes/' . setting('theme') . '/css/app.css',
        'resources/themes/' . setting('theme') . '/js/app.js',
    ], 'build')
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-launch.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.2.1') }}&founding-fix-05">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-design-system.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.7') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-seasonal.css') }}?v={{ config('hubbo-prime.asset_version', '40.3.1.0') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-public-contexts.css') }}?v=40.3.1.9.18">
    <script src="{{ asset('assets/js/hubbo-prime-launch.js') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.2.1') }}" defer></script>
</head>
@php
    $primePublicThemeContext = app(\App\Support\PrimePublicThemeContext::class)->resolve();
    $primePublicStyleVars = $primePublicThemeContext['style_vars'];
    $primePublicSeasonalClass = $primePublicThemeContext['seasonal_class'];
    $primePublicSeasonalTheme = $primePublicThemeContext['seasonal_theme'];
    $primePublicLogo = $primePublicThemeContext['logo'];

    $hotelName = setting('hotel_name', 'Habbo');
    $headline = trim((string) setting('launch_headline', 'Ein neues Hotel entsteht.')) ?: 'Ein neues Hotel entsteht.';
    $highlight = trim((string) setting('launch_headline_highlight', 'Sei von Anfang an dabei.')) ?: 'Sei von Anfang an dabei.';
    $description = trim((string) setting('launch_description', 'Habbo wird gerade von Grund auf aufgebaut – mit klassischer Habbo-DNA, moderner Technik und einer Community, die von Anfang an mitgestalten kann.'));
    $discordUrl = trim((string) setting('launch_discord_url', 'https://discord.gg/hubbo')) ?: 'https://discord.gg/hubbo';
    $housekeepingUrl = setting('housekeeping_url', url('/housekeeping'));
    $latestUpdateLabel = $latestUpdate
        ? \Illuminate\Support\Carbon::parse($latestUpdate)->format('d.m.Y · H:i')
        : 'Noch kein Update';
    $openingDate = trim((string) setting('launch_planned_opening', ''));
    $openingDateLabel = null;

    if ($openingDate !== '') {
        try {
            $openingDateLabel = \Illuminate\Support\Carbon::parse($openingDate)->format('d.m.Y');
        } catch (\Throwable) {
            $openingDateLabel = null;
        }
    }

    $loginInitiallyOpen = request()->query('login') !== null
        || session()->has('wrong-auth')
        || $errors->login->any()
        || $errors->has('username');
    $initialLoginMode = request()->query('login') === 'staff' ? 'staff' : 'beta';
    $codeInitiallyOpen = request()->query('register') === 'code'
        || session()->has('launch_code_prompt')
        || $errors->launchBeta->any();
@endphp
<body style="{{ $primePublicStyleVars }}" @if($primePublicSeasonalTheme) data-seasonal-theme="{{ $primePublicSeasonalTheme['key'] ?? '' }}" @endif class="hp-launch-body {{ $primePublicSeasonalClass }}">
    <div class="hp-launch-bg" aria-hidden="true">
        <span class="hp-launch-bg__glow hp-launch-bg__glow--one"></span>
        <span class="hp-launch-bg__glow hp-launch-bg__glow--two"></span>
    </div>

    <div
        class="hp-launch-shell"
        x-data="{
            loginOpen: {{ $loginInitiallyOpen ? 'true' : 'false' }},
            codeOpen: {{ $codeInitiallyOpen ? 'true' : 'false' }},
            loginMode: '{{ $initialLoginMode }}',
            openLogin(mode) {
                this.codeOpen = false;
                this.loginMode = mode;
                this.loginOpen = true;
                this.$nextTick(() => document.getElementById('launch-login-username')?.focus());
            },
            openCode() {
                this.loginOpen = false;
                this.codeOpen = true;
                this.$nextTick(() => document.getElementById('launch-beta-code')?.focus());
            }
        }"
        @keydown.escape.window="loginOpen = false; codeOpen = false"
    >
        <header class="hp-launch-topbar">
            <a href="{{ route('launch.show') }}" class="hp-launch-brand" aria-label="{{ $hotelName }} Gründungsphase">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span>
                    <strong>{{ $hotelName }} Prime</strong>
                    <small>Gründungsphase</small>
                </span>
            </a>

            <div class="hp-launch-topbar__phase">
                <i></i>
                <span>Im Aufbau</span>
            </div>

            <nav class="hp-launch-topbar__actions" aria-label="Zugänge">
                @if($recruitmentEnabled)
                    <a href="{{ route('launch.recruitment.index') }}" class="hp-launch-button hp-launch-button--career hp-launch-button--small">
                        Karriere
                    </a>
                @endif
                @auth
                    @if($currentUserHasAccess)
                        <a href="{{ route('me.show') }}" class="hp-launch-button hp-launch-button--primary hp-launch-button--small">
                            Beta-Bereich öffnen
                        </a>
                    @endif

                    @if($currentUserIsStaff)
                        <a href="{{ $housekeepingUrl }}" class="hp-launch-button hp-launch-button--ghost hp-launch-button--small">
                            Housekeeping
                        </a>
                    @endif

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="hp-launch-button hp-launch-button--ghost hp-launch-button--small" type="submit">Abmelden</button>
                    </form>
                @else
                    @if($staffLoginEnabled)
                        <button type="button" class="hp-launch-button hp-launch-button--staff hp-launch-button--small" @click="openLogin('staff')">
                            Staff-Login
                        </button>
                    @endif
                    @if($betaLoginEnabled)
                        <button type="button" class="hp-launch-button hp-launch-button--primary hp-launch-button--small" @click="openLogin('beta')">
                            Beta-Login
                        </button>
                    @endif
                @endauth
            </nav>
        </header>

        <main class="hp-launch-main">
            @if(session('launch_access_denied'))
                <div class="hp-launch-alert hp-launch-alert--warning" role="alert">
                    <strong>Zugang noch nicht freigeschaltet</strong>
                    <span>{{ session('launch_access_denied') }}</span>
                </div>
            @endif

            @if(session('launch_notice'))
                <div class="hp-launch-alert" role="status">
                    <strong>Hinweis</strong>
                    <span>{{ session('launch_notice') }}</span>
                </div>
            @endif

            @if($errors->has('register'))
                <div class="hp-launch-alert hp-launch-alert--warning" role="alert">
                    <strong>Beta-Registrierung</strong>
                    <span>{{ $errors->first('register') }}</span>
                </div>
            @endif

            <section class="hp-launch-hero">
                <div class="hp-launch-hero__copy">
                    <h1>{{ $headline }} <em>{{ $highlight }}</em></h1>
                    <p>{{ $description }}</p>

                    <div class="hp-launch-actions">
                        @if($betaRegistrationEnabled)
                            <button type="button" class="hp-launch-button hp-launch-button--tester" @click="openCode()">
                                Als Beta-Tester anmelden
                            </button>
                        @endif

                        <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hp-launch-button hp-launch-button--discord">
                            Discord öffnen
                        </a>
                    </div>
                </div>

                <aside class="hp-launch-status" aria-label="Öffentlicher Entwicklungsstand">
                    <div class="hp-launch-status__line">
                        <strong>Habbo Beta</strong>
                        <span aria-hidden="true">·</span>
                        <b>{{ $progress }}%</b>
                    </div>
                    <div class="hp-launch-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                        <span style="width: {{ $progress }}%"></span>
                    </div>
                    <small class="hp-launch-status__milestones">{{ $completedTasks }} von {{ $totalTasks }} Meilensteinen erreicht</small>
                </aside>
            </section>

            @php
                $launchPhotos = collect($photos ?? [])
                    ->filter(fn ($photo) => filled($photo->url))
                    ->sortByDesc(fn ($photo) => $photo->created_at ?? $photo->id ?? 0)
                    ->take(3)
                    ->values();
            @endphp
            @if($launchPhotos->isNotEmpty())
                <section class="hp-launch-media hp-launch-media--gallery-only" aria-labelledby="launch-gallery-title">
                    <div class="hp-launch-gallery-heading">
                        <h2 id="launch-gallery-title">Aktuelle Einblicke</h2>
                        <span>Die neuesten {{ $launchPhotos->count() }} Fotos aus dem Hotel</span>
                    </div>
                    <div class="hp-launch-gallery-grid">
                        @foreach($launchPhotos as $index => $photo)
                            <a class="hp-launch-gallery-photo" href="{{ $photo->url }}" target="_blank" rel="noopener noreferrer" aria-label="Foto aus {{ $hotelName }} in groß öffnen">
                                <img src="{{ $photo->url }}" alt="Habbo-Raumeinblick {{ $index + 1 }}" loading="lazy" decoding="async">
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(setting('launch_show_progress', '1') === '1')
                <section class="hp-launch-roadmap" id="entwicklung" tabindex="-1" aria-labelledby="launch-roadmap-title">
                    @if($tasks->isNotEmpty())
                        @php
                            $launchTasks = $tasks->filter(fn ($task) => !(bool) $task->completed
                                && trim((string) ($task->task ?? $task->description ?? '')) !== '')
                                ->take(5)
                                ->values();
                        @endphp
                        <div class="hp-launch-roadmap-layout">
                            <div class="hp-launch-roadmap-heading">
                                <div>
                                    <span class="hp-launch-roadmap-kicker">Entwicklung live</span>
                                    <h2 id="launch-roadmap-title">Woran wir gerade bauen</h2>
                                </div>
                                <p><strong>{{ $completedTasks }}</strong> von {{ $totalTasks }} Meilensteinen erreicht</p>
                            </div>
                            <div class="hp-launch-roadmap-progress" style="--hpl-roadmap-count: {{ max(1, $totalTasks) }}; --hpl-roadmap-complete: {{ $progress }}%" role="progressbar" aria-label="Meilensteinfortschritt" aria-valuemin="0" aria-valuemax="{{ max(1, $totalTasks) }}" aria-valuenow="{{ min($completedTasks, $totalTasks) }}">
                                @for($milestoneIndex = 1; $milestoneIndex <= $totalTasks; $milestoneIndex++)
                                    <span class="{{ $milestoneIndex <= $completedTasks ? 'is-complete' : ($milestoneIndex === $completedTasks + 1 ? 'is-current' : '') }}" aria-hidden="true"></span>
                                @endfor
                            </div>
                            @if($launchTasks->isNotEmpty())
                            <div class="hp-launch-roadmap-grid">
                                @foreach($launchTasks as $task)
                                    <article class="hp-launch-roadmap-card {{ $loop->first ? 'is-current' : '' }}">
                                        <i class="hp-launch-roadmap-card__marker" aria-hidden="true"></i>
                                        <h3>{{ trim((string) ($task->task ?? $task->description ?? '')) }}</h3>
                                        <span class="hp-launch-roadmap-card__status">{{ $loop->first ? 'In Entwicklung' : 'Offen' }}</span>
                                    </article>
                                @endforeach
                            </div>
                            @else
                                <p class="hp-launch-roadmap-empty">Alle veröffentlichten Meilensteine sind erreicht. Neue Schritte folgen hier.</p>
                            @endif
                        </div>
                    @else
                        <div class="hp-launch-empty">
                            <strong>Aktuell sind keine öffentlichen Meilensteine eingetragen.</strong>
                        </div>
                    @endif
                </section>
            @endif

            @if($recruitmentEnabled)
                <section class="hp-launch-recruitment-cta">
                    <div class="hp-launch-recruitment-cta__icon" aria-hidden="true">✦</div>
                    <div>
                        <span>Wir bauen nicht nur das Hotel</span>
                        <h2>Werde Teil des Teams hinter {{ $hotelName }}.</h2>
                        <p>{{ $openRecruitmentPositions }} {{ $openRecruitmentPositions === 1 ? 'Position ist' : 'Positionen sind' }} aktuell geöffnet. Das eigenständige Karriereportal zeigt keine fertigen Websitebereiche.</p>
                    </div>
                    <a href="{{ route('launch.recruitment.index') }}" class="hp-launch-button hp-launch-button--career">Offene Positionen</a>
                </section>
            @endif

        </main>

        <footer class="hp-launch-footer">
            <div class="hp-launch-footer__brand">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span><strong>{{ $hotelName }}</strong><small>Entsteht gerade.</small></span>
            </div>
            <p>© {{ now()->year }} {{ $hotelName }} — Alle Rechte vorbehalten.</p>
            <nav>
                <a href="{{ route('impressum') }}">Impressum</a>
                <a href="{{ route('privacy') }}">Datenschutz</a>
                <a href="{{ route('rules.legacy') }}">Regeln</a>
            </nav>
        </footer>

        @guest
            <div class="hp-launch-modal" x-cloak x-show="codeOpen" x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="launch-code-title">
                <button class="hp-launch-modal__backdrop" type="button" @click="codeOpen = false" aria-label="Beta-Code-Dialog schließen"></button>
                <div class="hp-launch-access-panel hp-launch-access-panel--code" @click.stop>
                    <button class="hp-launch-modal__close" type="button" @click="codeOpen = false" aria-label="Schließen">×</button>

                    <div class="hp-launch-access-header">
                        <div class="hp-launch-access-mark" aria-hidden="true">β</div>
                        <div>
                            <span>Persönliche Einladung</span>
                            <h2 id="launch-code-title">Beta-Code prüfen</h2>
                            <p>Erst nach erfolgreicher Prüfung öffnet sich die geschützte Beta-Registrierung.</p>
                        </div>
                    </div>

                    <form action="{{ route('launch.beta-code.verify') }}" method="POST" class="hp-launch-access-form">
                        @csrf
                        <label class="hp-launch-field-label" for="launch-beta-code">Dein Beta-Code</label>
                        <div class="hp-launch-input hp-launch-input--large">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 14a5 5 0 1 1 4.6 3H10v3H7v-3H5v-3h2Zm5-7a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/></svg>
                            <input id="launch-beta-code" name="beta_code" value="{{ old('beta_code') }}" placeholder="Persönlichen Code eingeben" autocomplete="one-time-code" required>
                        </div>
                        @error('beta_code', 'launchBeta')
                            <small class="hp-launch-field-error">{{ $message }}</small>
                        @enderror

                        <button type="submit" class="hp-launch-access-submit">
                            <span>Code prüfen & Registrierung öffnen</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13 5 7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.2l-4.6-4.6L13 5Z"/></svg>
                        </button>

                        <p class="hp-launch-access-note">Die normale Registrierungsseite bleibt ohne gültigen, unbenutzten Beta-Code vollständig gesperrt.</p>
                    </form>
                </div>
            </div>

            <div class="hp-launch-modal" x-cloak x-show="loginOpen" x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="launch-login-title">
                <button class="hp-launch-modal__backdrop" type="button" @click="loginOpen = false" aria-label="Login schließen"></button>
                <div class="hp-launch-access-panel" :class="loginMode === 'staff' ? 'is-staff' : 'is-beta'" @click.stop>
                    <button class="hp-launch-modal__close" type="button" @click="loginOpen = false" aria-label="Schließen">×</button>

                    <div class="hp-launch-access-tabs" role="tablist" aria-label="Zugangsart wählen">
                        <button type="button" role="tab" :aria-selected="loginMode === 'beta'" :class="loginMode === 'beta' ? 'is-active' : ''" @click="loginMode = 'beta'">Beta-Login</button>
                        <button type="button" role="tab" :aria-selected="loginMode === 'staff'" :class="loginMode === 'staff' ? 'is-active is-staff' : ''" @click="loginMode = 'staff'">Staff-Login</button>
                    </div>

                    <div class="hp-launch-access-header">
                        <div class="hp-launch-access-mark" :class="loginMode === 'staff' ? 'is-staff' : ''" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2Zm-7-2a2 2 0 1 1 4 0v2h-4V7Zm3 9.7V18h-2v-1.3a2 2 0 1 1 2 0Z"/></svg>
                        </div>
                        <div>
                            <span x-text="loginMode === 'staff' ? 'Interner Mitarbeiterzugang' : 'Geschlossene Testphase'">Geschlossene Testphase</span>
                            <h2 id="launch-login-title" x-text="loginMode === 'staff' ? 'Mitarbeiter anmelden' : 'Beta-Account anmelden'">Beta-Account anmelden</h2>
                            <p x-text="loginMode === 'staff' ? 'Nur für freigeschaltete Mitarbeiterkonten.' : 'Nur Accounts mit bereits eingelöstem Beta-Code erhalten Zugriff.'"></p>
                        </div>
                    </div>

                    <form action="{{ route('login') }}" method="POST" class="hp-launch-access-form">
                        @csrf
                        <input type="hidden" name="access_context" :value="loginMode">

                        <label class="hp-launch-field-label" for="launch-login-username">Benutzername</label>
                        <div class="hp-launch-input hp-launch-input--large">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-5 0-9 2.5-9 5.5V22h18v-2.5C21 16.5 17 14 12 14Z"/></svg>
                            <input id="launch-login-username" name="username" value="{{ old('username') }}" placeholder="Dein Benutzername" autocomplete="username" required>
                        </div>
                        @error('username') <small class="hp-launch-field-error">{{ $message }}</small> @enderror

                        <label class="hp-launch-field-label" for="launch-login-password">Passwort</label>
                        <div class="hp-launch-input hp-launch-input--large">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2Zm-7-2a2 2 0 1 1 4 0v2h-4V7Z"/></svg>
                            <input id="launch-login-password" type="password" name="password" placeholder="Dein Passwort" autocomplete="current-password" required>
                        </div>

                        <div class="hp-launch-access-options">
                            <label class="hp-launch-remember">
                                <input type="checkbox" name="remember">
                                <span>Eingeloggt bleiben</span>
                            </label>
                            <a class="hp-launch-login-help" href="{{ route('forgot.password.get') }}">Passwort vergessen?</a>
                        </div>

                        <button type="submit" class="hp-launch-access-submit" :class="loginMode === 'staff' ? 'is-staff' : ''">
                            <span x-text="loginMode === 'staff' ? 'Sicher zum Staff-Bereich' : 'Sicher zum Beta-Bereich'">Sicher zum Beta-Bereich</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13 5 7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.2l-4.6-4.6L13 5Z"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        @endguest
    </div>
</body>
</html>
