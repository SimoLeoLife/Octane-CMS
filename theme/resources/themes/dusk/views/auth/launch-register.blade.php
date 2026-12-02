<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Beta-Zugang erstellen – {{ setting('hotel_name', 'Habbo') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite([
        'resources/themes/' . setting('theme') . '/css/app.css',
        'resources/themes/' . setting('theme') . '/js/app.js',
    ], 'build')
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-launch.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.2.1') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-design-system.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.7') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-seasonal.css') }}?v={{ config('hubbo-prime.asset_version', '40.3.1.0') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-public-contexts.css') }}?v=40.3.1.9.16">
</head>
@php
    $primePublicThemeContext = app(\App\Support\PrimePublicThemeContext::class)->resolve();
    $primePublicStyleVars = $primePublicThemeContext['style_vars'];
    $primePublicSeasonalClass = $primePublicThemeContext['seasonal_class'];
    $primePublicSeasonalTheme = $primePublicThemeContext['seasonal_theme'];
    $primePublicLogo = $primePublicThemeContext['logo'];

    $hotelName = setting('hotel_name', 'Habbo');
    $maskedBetaCode = \Illuminate\Support\Str::mask($betaCode, '•', 3, max(0, strlen($betaCode) - 6));
@endphp
<body style="{{ $primePublicStyleVars }}" @if($primePublicSeasonalTheme) data-seasonal-theme="{{ $primePublicSeasonalTheme['key'] ?? '' }}" @endif class="hp-launch-body hp-launch-register-body {{ $primePublicSeasonalClass }}">
    <div class="hp-launch-bg" aria-hidden="true">
        <span class="hp-launch-bg__glow hp-launch-bg__glow--one"></span>
        <span class="hp-launch-bg__glow hp-launch-bg__glow--two"></span>
    </div>

    <div class="hp-launch-shell">
        <header class="hp-launch-topbar">
            <a href="{{ route('launch.show') }}" class="hp-launch-brand" aria-label="Zurück zur Gründungsseite">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span>
                    <strong>{{ $hotelName }} Prime</strong>
                    <small>Geschlossene Beta</small>
                </span>
            </a>

            <div class="hp-launch-topbar__phase">
                <i></i>
                <span>Code bestätigt</span>
            </div>

            <nav class="hp-launch-topbar__actions" aria-label="Registrierungsnavigation">
                <a href="{{ route('launch.show') }}" class="hp-launch-button hp-launch-button--secondary hp-launch-button--small">Zur Gründungsseite</a>
                <a href="{{ route('launch.show', ['login' => 'beta']) }}" class="hp-launch-button hp-launch-button--primary hp-launch-button--small">Beta-Login</a>
            </nav>
        </header>

        <main class="hp-launch-register-main">
            <section class="hp-launch-register-copy">
                <span class="hp-launch-eyebrow"><i></i> Persönliche Beta-Einladung bestätigt</span>
                <h1>Dein Platz in der ersten <em>{{ $hotelName }}-Generation.</em></h1>
                <p>
                    Dein Beta-Code wurde erfolgreich geprüft. Die eigentliche Registrierung ist nur in dieser geschützten Sitzung erreichbar und bleibt für Besucher ohne Einladung vollständig verborgen.
                </p>

                <div class="hp-launch-register-code">
                    <span>Freigeschalteter Beta-Code</span>
                    <strong>{{ $maskedBetaCode }}</strong>
                    <small>Der Code wird beim Erstellen deines Accounts einmalig verbraucht.</small>
                </div>

                <div class="hp-launch-register-points">
                    <div><b>01</b><span><strong>Namen sichern</strong><small>Reserviere deinen gewünschten Benutzernamen.</small></span></div>
                    <div><b>02</b><span><strong>Beta begleiten</strong><small>Teste freigegebene Bereiche vor der Eröffnung.</small></span></div>
                    <div><b>03</b><span><strong>Feedback geben</strong><small>Hilf dabei, Habbo gemeinsam zu verbessern.</small></span></div>
                </div>
            </section>

            <aside class="hp-launch-register-card">
                <div class="hp-launch-access-header hp-launch-register-card__header">
                    <div class="hp-launch-access-mark" aria-hidden="true">β</div>
                    <div>
                        <span>Geschützte Registrierung</span>
                        <h2>Beta-Account erstellen</h2>
                        <p>Wähle deine persönlichen Zugangsdaten. Der bestätigte Code wird sicher im Hintergrund übernommen.</p>
                    </div>
                </div>

                @if($errors->any())
                    <div class="hp-launch-register-errors" role="alert">
                        <strong>Bitte prüfe deine Angaben.</strong>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form action="{{ route('register') }}" method="POST" class="hp-launch-register-form" autocomplete="off">
                    @csrf
                    <input type="hidden" name="beta_code" value="{{ $betaCode }}">
                    <input type="hidden" name="referral_code" value="{{ $referral_code ?? '' }}">

                    <label class="hp-launch-field-label" for="register-username">Benutzername</label>
                    <div class="hp-launch-input hp-launch-input--large">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-5 0-9 2.5-9 5.5V22h18v-2.5C21 16.5 17 14 12 14Z"/></svg>
                        <input id="register-username" type="text" name="username" value="{{ old('username') }}" placeholder="Dein Benutzername" autocomplete="username" required>
                    </div>
                    @error('username') <small class="hp-launch-field-error">{{ $message }}</small> @enderror

                    <label class="hp-launch-field-label" for="register-mail">E-Mail-Adresse</label>
                    <div class="hp-launch-input hp-launch-input--large">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2Zm0 4-8 5-8-5V6l8 5 8-5v2Z"/></svg>
                        <input id="register-mail" type="email" name="mail" value="{{ old('mail') }}" placeholder="deine@email.de" autocomplete="email" required>
                    </div>
                    @error('mail') <small class="hp-launch-field-error">{{ $message }}</small> @enderror

                    <div class="hp-launch-register-columns">
                        <div>
                            <label class="hp-launch-field-label" for="register-password">Passwort</label>
                            <div class="hp-launch-input hp-launch-input--large">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2Zm-7-2a2 2 0 1 1 4 0v2h-4V7Z"/></svg>
                                <input id="register-password" type="password" name="password" placeholder="Passwort" autocomplete="new-password" required>
                            </div>
                        </div>
                        <div>
                            <label class="hp-launch-field-label" for="register-password-confirmation">Bestätigen</label>
                            <div class="hp-launch-input hp-launch-input--large">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 16.2-3.5-3.5L4 14.1l5 5L20 8l-1.4-1.4L9 16.2Z"/></svg>
                                <input id="register-password-confirmation" type="password" name="password_confirmation" placeholder="Wiederholen" autocomplete="new-password" required>
                            </div>
                        </div>
                    </div>
                    <small class="hp-launch-field-help">Mindestens 8 Zeichen mit Groß- und Kleinbuchstaben sowie einer Zahl.</small>
                    @error('password') <small class="hp-launch-field-error">{{ $message }}</small> @enderror
                    @error('beta_code') <small class="hp-launch-field-error">{{ $message }}</small> @enderror

                    <label class="hp-launch-register-terms">
                        <input type="checkbox" name="terms" value="1" required>
                        <span>
                            Ich akzeptiere die <a href="{{ route('rules.legacy') }}" target="_blank" rel="noopener noreferrer">Regeln und Nutzungsbedingungen</a> von {{ $hotelName }}.
                        </span>
                    </label>
                    @error('terms') <small class="hp-launch-field-error">{{ $message }}</small> @enderror

                    <x-site-captchas />

                    <button type="submit" class="hp-launch-access-submit hp-launch-register-submit">
                        <span>Beta-Account sicher erstellen</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13 5 7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.2l-4.6-4.6L13 5Z"/></svg>
                    </button>

                    <p class="hp-launch-register-login">Bereits registriert? <a href="{{ route('launch.show', ['login' => 'beta']) }}">Zum Beta-Login</a></p>
                </form>
            </aside>
        </main>

        <footer class="hp-launch-footer hp-launch-register-footer">
            <div class="hp-launch-footer__brand">
                <img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}">
                <span><strong>{{ $hotelName }}</strong><small>Geschlossene Gründungsphase.</small></span>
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
