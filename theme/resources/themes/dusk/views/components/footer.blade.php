@php
    $footerUser = auth()->user();
    $canViewPrimeRelease = false;

    if ($footerUser) {
        try {
            $minHousekeepingRank = (int) setting('min_housekeeping_rank', 999999);

            if ($minHousekeepingRank <= 0) {
                foreach (['website_settings', 'Website_settings'] as $settingsTable) {
                    if (
                        \Illuminate\Support\Facades\Schema::hasTable($settingsTable)
                        && \Illuminate\Support\Facades\Schema::hasColumn($settingsTable, 'min_housekeeping_rank')
                    ) {
                        $minHousekeepingRank = (int) (\Illuminate\Support\Facades\DB::table($settingsTable)->value('min_housekeeping_rank') ?? 999999);
                        break;
                    }
                }
            }

            $canViewPrimeRelease = ((int) ($footerUser->rank ?? 0)) >= $minHousekeepingRank;
        } catch (\Throwable $exception) {
            $canViewPrimeRelease = false;
        }
    }

    $primeVersion = config('hubbo-prime.version', 'v40.1.0.7.2');
    $primeCodename = config('hubbo-prime.codename', 'Prime');
    $primeStatus = config('hubbo-prime.status', 'development');

    if ($canViewPrimeRelease) {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('website_versions')) {
                $releaseQuery = \Illuminate\Support\Facades\DB::table('website_versions')
                    ->where('version', $primeVersion);

                if (\Illuminate\Support\Facades\Schema::hasColumn('website_versions', 'is_public')) {
                    $releaseQuery->where('is_public', true);
                }

                $currentPrimeRelease = $releaseQuery->first();

                if ($currentPrimeRelease) {
                    $primeVersion = $currentPrimeRelease->version ?: $primeVersion;
                    $primeCodename = $currentPrimeRelease->codename ?: $primeCodename;
                    $primeStatus = $currentPrimeRelease->status ?: $primeStatus;
                }
            }
        } catch (\Throwable $exception) {
            // Für Mitarbeiter bleiben die Konfigurationswerte als stabiler Fallback sichtbar.
        }
    }

    $changelogUrl = \Illuminate\Support\Facades\Route::has('changelog.index')
        ? route('changelog.index')
        : url('/changelog');

    $primeStatusLabel = match ($primeStatus) {
        'stable' => 'Stabil veröffentlicht',
        'development' => 'In Entwicklung',
        'beta' => 'Beta-Version',
        'alpha' => 'Alpha-Version',
        default => ucfirst((string) $primeStatus),
    };
@endphp

<footer class="hp-footer-prime">
    <div class="hp-footer-prime__inner {{ $canViewPrimeRelease ? '' : 'is-public' }}">
        <div class="hp-footer-prime__brand">
            <img src="{{ setting('cms_logo') }}" alt="{{ setting('hotel_name', 'Habbo Hotel') }}">
            <div>
                <strong>{{ setting('hotel_name', 'Habbo Hotel') }}</strong>
                <span>Dreaming is so easy!</span>
            </div>
        </div>

        @if($canViewPrimeRelease)
            <a class="hp-footer-prime__release" href="{{ $changelogUrl }}" aria-label="Aktuellen Habbo-Prime-Changelog öffnen">
                <span class="hp-footer-prime__release-label"><i></i> Aktueller Stand</span>
                <span class="hp-footer-prime__release-main">
                    <strong>{{ $primeVersion }}</strong>
                    <em>{{ $primeCodename }}</em>
                </span>
                <small>{{ $primeStatusLabel }}</small>
            </a>
        @endif
    </div>

    <div class="hp-footer-prime__bottom">
        <span>&copy; {{ date('Y') }} {{ setting('hotel_name', 'Habbo Hotel') }} — Alle Rechte vorbehalten.</span>
        <nav aria-label="Rechtliches und Projektinformationen">
            <a href="{{ url('/impressum') }}">Impressum</a>
            <a href="{{ url('/privacy') }}">Datenschutz</a>
            <a href="{{ \Illuminate\Support\Facades\Route::has('help-center.rules.index') ? route('help-center.rules.index') : url('/help-center/rules') }}">Regeln</a>
            <a href="{{ $changelogUrl }}">Changelog</a>
        </nav>
    </div>
</footer>
