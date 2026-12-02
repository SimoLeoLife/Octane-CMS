<!doctype html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bewerbung eingegangen – {{ setting('hotel_name', 'Habbo') }}</title>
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
@endphp
<body style="{{ $primePublicStyleVars }}" @if($primePublicSeasonalTheme) data-seasonal-theme="{{ $primePublicSeasonalTheme['key'] ?? '' }}" @endif class="hp-launch-body hp-recruit-body {{ $primePublicSeasonalClass }}">
    <div class="hp-launch-bg" aria-hidden="true"><span class="hp-launch-bg__glow hp-launch-bg__glow--one"></span><span class="hp-launch-bg__glow hp-launch-bg__glow--two"></span></div>
    <div class="hp-launch-shell hp-recruit-shell">
        <header class="hp-launch-topbar hp-recruit-topbar">
            <a href="{{ route('launch.show') }}" class="hp-launch-brand"><img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}"><span><strong>{{ $hotelName }} Prime</strong><small>Teamaufbau</small></span></a>
            <div class="hp-launch-topbar__phase hp-recruit-phase"><i></i><span>Bewerbung empfangen</span></div>
            <nav class="hp-launch-topbar__actions"><a href="{{ route('launch.recruitment.index') }}" class="hp-launch-button hp-launch-button--ghost hp-launch-button--small">Karriereportal</a></nav>
        </header>

        <main class="hp-recruit-success-wrap">
            <section class="hp-recruit-success">
                <div class="hp-recruit-success__icon">✓</div>
                <span>Bewerbung erfolgreich übermittelt</span>
                <h1>Danke, {{ $application->applicant_name }}.</h1>
                <p>Deine Bewerbung für <strong>„{{ $target }}“</strong> ist sicher im internen Bewerbungsbereich von {{ $hotelName }} angekommen.</p>
                <div class="hp-recruit-reference">
                    <span>Deine Referenz</span>
                    <strong>{{ $application->public_reference }}</strong>
                    <small>Bewahre diese Nummer für Rückfragen auf.</small>
                </div>
                <div class="hp-recruit-success__steps">
                    <div><b>1</b><span><strong>Wir prüfen deine Angaben</strong><small>Das Team liest jede Bewerbung persönlich.</small></span></div>
                    <div><b>2</b><span><strong>Wir melden uns</strong><small>Bei Interesse kontaktieren wir dich per E-Mail oder Discord.</small></span></div>
                    <div><b>3</b><span><strong>Keine Website-Freigabe</strong><small>Deine Bewerbung gibt keinen Zugang zu internen oder fertigen Seiten.</small></span></div>
                </div>
                <div class="hp-recruit-success__actions">
                    <a href="{{ route('launch.show') }}" class="hp-launch-button hp-launch-button--primary">Zur Gründungsseite</a>
                    <a href="{{ route('launch.recruitment.index') }}" class="hp-launch-button hp-launch-button--secondary">Weitere Positionen</a>
                </div>
            </section>
        </main>

        <footer class="hp-launch-footer hp-recruit-footer">
            <div class="hp-launch-footer__brand"><img src="{{ $primePublicLogo }}" alt="{{ $hotelName }}"><span><strong>{{ $hotelName }}</strong><small>Wir bauen auch das Team.</small></span></div>
            <p>© {{ now()->year }} {{ $hotelName }} — Alle Rechte vorbehalten.</p>
            <nav><a href="{{ route('impressum') }}">Impressum</a><a href="{{ route('privacy') }}">Datenschutz</a><a href="{{ route('rules.legacy') }}">Regeln</a></nav>
        </footer>
    </div>
</body>
</html>
