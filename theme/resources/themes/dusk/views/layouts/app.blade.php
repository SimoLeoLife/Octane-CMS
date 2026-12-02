<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php
        $primeSiteName = setting('hotel_name', config('app.name', 'Habbo Hotel'));
        $primePageTitle = trim($__env->yieldPushContent('title')) ?: $primeSiteName;
        $primeDescription = match (true) {
            request()->routeIs('article.*') => 'Neuigkeiten, Updates und Geschichten aus dem Habbo Hotel.',
            request()->routeIs('community.*', 'photos.*', 'staff.*', 'teams.*') => 'Entdecke Bewohner, Räume, Events und Neuigkeiten aus der Habbo-Community.',
            request()->routeIs('marketplace.*') => 'Entdecke echte Möbelauktionen und handle sicher mit Talern im Habbo-Marktplatz.',
            request()->routeIs('shop.*') => 'Pakete und Vorteile für deinen Aufenthalt im Habbo Hotel.',
            request()->routeIs('help-center.*', 'rules.*') => 'Hilfe, Antworten und Regeln für einen sicheren Aufenthalt im Habbo Hotel.',
            request()->routeIs('achievements.*', 'daily-rewards.*', 'quests.*') => 'Erfolge, tägliche Belohnungen und Quests im Habbo Hotel.',
            default => 'Habbo ist ein deutschsprachiges Retro-Hotel mit Community, Räumen, Events und gemeinsamen Erlebnissen.',
        };
        $primeCanonicalBase = rtrim((string) config('app.url', url('/')), '/');
        $primeRequestPath = request()->path();
        $primeCanonicalUrl = $primeCanonicalBase.($primeRequestPath === '/' ? '/' : '/'.ltrim($primeRequestPath, '/'));
        $primeLogo = (string) setting('cms_logo', 'assets/images/dusk/logo.png');
        $primeSocialImage = \Illuminate\Support\Str::startsWith($primeLogo, ['http://', 'https://'])
            ? $primeLogo
            : asset(ltrim($primeLogo, '/'));
        $primeNoIndex = request()->routeIs(
            'me.show',
            'settings.*',
            'marketplace.create',
            'marketplace.activity',
            'help-center.ticket.*',
            'forgot.password.*',
            'reset.password.*',
            'password.confirm',
            'two-factor.login'
        );
        $primeNeedsLegacyAssets = request()->routeIs(
            'photos.*',
            'teams.*',
            'values.*',
            'logo-generator.*',
            'draw-badge',
            'home.*',
            'forgot.password.*',
            'reset.password.*',
            'password.confirm',
            'verification.*'
        ) || request()->is('draw-badge', 'forgot-password', 'reset-password/*', 'email/verify*');
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $primeDescription }}">
    <meta name="robots" content="{{ $primeNoIndex ? 'noindex, nofollow' : 'index, follow' }}">
    <link rel="canonical" href="{{ $primeCanonicalUrl }}">
    <meta property="og:locale" content="de_DE">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $primeSiteName }}">
    <meta property="og:title" content="{{ $primePageTitle }}">
    <meta property="og:description" content="{{ $primeDescription }}">
    <meta property="og:url" content="{{ $primeCanonicalUrl }}">
    <meta property="og:image" content="{{ $primeSocialImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $primePageTitle }}">
    <meta name="twitter:description" content="{{ $primeDescription }}">
    <title>{{ $primePageTitle }}</title>
    @stack('meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css">
    @if($primeNeedsLegacyAssets)
        @vite(['resources/themes/dusk/css/app.css', 'resources/themes/dusk/js/app.js'], 'build')
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime.css') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-unity.css') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/horizon-notifications.css') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-identity.css') }}?v={{ config('hubbo-prime.asset_version', '38.6.0') }}">
    @if(request()->routeIs('community.friends.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-friends.css') }}?v={{ config('hubbo-prime.asset_version', '39.1.1.1') }}">
    @endif
    @if(request()->routeIs('community.rooms.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-rooms.css') }}?v={{ config('hubbo-prime.asset_version', '39.2.1') }}">
    @endif
    @if(request()->routeIs('help-center.ticket.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/horizon-tickets.css') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}">
    @endif
    @if(request()->routeIs('rules.*', 'help-center.rules.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-rules.css') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}">
    @endif
    @if(request()->routeIs('shop.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-commerce.css') }}?v={{ config('hubbo-prime.asset_version', '39.3.1') }}">
    @endif
    @if(request()->routeIs('achievements.*', 'daily-rewards.*', 'quests.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-origins.css') }}?v={{ config('hubbo-prime.asset_version', '39.4.2') }}">
    @endif

    @if(request()->routeIs('marketplace.*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-marketplace.css') }}?v={{ config('hubbo-prime.asset_version', '40.2.0') }}">
    @endif

    {{-- Shared public backdrop; the dedicated index stylesheet must follow it on the welcome route. --}}
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-background.css') }}?v={{ config('hubbo-prime.asset_version', '39.2.6.2') }}">
    @if(request()->routeIs('welcome'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-index.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.3.3') }}">
    @endif
    @if(request()->is('register', 'register/*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-register.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.5') }}">
    @endif
    @if(request()->routeIs('settings.*'))
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-home-settings.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.7.1') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-design-collection.css') }}?v=40.3.1.9.4">
    @endif
    @if(request()->routeIs('me.show'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-me-reset.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.7.1') }}">
    @endif
    @if(request()->routeIs('two-factor.login'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-two-factor.css') }}?v={{ config('hubbo-prime.asset_version', '40.3.0.2') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-design-system.css') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.7') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-seasonal.css') }}?v={{ config('hubbo-prime.asset_version', '40.3.1.0') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-public-contexts.css') }}?v=40.3.1.9.16">
    @if(request()->routeIs('welcome') || request()->is('register', 'register/*'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-entry-experience.css') }}?v=40.3.1.9.21">
    @endif
    @if(request()->routeIs('me.show'))
        <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-seasonal-offer-action.css') }}?v=40.3.1.9.9">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-prime-navigation-elevated.css') }}?v=40.3.1.9.7">

    <x-turnstile.scripts />
</head>
@php
    $navUser = auth()->user();
    $primePreference = null;
    $primeUnreadNotifications = 0;
    $primeBodyClasses = [];
    $primeAppearance = [];
    $primeAccessibility = [];
    $primeSeasonalState = ['available' => false, 'applied' => false, 'offer' => false, 'theme' => null];
    $primeCollectibleTheme = null;
    $primeCurrentArea = null;
    if ($navUser) {
        try {
            $primePreference = app(\App\Services\User\PrimeSettingsService::class)->preference($navUser);
            if (\Illuminate\Support\Facades\Schema::hasTable('website_user_prime_notifications')) {
                $primeUnreadNotifications = \App\Models\User\WebsiteUserPrimeNotification::where('user_id', $navUser->id)->whereNull('read_at')->count();
            }
            $primeAppearance = $primePreference->appearance ?? [];
            $primeAccessibility = $primePreference->accessibility ?? [];
            $primeSeasonalState = app(\App\Services\User\SeasonalDesignService::class)->state($primePreference);
            $primeCollectibleTheme = app(\App\Services\User\CollectibleDesignService::class)->active($navUser);
            if (($primeAppearance['font_size'] ?? 'normal') === 'large') $primeBodyClasses[] = 'hp-id-font-large';
            if (($primeAppearance['font_size'] ?? 'normal') === 'small') $primeBodyClasses[] = 'hp-id-font-small';
            if (($primeAppearance['contrast'] ?? 'normal') === 'high') $primeBodyClasses[] = 'hp-id-high-contrast';
            if (($primeAppearance['density'] ?? 'comfortable') === 'compact') $primeBodyClasses[] = 'hp-density-compact';
            if (($primeAppearance['density'] ?? 'comfortable') === 'spacious') $primeBodyClasses[] = 'hp-density-spacious';
            if (! ($primeAppearance['background_effects'] ?? true)) $primeBodyClasses[] = 'hp-id-background-effects-off';
            if ($primeAccessibility['strong_focus'] ?? false) $primeBodyClasses[] = 'hp-id-strong-focus';
            if ($primeAccessibility['underline_links'] ?? false) $primeBodyClasses[] = 'hp-id-underline-links';
            if ($primeAccessibility['reduced_motion'] ?? false) $primeBodyClasses[] = 'hp-id-reduced-motion';
            if ($primeAccessibility['color_independent_status'] ?? false) $primeBodyClasses[] = 'hp-id-color-status';
            if ($primeAccessibility['simplified_ui'] ?? false) $primeBodyClasses[] = 'hp-id-simplified';
            if ($primeAccessibility['screenreader_labels'] ?? true) $primeBodyClasses[] = 'hp-id-screenreader-labels';

            $primeCurrentArea = match (true) {
                request()->routeIs('me.show') => 'dashboard',
                request()->routeIs('community.friends.*') => 'friends',
                request()->routeIs('community.rooms.*') => 'rooms',
                request()->routeIs('community.events.*') => 'events',
                request()->routeIs('community.index') => 'community',
                request()->routeIs('article.*') => 'news',
                request()->routeIs('leaderboard.*') => 'leaderboard',
                request()->routeIs('achievements.*') => 'achievements',
                request()->routeIs('daily-rewards.*') => 'daily-rewards',
                request()->routeIs('quests.*') => 'quests',
                request()->routeIs('shop.*') => 'shop',
                request()->routeIs('marketplace.*') => 'marketplace',
                request()->routeIs('help-center.*') => 'help',
                request()->routeIs('settings.*') => 'settings',
                default => null,
            };
        } catch (\Throwable $e) {
            $primePreference = null;
            $primeSeasonalState = ['available' => false, 'applied' => false, 'offer' => false, 'theme' => null];
        }
    }

    // Guests use the scheduled public season; residents keep their saved opt-in.
    if (! $navUser) {
        try {
            $primeSeasonalTheme = app(\App\Services\User\SeasonalDesignService::class)->activeTheme();
        } catch (\Throwable $e) {
            $primeSeasonalTheme = null;
        }
    }

    $primeAccent = (string) config('hubbo-prime.design_system.default_accent', '#8edb32');
    try {
        $guestAccent = (string) setting('prime_accent_color', $primeAccent);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $guestAccent)) {
            $primeAccent = mb_strtolower($guestAccent);
        }
        $savedAccent = (string) (($primePreference->appearance ?? [])['accent_color'] ?? '');
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $savedAccent)) {
            $primeAccent = mb_strtolower($savedAccent);
        }
    } catch (\Throwable $e) {}

    $primeSeasonalTheme = ($primeSeasonalState['applied'] ?? false)
        ? ($primeSeasonalState['theme'] ?? null)
        : $primeCollectibleTheme;
    if ($primeSeasonalTheme && preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($primeSeasonalTheme['accent'] ?? ''))) {
        $primeAccent = mb_strtolower((string) $primeSeasonalTheme['accent']);
    }

    $primeHexToRgb = static function (string $hex): array {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    };
    $primeMix = static function (array $rgb, array $target, float $weight): string {
        $channels = [];
        foreach ([0, 1, 2] as $index) {
            $channels[$index] = max(0, min(255, (int) round($rgb[$index] + (($target[$index] - $rgb[$index]) * $weight))));
        }
        return sprintf('#%02x%02x%02x', $channels[0], $channels[1], $channels[2]);
    };
    $primeAccentRgb = $primeHexToRgb($primeAccent);
    $primeAccentHover = $primeMix($primeAccentRgb, [255, 255, 255], .16);
    $primeAccentStrong = $primeMix($primeAccentRgb, [0, 0, 0], .25);
    $primeAccentText = ((($primeAccentRgb[0] * 299) + ($primeAccentRgb[1] * 587) + ($primeAccentRgb[2] * 114)) / 1000) > 150 ? '#071005' : '#ffffff';
    $primeStyleVars = sprintf(
        '--prime-accent:%s;--prime-accent-rgb:%d,%d,%d;--prime-accent-hover:%s;--prime-accent-strong:%s;--prime-accent-text:%s;--hp-green:%s;--hp-green-2:%s;--hps-green:%s;--hps-green-bright:%s;',
        $primeAccent,
        $primeAccentRgb[0],
        $primeAccentRgb[1],
        $primeAccentRgb[2],
        $primeAccentHover,
        $primeAccentStrong,
        $primeAccentText,
        $primeAccent,
        $primeAccentHover,
        $primeAccent,
        $primeAccentHover,
    );
    $primeHeaderLogo = (string) setting('cms_logo', '/assets/images/dusk/logo.png');
    $primeSeasonalClass = '';
    if ($primeSeasonalTheme) {
        $secondaryRgb = $primeHexToRgb((string) $primeSeasonalTheme['secondary']);
        $primeStyleVars .= sprintf(
            '--prime-accent-hover:%s;--prime-accent-strong:%s;--prime-accent-text:%s;--hp-green-2:%s;--hps-green-bright:%s;--prime-seasonal-secondary:%s;--prime-seasonal-secondary-rgb:%d,%d,%d;--prime-seasonal-surface:%s;--prime-seasonal-surface-raised:%s;--prime-seasonal-surface-deep:%s;--hp-global-bg-image:url("%s");',
            $primeSeasonalTheme['accent_hover'],
            $primeSeasonalTheme['accent_strong'],
            $primeSeasonalTheme['accent_text'],
            $primeSeasonalTheme['accent_hover'],
            $primeSeasonalTheme['accent_hover'],
            $primeSeasonalTheme['secondary'],
            $secondaryRgb[0],
            $secondaryRgb[1],
            $secondaryRgb[2],
            $primeSeasonalTheme['surface'],
            $primeSeasonalTheme['surface_raised'],
            $primeSeasonalTheme['surface_deep'],
            asset($primeSeasonalTheme['background']),
        );
        $primeHeaderLogo = asset($primeSeasonalTheme['logo']) . '?v=' . config('hubbo-prime.asset_version');
        $primeSeasonalClass = 'hp-seasonal-theme hp-seasonal-theme--' . ($primeSeasonalTheme['key'] ?? 'default');
    }
@endphp
<body style="{{ $primeStyleVars }}" data-prime-accent="{{ $primeAccent }}" @if($primeSeasonalTheme) data-seasonal-theme="{{ $primeSeasonalTheme['key'] ?? '' }}" @endif class="hubbo-prime-body {{ $primeSeasonalClass }} {{ request()->routeIs('welcome') ? 'hp-index-context' : '' }} {{ request()->is('register', 'register/*') ? 'hp-register-context' : '' }} {{ request()->routeIs('two-factor.login') ? 'hp-two-factor-context' : '' }} {{ request()->routeIs('me.show') ? 'hp-home-context' : '' }} {{ request()->routeIs('settings.*') ? 'hp-settings-context' : '' }} {{ request()->routeIs('help-center.*') ? 'hp-help-context' : '' }} {{ request()->routeIs('community.rooms.*') ? 'hp-frontier-rooms-context' : '' }} {{ request()->routeIs('achievements.*', 'daily-rewards.*', 'quests.*') ? 'hp-origins-context' : '' }} {{ request()->routeIs('marketplace.*') ? 'hp-marketplace-context' : '' }} {{ implode(' ', $primeBodyClasses ?? []) }}" @auth data-ticket-notifications-url="{{ route('help-center.ticket.notifications') }}" data-prime-automation-pulse="{{ route('settings.automations.pulse') }}" data-prime-remember-last-area="{{ ($primeAppearance['remember_last_area'] ?? true) ? '1' : '0' }}" @if($primeCurrentArea) data-prime-current-area="{{ $primeCurrentArea }}" @endif @endauth>
    <div class="hp-prime-global-bg" aria-hidden="true">
        <span class="hp-prime-global-bg__glow hp-prime-global-bg__glow--left"></span>
        <span class="hp-prime-global-bg__glow hp-prime-global-bg__glow--right"></span>
    </div>

    @if(($primeSeasonalTheme['key'] ?? null) === 'prime_opening')
        <div class="hp-prime-opening-fx" aria-hidden="true">
            <span class="hp-prime-opening-fx__beam hp-prime-opening-fx__beam--left"></span>
            <span class="hp-prime-opening-fx__beam hp-prime-opening-fx__beam--center"></span>
            <span class="hp-prime-opening-fx__beam hp-prime-opening-fx__beam--right"></span>
            <span class="hp-prime-opening-fx__sparkles"></span>
            <span class="hp-prime-opening-fx__flare"></span>
        </div>
    @endif

    @if(($primeSeasonalTheme['key'] ?? null) === 'pride')
        <div class="hp-pride-fx" aria-hidden="true">
            <span class="hp-pride-fx__beam hp-pride-fx__beam--left"></span>
            <span class="hp-pride-fx__beam hp-pride-fx__beam--center"></span>
            <span class="hp-pride-fx__beam hp-pride-fx__beam--right"></span>
            <span class="hp-pride-fx__confetti"></span>
            <span class="hp-pride-fx__aurora"></span>
        </div>
    @endif

    @if(($primeSeasonalTheme['key'] ?? null) === 'hubbo_festival')
        <div class="hp-festival-fx" aria-hidden="true">
            <span class="hp-festival-fx__beam hp-festival-fx__beam--left"></span>
            <span class="hp-festival-fx__beam hp-festival-fx__beam--center"></span>
            <span class="hp-festival-fx__beam hp-festival-fx__beam--right"></span>
            <span class="hp-festival-fx__shimmer"></span>
        </div>
    @endif

    @if(($primeSeasonalTheme['key'] ?? null) === 'neon_nights')
        <div class="hp-neon-fx" aria-hidden="true">
            <span class="hp-neon-fx__glow hp-neon-fx__glow--left"></span>
            <span class="hp-neon-fx__glow hp-neon-fx__glow--right"></span>
            <span class="hp-neon-fx__rain"></span>
        </div>
    @endif

    @php
        $communityActive = request()->routeIs(
            'community.index',
            'community.events.*',
            'community.friends.*',
            'community.rooms.*',
            'photos.*',
            'staff.*',
            'teams.*',
            'staff-applications.*',
            'team-applications.*',
            'applications.*'
        );

        $extrasActive = request()->routeIs(
            'marketplace.*',
            'achievements.*',
            'daily-rewards.*',
            'quests.*'
        );

        $hasOpenApplications = false;
        try {
            if (
                \Illuminate\Support\Facades\Route::has('applications.index')
                && class_exists(\App\Models\Community\Staff\WebsiteOpenPosition::class)
            ) {
                $hasOpenApplications = \App\Models\Community\Staff\WebsiteOpenPosition::query()
                    ->where(function ($query) {
                        $query->where(function ($rankQuery) {
                            $rankQuery->where('position_kind', 'rank')
                                ->whereNotNull('permission_id')
                                ->whereHas('permission');
                        })->orWhere(function ($teamQuery) {
                            $teamQuery->where('position_kind', 'team')
                                ->whereNotNull('team_id')
                                ->whereHas('team');
                        });
                    })
                    ->where(function ($query) {
                        $query->whereNull('apply_from')->orWhere('apply_from', '<=', now());
                    })
                    ->where(function ($query) {
                        $query->whereNull('apply_to')->orWhere('apply_to', '>', now());
                    })
                    ->exists();
            }
        } catch (\Throwable $e) {
            $hasOpenApplications = false;
        }

        $canAccessHousekeeping = false;
        $navRankName = 'Bewohner';
        $housekeepingUrl = setting('housekeeping_url', url('/housekeeping'));

        if ($navUser) {
            try {
                $navRankName = trim((string) ($navUser->permission?->rank_name ?? '')) ?: 'Bewohner';
            } catch (\Throwable $e) {
                $navRankName = 'Bewohner';
            }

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

                $canAccessHousekeeping = ((int) ($navUser->rank ?? 0)) >= $minHousekeepingRank;
            } catch (\Throwable $e) {
                $canAccessHousekeeping = false;
            }
        }

        $onlineUsers = 0;
        try {
            if (
                \Illuminate\Support\Facades\Schema::hasTable('users')
                && \Illuminate\Support\Facades\Schema::hasColumn('users', 'online')
            ) {
                $onlineUsers = (int) \Illuminate\Support\Facades\DB::table('users')->where('online', '1')->count();
            }
        } catch (\Throwable $e) {
            $onlineUsers = 0;
        }

        $ticketNotification = [
            'count' => 0,
            'staff_count' => 0,
            'user_count' => 0,
            'title' => '',
            'message' => '',
            'url' => route('help-center.index'),
        ];

        if ($navUser) {
            try {
                $ticketNotification = app(\App\Services\Help\TicketNotificationService::class)->snapshot($navUser);
            } catch (\Throwable $e) {
                // Die globale Navigation bleibt auch ohne Notification-Schema nutzbar.
            }
        }
    @endphp

    <div id="app" class="hubbo-site-shell">
        <x-messages.flash-messages />

        <header class="hp-navbar" data-hp-navbar>
            <div class="hp-container hp-navbar__inner">
                <a href="{{ url('/') }}" class="hp-navbar__brand" aria-label="{{ setting('hotel_name', 'Habbo Hotel') }} Startseite">
                    <img src="{{ $primeHeaderLogo }}" alt="{{ setting('hotel_name', 'Habbo Hotel') }}">
                </a>

                <nav class="hp-navbar__links" aria-label="Hauptnavigation">
                    <a class="hp-nav-link {{ request()->routeIs('welcome', 'me.show') ? 'is-active' : '' }}" href="{{ url('/') }}">
                        <span class="hp-nav-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 3 2.5 11h2.7v9h5.1v-5.6h3.4V20h5.1v-9h2.7L12 3Z"/></svg>
                        </span>
                        <span>Startseite</span>
                    </a>

                    <a class="hp-nav-link {{ request()->routeIs('article.*') ? 'is-active' : '' }}" href="{{ route('article.index') }}">
                        <span class="hp-nav-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 3h16a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm2 4v3h5V7H6Zm0 6v2h12v-2H6Zm0 4v2h9v-2H6Zm8-10v3h4V7h-4Z"/></svg>
                        </span>
                        <span>News</span>
                    </a>

                    <div class="hp-nav-dropdown {{ $communityActive ? 'is-active' : '' }}" data-hp-dropdown>
                        <button class="hp-nav-link {{ $communityActive ? 'is-active' : '' }}" type="button" data-hp-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                            <span class="hp-nav-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0H4Zm14-9a3 3 0 1 0 0-6v6Zm2.2 2.2A5.8 5.8 0 0 1 24 20h-3.1a9.8 9.8 0 0 0-2.2-4.9c.5-.4 1-.7 1.5-.9Z"/></svg>
                            </span>
                            <span>Community</span>
                            <svg class="hp-nav-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 9 5 5 5-5H7Z"/></svg>
                        </button>

                        <div class="hp-nav-dropdown__panel" role="menu">
                            <a href="{{ route('community.index') }}" role="menuitem"><i>⌂</i><span><strong>Community-Übersicht</strong><small>Alles an einem Ort</small></span></a>
                            <a href="{{ route('community.rooms.index') }}" role="menuitem"><i>▦</i><span><strong>Räume entdecken</strong><small>Öffentlicher Hotel-Navigator</small></span></a>
                            <a href="{{ route('community.events.index') }}" role="menuitem"><i>◷</i><span><strong>Eventplan</strong><small>Termine und Highlights</small></span></a>
                            <a href="{{ route('photos.index') }}" role="menuitem"><i>▧</i><span><strong>Fotos</strong><small>Momente aus dem Hotel</small></span></a>
                            <a href="{{ route('staff.index') }}" role="menuitem"><i>♟</i><span><strong>Unser Team</strong><small>Menschen hinter Habbo</small></span></a>
                            @if($hasOpenApplications)
                                <a href="{{ route('applications.index') }}" role="menuitem"><i>✦</i><span><strong>Bewerbungen</strong><small>Offene Stellen im Team</small></span></a>
                            @endif
                        </div>
                    </div>

                    <a class="hp-nav-link {{ request()->routeIs('leaderboard.*') ? 'is-active' : '' }}" href="{{ route('leaderboard.index') }}">
                        <span class="hp-nav-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M8 3h8v3h4v3a5 5 0 0 1-5 5h-.2A5 5 0 0 1 13 15.8V19h4v2H7v-2h4v-3.2A5 5 0 0 1 9.2 14H9a5 5 0 0 1-5-5V6h4V3Zm0 5H6v1a3 3 0 0 0 2.5 3V8Zm8 0v4A3 3 0 0 0 18 9V8h-2Z"/></svg>
                        </span>
                        <span>Ranglisten</span>
                    </a>

                    <a class="hp-nav-link {{ request()->routeIs('shop.*') ? 'is-active' : '' }}" href="{{ route('shop.index') }}">
                        <span class="hp-nav-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 4h2l1.1 3H21l-2 8H9l-.7-2H18l.5-2H7.8L5.5 6H4V4Zm5 13a2 2 0 1 1 0 4 2 2 0 0 1 0-4Zm8 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4Z"/></svg>
                        </span>
                        <span>Shop</span>
                    </a>

                    <div class="hp-nav-dropdown {{ $extrasActive ? 'is-active' : '' }}" data-hp-dropdown>
                        <button class="hp-nav-link {{ $extrasActive ? 'is-active' : '' }}" type="button" data-hp-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                            <span class="hp-nav-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="m12 2 2.3 4.8 5.2.7-3.8 3.7.9 5.3-4.6-2.5-4.6 2.5.9-5.3-3.8-3.7 5.2-.7L12 2Zm0 5.3-1.1 2.2-2.4.3 1.7 1.7-.4 2.4 2.2-1.2 2.2 1.2-.4-2.4 1.7-1.7-2.4-.3L12 7.3ZM5 18h14v3H5v-3Z"/></svg>
                            </span>
                            <span>Extras</span>
                            <svg class="hp-nav-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 9 5 5 5-5H7Z"/></svg>
                        </button>

                        <div class="hp-nav-dropdown__panel" role="menu">
                            <a class="{{ request()->routeIs('marketplace.*') ? 'is-active' : '' }}" href="{{ route('marketplace.index') }}" role="menuitem">
                                <i>▤</i>
                                <span><strong>Marktplatz</strong><small>Möbel handeln und Auktionen</small></span>
                            </a>
                            <a class="{{ request()->routeIs('achievements.*') ? 'is-active' : '' }}" href="{{ route('achievements.index') }}" role="menuitem">
                                <i>✦</i>
                                <span><strong>Erfolge</strong><small>Meilensteine und Fortschritt</small></span>
                            </a>
                            <a class="{{ request()->routeIs('daily-rewards.*') ? 'is-active' : '' }}" href="{{ route('daily-rewards.index') }}" role="menuitem">
                                <i>◷</i>
                                <span><strong>Daily Rewards</strong><small>Tägliche Serie und Bonus</small></span>
                            </a>
                            <a class="{{ request()->routeIs('quests.*') ? 'is-active' : '' }}" href="{{ route('quests.index') }}" role="menuitem">
                                <i>◆</i>
                                <span><strong>Quests</strong><small>Tägliche und wöchentliche Aufgaben</small></span>
                            </a>
                        </div>
                    </div>

                    <a class="hp-nav-link hp-nav-link--help {{ request()->routeIs('help-center.*') ? 'is-active' : '' }}" href="{{ route('help-center.index') }}">
                        <span class="hp-nav-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 16.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Zm1.3-3.1v.7h-2.5v-1.2c0-1.5.8-2.3 2-3.2.9-.7 1.4-1.1 1.4-2 0-1-.8-1.7-2-1.7-1.2 0-2 .7-2.5 1.8L7.5 8.3A5 5 0 0 1 12.3 5c2.8 0 4.6 1.7 4.6 4.2 0 2-1.1 3.1-2.4 4.1-.8.6-1.2 1-1.2 1.8Z"/></svg>
                        </span>
                        <span>Hilfe</span>
                        @auth
                            <span class="hp-ticket-nav-badge {{ ($ticketNotification['count'] ?? 0) > 0 ? 'is-visible' : '' }}" data-ticket-notification-badge aria-label="{{ $ticketNotification['count'] ?? 0 }} neue Ticket-Aktivitäten">{{ $ticketNotification['count'] ?? 0 }}</span>
                        @endauth
                    </a>
                </nav>

                <div class="hp-navbar__actions">
                    <a class="hp-action hp-action--discord" href="{{ setting('discord_invitation_link', '#') }}" target="_blank" rel="noopener" title="Discord" aria-label="Discord öffnen">
                        <span class="hp-action__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M19.5 5.3A16 16 0 0 0 15.7 4l-.5 1.1a14 14 0 0 0-6.4 0L8.3 4a16 16 0 0 0-3.8 1.3C2.1 8.9 1.5 12.4 1.8 15.9a15 15 0 0 0 4.7 2.4l1.1-1.6-1.7-.8.4-.3c3.6 1.7 7.5 1.7 11.1 0l.5.3-1.8.8 1.2 1.6a15 15 0 0 0 4.7-2.4c.4-4.1-.7-7.6-2.5-10.6ZM8.7 14.1c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Zm6.6 0c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Z"/></svg>
                        </span>
                        <span>Discord</span>
                    </a>

                    <span class="hp-action hp-action--live" title="{{ $onlineUsers }} Bewohner online">
                        <i></i><span class="hp-live-text"><strong>{{ $onlineUsers }}</strong> online</span>
                    </span>

                    @guest
                        @if(request()->routeIs('two-factor.login'))
                            <span class="hp-action hp-action--challenge">
                                <span class="hp-action__icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M12 2 20 5v6c0 5.2-3.2 9.2-8 11-4.8-1.8-8-5.8-8-11V5l8-3Zm-1 6v5h2V8h-2Zm0 7v2h2v-2h-2Z"/></svg>
                                </span>
                                Sicherheitsprüfung
                            </span>
                        @else
                            <a class="hp-action hp-action--login" href="{{ route('login') }}">Login</a>
                            <a class="hp-action hp-action--register" href="{{ route('register') }}">Registrieren</a>
                        @endif
                    @else
                        <a class="hp-action hp-action--staff" href="{{ url('/game/nitro') }}">Hotel betreten</a>

                        <div class="hp-account-menu" data-hp-account-menu>
                            <button class="hp-action hp-account-trigger" type="button" data-hp-account-toggle aria-haspopup="true" aria-expanded="false">
                                <span class="hp-account-avatar hp-account-avatar--nav" aria-hidden="true">
                                    <img src="{{ setting('avatar_imager') }}/{{ $navUser->look }}&direction=2&head_direction=2&gesture=sml" alt="">
                                </span>
                                <span class="hp-account-name">{{ $navUser->username }}</span>
                                <svg class="hp-nav-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 9 5 5 5-5H7Z"/></svg>
                            </button>

                            <div class="hp-account-panel" role="menu">
                                <div class="hp-account-panel__profile">
                                    <span class="hp-account-avatar hp-account-avatar--panel" aria-hidden="true">
                                        <img src="{{ setting('avatar_imager') }}/{{ $navUser->look }}&direction=2&head_direction=2&gesture=sml" alt="">
                                    </span>
                                    <span class="hp-account-panel__identity">
                                        <small>Angemeldet als</small>
                                        <strong>{{ $navUser->username }}</strong>
                                        <em>{{ $navRankName }}</em>
                                    </span>
                                    <span class="hp-account-panel__status" title="Online"></span>
                                </div>

                                <div class="hp-account-panel__links">
                                    <a class="hp-account-item" href="{{ route('community.friends.index') }}" role="menuitem">
                                        <span class="hp-account-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2.5 20c.4-4 2.4-6 5.5-6s5.1 2 5.5 6M13.5 15c3.2-.5 5.4 1.2 6 5"/></svg></span>
                                        <span><strong>Freunde & Anfragen</strong><small>Kontakte im Nexus verwalten</small></span>
                                        <i>›</i>
                                    </a>
                                    <a class="hp-account-item" href="{{ route('profile.show', $navUser->username) }}" role="menuitem">
                                        <span class="hp-account-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 3h16v18H4V3Zm3 3v5h5V6H7Zm7 1v2h3V7h-3Zm0 4v2h3v-2h-3Zm-7 3v4h10v-4H7Z"/></svg></span>
                                        <span><strong>Mein Profil</strong><small>Öffentliche Seite ansehen</small></span>
                                        <i>›</i>
                                    </a>
                                    <a class="hp-account-item" href="{{ route('settings.index') }}" role="menuitem">
                                        <span class="hp-account-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M19.4 13a7.7 7.7 0 0 0 0-2l2.1-1.6-2-3.4-2.5 1a8 8 0 0 0-1.7-1L15 3h-4l-.4 3a8 8 0 0 0-1.7 1L6.5 6l-2 3.4L6.6 11a7.7 7.7 0 0 0 0 2l-2.1 1.6 2 3.4 2.5-1a8 8 0 0 0 1.7 1l.4 3h4l.4-3a8 8 0 0 0 1.7-1l2.5 1 2-3.4L19.4 13ZM13 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7Z"/></svg></span>
                                        <span><strong>Einstellungen</strong><small>Konto und Sicherheit</small></span>
                                        @if(($primeUnreadNotifications ?? 0) > 0)<b>{{ $primeUnreadNotifications }}</b>@else<i>›</i>@endif
                                    </a>

                                    @if($canAccessHousekeeping)
                                        <a class="hp-account-item hp-account-item--housekeeping" href="{{ $housekeepingUrl }}" target="_blank" rel="noopener" role="menuitem">
                                            <span class="hp-account-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m14.7 6.3 3-3a5 5 0 0 0-6 6L3.4 17.6a2.1 2.1 0 0 0 3 3l8.3-8.3a5 5 0 0 0 6-6l-3 3-3-3Z"/></svg></span>
                                            <span><strong>Housekeeping</strong><small>Interne Verwaltung öffnen</small></span>
                                            <b>Intern</b>
                                        </a>
                                    @endif
                                </div>

                                <form class="hp-account-panel__logout" action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit">
                                        <span class="hp-account-item__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M10 4H4v16h6v-2H6V6h4V4Zm5.6 3.6L14.2 9l2 2H9v2h7.2l-2 2 1.4 1.4L20 12l-4.4-4.4Z"/></svg></span>
                                        <span><strong>Ausloggen</strong><small>Sitzung sicher beenden</small></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endguest
                </div>

                <button class="hp-mobile-toggle" type="button" data-hp-mobile-toggle aria-label="Menü öffnen" aria-expanded="false">☰</button>
            </div>

            <div class="hp-mobile-menu" data-hp-mobile-menu>
                <div class="hp-mobile-menu__group">
                    <span class="hp-mobile-menu__label">Navigation</span>
                    <a href="{{ url('/') }}">Startseite</a>
                    <a href="{{ route('article.index') }}">News</a>
                    <a href="{{ route('community.index') }}">Community-Übersicht</a>
                    <a href="{{ route('community.rooms.index') }}">Räume entdecken</a>
                    @auth<a href="{{ route('community.friends.index') }}">Freunde & Anfragen</a>@endauth
                    <a href="{{ route('community.events.index') }}">Eventplan</a>
                    <a href="{{ route('photos.index') }}">Community-Fotos</a>
                    <a href="{{ route('staff.index') }}">Unser Team</a>
                    @if($hasOpenApplications)
                        <a href="{{ route('applications.index') }}">Bewerbungen</a>
                    @endif
                    <a href="{{ route('leaderboard.index') }}">Ranglisten</a>
                    <a href="{{ route('shop.index') }}">Shop</a>
                    <a class="hp-mobile-help-link" href="{{ route('help-center.index') }}">Hilfezentrum @auth <span class="hp-ticket-mobile-badge {{ ($ticketNotification['count'] ?? 0) > 0 ? 'is-visible' : '' }}" data-ticket-notification-badge>{{ $ticketNotification['count'] ?? 0 }}</span> @endauth</a>
                </div>

                <div class="hp-mobile-menu__group">
                    <span class="hp-mobile-menu__label">Extras</span>
                    <a href="{{ route('marketplace.index') }}">Marktplatz</a>
                    <a href="{{ route('achievements.index') }}">Erfolge</a>
                    <a href="{{ route('daily-rewards.index') }}">Daily Rewards</a>
                    <a href="{{ route('quests.index') }}">Quests</a>
                </div>

                <div class="hp-mobile-menu__group">
                    <span class="hp-mobile-menu__label">Konto & Hotel</span>
                    <a href="{{ setting('discord_invitation_link', '#') }}" target="_blank" rel="noopener">Discord</a>
                    @guest
                        @if(request()->routeIs('two-factor.login'))
                            <a href="{{ url('/') }}">Anmeldung abbrechen</a>
                        @else
                            <a href="{{ route('login') }}">Login</a>
                            <a href="{{ route('register') }}">Registrieren</a>
                        @endif
                    @else
                        @if($canAccessHousekeeping)
                            <a href="{{ $housekeepingUrl }}" target="_blank" rel="noopener">Housekeeping</a>
                        @endif
                        <a href="{{ route('me.show') }}">Meine Übersicht</a>
                        <a href="{{ route('profile.show', $navUser->username) }}">Mein Profil</a>
                        <a href="{{ route('settings.index') }}">Einstellungen</a>
                        <a href="{{ url('/game/nitro') }}">Hotel betreten</a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit">Ausloggen</button>
                        </form>
                    @endguest
                </div>
            </div>
        </header>

        <main class="hp-page">
            {{ $slot }}
        </main>
    </div>

    <x-footer />

    <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@4.0/dist/fancybox.umd.js"></script>
    <script src="{{ asset('assets/js/hubbo-prime.js') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}"></script>
    <script src="{{ asset('assets/js/hubbo-unity.js') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}"></script>
    <script src="{{ asset('assets/js/hubbo-prime-appearance.js') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.8') }}" defer></script>
    @auth
        <script src="{{ asset('assets/js/horizon-notifications.js') }}?v={{ config('hubbo-prime.asset_version', '38.8.2') }}"></script>
    @endauth
    @stack('javascript')
    @stack('scripts')

    @auth
        <script src="{{ asset('assets/js/prime-automation-pulse.js') }}?v={{ config('hubbo-prime.asset_version', '38.6.0') }}" defer></script>
    @endauth
    @if(request()->routeIs('settings.*'))
        <script src="{{ asset('assets/js/hubbo-identity.js') }}?v={{ config('hubbo-prime.asset_version', '38.6.0') }}" defer></script>
    @endif
    @if(request()->routeIs('me.show', 'settings.*'))
        <script src="{{ asset('assets/js/hubbo-prime-home-settings.js') }}?v={{ config('hubbo-prime.asset_version', '40.1.0.6') }}" defer></script>
    @endif

</body>
</html>
