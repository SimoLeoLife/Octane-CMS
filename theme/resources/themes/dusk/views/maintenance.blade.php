<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ setting('hotel_name', 'Habbo') }} – Wartungsmodus</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite([
        'resources/themes/' . setting('theme') . '/css/app.css',
        'resources/themes/' . setting('theme') . '/js/app.js',
    ], 'build')
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-maintenance.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.1.1') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-design-system.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.7') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-seasonal.css') }}?v={{ config('hubbo-prime.asset_version', '40.3.1.0') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-public-contexts.css') }}?v=40.3.1.9.16">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-maintenance-season-fix.css') }}?v=40.3.1.9.21">
    <script src="{{ asset('assets/js/hubbo-prime-maintenance.js') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.1.1') }}" defer></script>

    <x-turnstile.scripts />
</head>
@php
    $primePublicThemeContext = app(\App\Support\PrimePublicThemeContext::class)->resolve();
    $primePublicStyleVars = $primePublicThemeContext['style_vars'];
    $primePublicSeasonalClass = $primePublicThemeContext['seasonal_class'];
    $primePublicSeasonalTheme = $primePublicThemeContext['seasonal_theme'];
    $primePublicLogo = $primePublicThemeContext['logo'];

    $maintenanceMessage = trim((string) setting('maintenance_message', ''));
    $maintenanceMessage = $maintenanceMessage !== ''
        ? $maintenanceMessage
        : '<p>Wir führen gerade wichtige Arbeiten an Habbo Prime durch. Sobald alles wieder zuverlässig bereitsteht, öffnen wir die Türen erneut.</p>';
    $hotelName = setting('hotel_name', 'Habbo');
    $housekeepingUrl = setting('housekeeping_url', url('/housekeeping'));
    $discordUrl = 'https://discord.gg/hubbo';
    $latestUpdateLabel = $latestUpdate
        ? \Illuminate\Support\Carbon::parse($latestUpdate)->format('d.m.Y · H:i')
        : 'Noch kein Statusupdate';
@endphp
<body style="{{ $primePublicStyleVars }}" @if($primePublicSeasonalTheme) data-seasonal-theme="{{ $primePublicSeasonalTheme['key'] ?? '' }}" @endif class="hp-maintenance-body {{ $primePublicSeasonalClass }}">
    <x-messages.flash-messages />

    <div class="hp-maintenance-bg" aria-hidden="true">
        <span class="hp-maintenance-bg__glow hp-maintenance-bg__glow--left"></span>
        <span class="hp-maintenance-bg__glow hp-maintenance-bg__glow--right"></span>
    </div>

    <div class="hp-maintenance-shell" x-data="{ loginOpen: {{ session()->has('wrong-auth') || $errors->login->any() ? 'true' : 'false' }} }">
        <header class="hp-maintenance-topbar">
            <a href="{{ url('/') }}" class="hp-maintenance-brand" aria-label="{{ $hotelName }}">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span>
                    <strong>{{ $hotelName }} Prime</strong>
                    <small>Wartungsmodus</small>
                </span>
            </a>

            <div class="hp-maintenance-topbar__status">
                <span class="hp-maintenance-live-dot"></span>
                <span>Arbeiten laufen</span>
            </div>

            @auth
                <a class="hp-maintenance-button hp-maintenance-button--secondary" href="{{ $housekeepingUrl }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h7v7H4V4Zm9 0h7v7h-7V4ZM4 13h7v7H4v-7Zm9 0h7v7h-7v-7Z"/></svg>
                    Housekeeping öffnen
                </a>
            @else
                <button type="button" class="hp-maintenance-button hp-maintenance-button--secondary" @click="loginOpen = true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a5 5 0 0 0-5 5v3H5a2 2 0 0 0-2 2v8h18v-8a2 2 0 0 0-2-2h-2V7a5 5 0 0 0-5-5Zm-3 8V7a3 3 0 0 1 6 0v3H9Z"/></svg>
                    Mitarbeiter-Login
                </button>
            @endauth
        </header>

        <main class="hp-maintenance-main">
            <section class="hp-maintenance-hero">
                <div class="hp-maintenance-hero__content">
                    <span class="hp-maintenance-eyebrow">
                        <span></span>
                        {{ $hotelName }} Prime wird verbessert
                    </span>

                    <h1>
                        Wir machen Habbo<br>
                        <em>noch besser.</em>
                    </h1>

                    <div class="hp-maintenance-copy">
                        {!! $maintenanceMessage !!}
                    </div>

                    <div class="hp-maintenance-actions">
                        <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hp-maintenance-button hp-maintenance-button--primary">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.5 5.3A17.3 17.3 0 0 0 15.4 4l-.5 1a15.6 15.6 0 0 0-5.8 0l-.5-1a17.1 17.1 0 0 0-4.1 1.3C1.9 9.1 1.2 12.8 1.6 16.5a16.8 16.8 0 0 0 5 2.5l1.2-1.6a11 11 0 0 1-1.9-.9l.5-.4a12.2 12.2 0 0 0 11.2 0l.5.4c-.6.4-1.2.7-1.9.9l1.2 1.6a16.8 16.8 0 0 0 5-2.5c.5-4.3-.9-8-2.9-11.2ZM8.4 14.4c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2Zm7.2 0c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2Z"/></svg>
                            Discord beitreten
                        </a>

                        <a href="#projektstatus" class="hp-maintenance-button hp-maintenance-button--ghost js-maintenance-scroll" aria-controls="projektstatus">
                            Status ansehen
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5H7Z"/></svg>
                        </a>
                    </div>

                    <div class="hp-maintenance-trust">
                        <div>
                            <span class="hp-maintenance-trust__icon hp-maintenance-trust__icon--green">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.2 16.2-4-4L3.8 13.6 9.2 19 20.7 7.5 19.3 6.1 9.2 16.2Z"/></svg>
                            </span>
                            <span><strong>Dein Account bleibt sicher</strong><small>Alle Daten bleiben erhalten.</small></span>
                        </div>
                        <div>
                            <span class="hp-maintenance-trust__icon hp-maintenance-trust__icon--yellow">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 3h2v10h-2V3Zm0 14h2v2h-2v-2Z"/></svg>
                            </span>
                            <span><strong>Kein falscher Termin</strong><small>Wir öffnen erst, wenn alles stabil ist.</small></span>
                        </div>
                    </div>
                </div>

                <aside class="hp-maintenance-summary" id="wartungsstatus">
                    <div class="hp-maintenance-summary__head">
                        <span class="hp-maintenance-summary__icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.7 18.3 15.4 12a7 7 0 0 0-8.8-8.8l4.1 4.1-3.4 3.4-4.1-4.1A7 7 0 0 0 12 15.4l6.3 6.3 3.4-3.4Z"/></svg>
                        </span>
                        <span>
                            <small>Aktueller Stand</small>
                            <strong>Entwicklungsarbeiten</strong>
                        </span>
                        <span class="hp-maintenance-summary__badge">Live</span>
                    </div>

                    <div class="hp-maintenance-progress">
                        <div class="hp-maintenance-progress__labels">
                            <span>Fortschritt laut Aufgabenliste</span>
                            <strong>{{ $progress }}%</strong>
                        </div>
                        <div class="hp-maintenance-progress__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                            <span style="width: {{ $progress }}%"></span>
                        </div>
                        <small>{{ $completedTasks }} von {{ $totalTasks }} Aufgaben abgeschlossen</small>
                    </div>

                    <div class="hp-maintenance-metrics">
                        <div>
                            <span class="hp-maintenance-metric-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Zm1 4v2h8V8H6Zm0 5v2h12v-2H6Z"/></svg>
                            </span>
                            <span><small>Offene Aufgaben</small><strong>{{ $openTasks }}</strong></span>
                        </div>
                        <div>
                            <span class="hp-maintenance-metric-icon hp-maintenance-metric-icon--green">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm-1 5h2v5.4l3.2 1.9-1 1.7-4.2-2.5V7Z"/></svg>
                            </span>
                            <span><small>Letztes Update</small><strong>{{ $latestUpdateLabel }}</strong></span>
                        </div>
                    </div>

                    <div class="hp-maintenance-summary__note">
                        <span></span>
                        <p><strong>Wir informieren euch auf Discord,</strong> sobald Habbo wieder vollständig erreichbar ist.</p>
                    </div>
                </aside>
            </section>

            <section class="hp-maintenance-tasks" id="projektstatus" aria-labelledby="maintenance-task-title" tabindex="-1">
                <div class="hp-maintenance-section-head">
                    <div>
                        <span>Projektstatus</span>
                        <h2 id="maintenance-task-title">Woran wir gerade arbeiten</h2>
                        <p>Die neuesten öffentlich sichtbaren Fortschritte aus der Entwicklung.</p>
                    </div>
                    <span class="hp-maintenance-section-count">{{ $totalTasks }} Aufgaben</span>
                </div>

                @if($tasks->isNotEmpty())
                    <div class="hp-maintenance-task-grid">
                        @foreach($tasks as $task)
                            @php
                                $taskUser = $task->user;
                                $taskLook = trim((string) ($taskUser?->look ?? '')) ?: 'hd-180-1.ch-255-66.lg-280-110';
                            @endphp
                            <article class="hp-maintenance-task {{ $task->completed ? 'is-complete' : 'is-active' }}">
                                <div class="hp-maintenance-task__top">
                                    <span class="hp-maintenance-task__status">
                                        <i></i>
                                        {{ $task->completed ? 'Abgeschlossen' : 'In Arbeit' }}
                                    </span>
                                    <time datetime="{{ optional($task->updated_at)->toAtomString() }}">
                                        {{ optional($task->updated_at)->format('d.m.Y') }}
                                    </time>
                                </div>

                                <p>{{ $task->task }}</p>

                                <div class="hp-maintenance-task__person">
                                    <img src="{{ setting('avatar_imager') }}{{ $taskLook }}&direction=2&head_direction=2&gesture=sml&size=s&headonly=1" alt="" loading="lazy">
                                    <span>
                                        <small>Zuständig</small>
                                        <strong>{{ $taskUser?->username ?? 'Habbo-Team' }}</strong>
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="hp-maintenance-empty">
                        <span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4V5Zm3 4h10V7H7v2Zm0 4h10v-2H7v2Zm0 4h6v-2H7v2Z"/></svg>
                        </span>
                        <div>
                            <strong>Noch keine öffentlichen Aufgaben eingetragen</strong>
                            <p>Neue Fortschritte werden hier veröffentlicht, sobald sie verfügbar sind.</p>
                        </div>
                    </div>
                @endif
            </section>
        </main>

        <footer class="hp-maintenance-footer">
            <div class="hp-maintenance-footer__brand">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span><strong>{{ $hotelName }}</strong><small>Dreaming is so easy!</small></span>
            </div>
            <p>© {{ date('Y') }} {{ $hotelName }} — Alle Rechte vorbehalten.</p>
            <div class="hp-maintenance-footer__links">
                <a href="{{ route('impressum') }}">Impressum</a>
                <a href="{{ route('privacy') }}">Datenschutz</a>
                <a href="{{ route('help-center.rules.index') }}">Regeln</a>
            </div>
        </footer>

        @guest
            <div class="hp-maintenance-modal" x-cloak x-show="loginOpen" x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="maintenance-login-title" @keydown.escape.window="loginOpen = false">
                <button class="hp-maintenance-modal__backdrop" type="button" aria-label="Login schließen" @click="loginOpen = false"></button>
                <div class="hp-maintenance-modal__panel" x-transition.scale.origin.center>
                    <button class="hp-maintenance-modal__close" type="button" aria-label="Login schließen" @click="loginOpen = false">×</button>
                    <div class="hp-maintenance-modal__icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a5 5 0 0 0-5 5v3H5a2 2 0 0 0-2 2v8h18v-8a2 2 0 0 0-2-2h-2V7a5 5 0 0 0-5-5Zm-3 8V7a3 3 0 0 1 6 0v3H9Z"/></svg>
                    </div>
                    <span class="hp-maintenance-modal__eyebrow">Interner Zugang</span>
                    <h2 id="maintenance-login-title">Mitarbeiter-Login</h2>
                    <p>Für berechtigte Teammitglieder während der Wartungsarbeiten.</p>

                    <form action="{{ route('login') }}" method="POST" class="hp-maintenance-login-form">
                        @csrf

                        <label>
                            <span>Benutzername</span>
                            <span class="hp-maintenance-input">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm-8 9a8 8 0 0 1 16 0H4Z"/></svg>
                                <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
                            </span>
                            @error('username', 'login')<small class="hp-maintenance-field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            <span>Passwort</span>
                            <span class="hp-maintenance-input">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a5 5 0 0 0-5 5v3H5a2 2 0 0 0-2 2v8h18v-8a2 2 0 0 0-2-2h-2V7a5 5 0 0 0-5-5Zm-3 8V7a3 3 0 0 1 6 0v3H9Z"/></svg>
                                <input type="password" name="password" autocomplete="current-password" required>
                            </span>
                            @error('password', 'login')<small class="hp-maintenance-field-error">{{ $message }}</small>@enderror
                        </label>

                        @if(setting('google_recaptcha_enabled'))
                            <div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>
                        @endif

                        @if(setting('cloudflare_turnstile_enabled'))
                            <x-turnstile />
                        @endif

                        <button type="submit" class="hp-maintenance-button hp-maintenance-button--primary hp-maintenance-button--wide">
                            Sicher anmelden
                        </button>

                        <a href="{{ route('forgot.password.get') }}" class="hp-maintenance-login-help">Passwort vergessen?</a>
                    </form>
                </div>
            </div>
        @endguest
    </div>
</body>
</html>
