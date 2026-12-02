@php
    /* Shared visual context for pages that intentionally do not use x-app-layout. */
    $primePublicUser = auth()->user();
    $primePublicPreference = null;
    $primePublicAppearance = [];
    $primePublicSeasonalTheme = null;
    $primePublicAccent = (string) config('hubbo-prime.design_system.default_accent', '#8edb32');

    try {
        $primePublicAccentSetting = (string) setting('prime_accent_color', $primePublicAccent);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $primePublicAccentSetting)) {
            $primePublicAccent = mb_strtolower($primePublicAccentSetting);
        }

        if ($primePublicUser) {
            $primePublicPreference = app(\App\Services\User\PrimeSettingsService::class)->preference($primePublicUser);
            $primePublicAppearance = (array) ($primePublicPreference->appearance ?? []);
            $primePublicSeasonalState = app(\App\Services\User\SeasonalDesignService::class)->state($primePublicPreference);
            $primePublicSeasonalTheme = ($primePublicSeasonalState['applied'] ?? false)
                ? ($primePublicSeasonalState['theme'] ?? null)
                : app(\App\Services\User\CollectibleDesignService::class)->active($primePublicUser);

            $savedAccent = (string) ($primePublicAppearance['accent_color'] ?? '');
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $savedAccent)) {
                $primePublicAccent = mb_strtolower($savedAccent);
            }
        } else {
            // Public pages use the currently scheduled site season; signed-in residents keep their opt-in.
            $primePublicSeasonalTheme = app(\App\Services\User\SeasonalDesignService::class)->activeTheme();
        }
    } catch (\Throwable $exception) {
        $primePublicSeasonalTheme = null;
    }

    $primePublicHexToRgb = static function (string $hex): array {
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            $hex = '#8edb32';
        }

        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    };
    $primePublicMix = static function (array $rgb, array $target, float $weight): string {
        $channels = [];
        foreach ([0, 1, 2] as $index) {
            $channels[$index] = max(0, min(255, (int) round($rgb[$index] + (($target[$index] - $rgb[$index]) * $weight))));
        }

        return sprintf('#%02x%02x%02x', $channels[0], $channels[1], $channels[2]);
    };

    $primePublicAccentRgb = $primePublicHexToRgb($primePublicAccent);
    $primePublicHover = $primePublicMix($primePublicAccentRgb, [255, 255, 255], .16);
    $primePublicStrong = $primePublicMix($primePublicAccentRgb, [0, 0, 0], .25);
    $primePublicAccentText = ((($primePublicAccentRgb[0] * 299) + ($primePublicAccentRgb[1] * 587) + ($primePublicAccentRgb[2] * 114)) / 1000) > 150 ? '#071005' : '#ffffff';
    $primePublicStyleVars = sprintf(
        '--prime-accent:%s;--prime-accent-rgb:%d,%d,%d;--prime-accent-hover:%s;--prime-accent-strong:%s;--prime-accent-text:%s;--hp-green:%s;--hp-green-2:%s;--hps-green:%s;--hps-green-bright:%s;--hp-global-bg-image:url("%s");',
        $primePublicAccent,
        $primePublicAccentRgb[0],
        $primePublicAccentRgb[1],
        $primePublicAccentRgb[2],
        $primePublicHover,
        $primePublicStrong,
        $primePublicAccentText,
        $primePublicAccent,
        $primePublicHover,
        $primePublicAccent,
        $primePublicHover,
        asset('assets/images/dusk/background_image.png'),
    );
    $primePublicSeasonalClass = '';
    $primePublicLogo = (string) setting('cms_logo', 'assets/images/dusk/logo.png');

    if ($primePublicSeasonalTheme) {
        $themeAccent = (string) ($primePublicSeasonalTheme['accent'] ?? $primePublicAccent);
        $themeAccentRgb = $primePublicHexToRgb($themeAccent);
        $themeSecondary = (string) ($primePublicSeasonalTheme['secondary'] ?? '#e7b94e');
        $themeSecondaryRgb = $primePublicHexToRgb($themeSecondary);
        $themeKey = (string) ($primePublicSeasonalTheme['key'] ?? 'default');

        $primePublicStyleVars = sprintf(
            '--prime-accent:%s;--prime-accent-rgb:%d,%d,%d;--prime-accent-hover:%s;--prime-accent-strong:%s;--prime-accent-text:%s;--hp-green:%s;--hp-green-2:%s;--hps-green:%s;--hps-green-bright:%s;--prime-seasonal-secondary:%s;--prime-seasonal-secondary-rgb:%d,%d,%d;--prime-seasonal-surface:%s;--prime-seasonal-surface-raised:%s;--prime-seasonal-surface-deep:%s;--hp-global-bg-image:url("%s");',
            $themeAccent,
            $themeAccentRgb[0],
            $themeAccentRgb[1],
            $themeAccentRgb[2],
            (string) ($primePublicSeasonalTheme['accent_hover'] ?? $primePublicHover),
            (string) ($primePublicSeasonalTheme['accent_strong'] ?? $primePublicStrong),
            (string) ($primePublicSeasonalTheme['accent_text'] ?? $primePublicAccentText),
            $themeAccent,
            (string) ($primePublicSeasonalTheme['accent_hover'] ?? $primePublicHover),
            $themeAccent,
            (string) ($primePublicSeasonalTheme['accent_hover'] ?? $primePublicHover),
            $themeSecondary,
            $themeSecondaryRgb[0],
            $themeSecondaryRgb[1],
            $themeSecondaryRgb[2],
            (string) ($primePublicSeasonalTheme['surface'] ?? '#071d1b'),
            (string) ($primePublicSeasonalTheme['surface_raised'] ?? '#0b302c'),
            (string) ($primePublicSeasonalTheme['surface_deep'] ?? '#030e0e'),
            asset((string) ($primePublicSeasonalTheme['background'] ?? 'assets/images/dusk/background_image.png')),
        );
        $primePublicSeasonalClass = 'hp-seasonal-theme hp-seasonal-theme--' . preg_replace('/[^a-z0-9_-]/i', '', $themeKey);

        if (filled($primePublicSeasonalTheme['logo'] ?? null)) {
            $primePublicLogo = asset((string) $primePublicSeasonalTheme['logo']) . '?v=' . config('hubbo-prime.asset_version', '40.3.1.9.16');
        }
    }
@endphp
