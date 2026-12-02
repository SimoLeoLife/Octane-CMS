<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $card['title'] }} – Karriere bei {{ setting('hotel_name', 'Habbo') }}</title>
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
                <span><strong>{{ $hotelName }} Prime</strong><small>Teamaufbau</small></span>
            </a>
            <div class="hp-launch-topbar__phase hp-recruit-phase"><i></i><span>Karriereportal</span></div>
            <nav class="hp-launch-topbar__actions" aria-label="Karriere-Navigation">
                <a href="{{ route('launch.recruitment.index') }}" class="hp-launch-button hp-launch-button--ghost hp-launch-button--small">Alle Positionen</a>
                <a href="{{ route('launch.show') }}" class="hp-launch-button hp-launch-button--secondary hp-launch-button--small">Gründungsseite</a>
            </nav>
        </header>

        <main class="hp-recruit-main hp-recruit-main--form">
            <a class="hp-recruit-back" href="{{ route('launch.recruitment.index') }}">← Zurück zu allen offenen Positionen</a>

            @if($errors->any())
                <div class="hp-recruit-error-summary" role="alert">
                    <strong>Bitte prüfe deine Angaben.</strong>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <section class="hp-recruit-form-layout">
                <div class="hp-recruit-form-card">
                    <div class="hp-recruit-form-head" style="--position-accent: {{ $card['color'] }}">
                        <span class="hp-recruit-position-icon hp-recruit-position-icon--large">
                            @if($card['badge'])
                                <img src="{{ asset(sprintf('%s/%s.gif', setting('badges_path'), $card['badge'])) }}" alt="">
                            @else
                                <b>{{ $card['kind'] === 'rank' ? 'S' : 'T' }}</b>
                            @endif
                        </span>
                        <div>
                            <small>{{ $card['kind_label'] }} · Vor der Eröffnung</small>
                            <h1>{{ $card['title'] }}</h1>
                            <p>{{ $card['subtitle'] }}</p>
                        </div>
                    </div>

                    <div class="hp-recruit-position-description">
                        <span>Darum geht es</span>
                        <x-safe-rich-text
                            class="hp-recruit-rich-text"
                            :content="$card['description']"
                        />
                        <div class="hp-recruit-position-meta">
                            <b>Jetzt offen</b>
                            <span>{{ $card['deadline_label'] }}</span>
                            <span>Kein Habbo-Account erforderlich</span>
                        </div>
                    </div>

                    <form action="{{ route('launch.recruitment.store', $position) }}" method="POST" class="hp-recruit-form">
                        @csrf
                        <div class="hp-recruit-honeypot" aria-hidden="true">
                            <label for="company_website">Website</label>
                            <input id="company_website" name="company_website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="hp-recruit-form-section">
                            <span class="hp-recruit-form-section__number">01</span>
                            <div><strong>So erreichen wir dich</strong><small>Deine Kontaktdaten werden nicht öffentlich angezeigt.</small></div>
                        </div>

                        <div class="hp-recruit-field-grid hp-recruit-field-grid--three">
                            <label class="hp-recruit-field">
                                <span>Name oder Community-Name</span>
                                <input name="applicant_name" value="{{ old('applicant_name', auth()->user()?->username) }}" maxlength="80" autocomplete="name" required placeholder="Wie dürfen wir dich nennen?">
                                @error('applicant_name')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="hp-recruit-field">
                                <span>E-Mail-Adresse</span>
                                <input type="email" name="applicant_email" value="{{ old('applicant_email', auth()->user()?->mail) }}" maxlength="190" autocomplete="email" required placeholder="dein.name@email.de">
                                @error('applicant_email')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="hp-recruit-field">
                                <span>Discord-Name oder Benutzer-ID</span>
                                <input name="applicant_discord" value="{{ old('applicant_discord') }}" maxlength="100" autocomplete="off" required placeholder="z. B. deinname oder 123456789012345678">
                                <small>Am zuverlässigsten ist deine Discord-Benutzer-ID. Ein eindeutiger Name kann alternativ über den Habbo-Discord aufgelöst werden.</small>
                                @error('applicant_discord')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                            </label>
                        </div>

                        <div class="hp-recruit-form-section">
                            <span class="hp-recruit-form-section__number">02</span>
                            <div><strong>Deine Bewerbung</strong><small>Konkrete und ehrliche Antworten sind wichtiger als lange Standardtexte.</small></div>
                        </div>

                        <label class="hp-recruit-field">
                            <span>Warum möchtest du {{ $hotelName }} beim Aufbau unterstützen?</span>
                            <textarea name="content" minlength="120" maxlength="5000" required placeholder="Was motiviert dich, warum passt diese Position zu dir und was möchtest du gemeinsam mit uns aufbauen?">{{ old('content') }}</textarea>
                            <small class="hp-recruit-field-help">Mindestens 120 Zeichen.</small>
                            @error('content')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                        </label>

                        <div class="hp-recruit-field-grid">
                            <label class="hp-recruit-field">
                                <span>Erfahrung</span>
                                <textarea name="experience" maxlength="1800" placeholder="Moderation, Events, Support, Community-Projekte oder andere relevante Erfahrungen.">{{ old('experience') }}</textarea>
                                @error('experience')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="hp-recruit-field">
                                <span>Verfügbarkeit</span>
                                <textarea name="availability" minlength="10" maxlength="1200" required placeholder="Wann und wie regelmäßig kannst du ungefähr mitwirken?">{{ old('availability') }}</textarea>
                                @error('availability')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                            </label>
                        </div>

                        <label class="hp-recruit-field">
                            <span>Stärken und Arbeitsweise</span>
                            <textarea name="strengths" maxlength="1200" placeholder="Was zeichnet dich im Umgang mit Menschen und im Team aus?">{{ old('strengths') }}</textarea>
                            @error('strengths')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                        </label>

                        @if (setting('google_recaptcha_enabled'))
                            <div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>
                        @endif

                        @if (setting('cloudflare_turnstile_enabled'))
                            <x-turnstile />
                        @endif

                        <div class="hp-recruit-consents">
                            <label>
                                <input type="checkbox" name="agreement" value="1" {{ old('agreement') ? 'checked' : '' }} required>
                                <span>Ich bestätige, dass meine Angaben ehrlich und vollständig sind.</span>
                            </label>
                            @error('agreement')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror

                            <label>
                                <input type="checkbox" name="privacy_consent" value="1" {{ old('privacy_consent') ? 'checked' : '' }} required>
                                <span>Ich stimme zu, dass meine Bewerbungs- und Kontaktdaten zur Prüfung und Kontaktaufnahme verarbeitet werden. Details stehen in der <a href="{{ route('privacy') }}" target="_blank">Datenschutzerklärung</a>.</span>
                            </label>
                            @error('privacy_consent')<small class="hp-recruit-field-error">{{ $message }}</small>@enderror
                        </div>

                        <button type="submit" class="hp-recruit-submit">
                            <span>Bewerbung sicher absenden</span>
                            <b aria-hidden="true">→</b>
                        </button>
                    </form>
                </div>

                <aside class="hp-recruit-form-side">
                    <div class="hp-recruit-side-card">
                        <span>Position</span>
                        <h2>{{ $card['title'] }}</h2>
                        <p>{{ $card['deadline_label'] }}</p>
                    </div>
                    <div class="hp-recruit-side-card">
                        <span>Was danach passiert</span>
                        <ol>
                            <li><b>1</b><p><strong>Prüfung im Team</strong><small>Deine Bewerbung landet direkt im internen Housekeeping.</small></p></li>
                            <li><b>2</b><p><strong>Kontaktaufnahme</strong><small>Bei Interesse melden wir uns per E-Mail oder Discord.</small></p></li>
                            <li><b>3</b><p><strong>Persönliches Gespräch</strong><small>Wir lernen uns kennen, bevor eine Entscheidung fällt.</small></p></li>
                        </ol>
                    </div>
                    <div class="hp-recruit-side-card hp-recruit-side-card--privacy">
                        <span>Geschützter Bereich</span>
                        <h2>Die fertige Website bleibt verborgen.</h2>
                        <p>Du befindest dich ausschließlich im eigenständigen Karriereportal der Gründungsphase.</p>
                    </div>
                    <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hp-launch-button hp-launch-button--ghost hp-launch-button--wide">Fragen auf Discord stellen</a>
                </aside>
            </section>
        </main>

        <footer class="hp-launch-footer hp-recruit-footer">
            <div class="hp-launch-footer__brand">
                <img src="{{ setting('cms_logo') }}" alt="{{ $hotelName }}">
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
