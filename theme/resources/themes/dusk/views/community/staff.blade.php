<x-app-layout>
    @push('title', __('Team'))

    @php
        $resolveTeamAccent = static function (?string $configuredColor): string {
            $configured = trim((string) $configuredColor);

            if (preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $configured)) {
                return $configured;
            }

            return '#8edb32';
        };

        $resolveExternalStaffUrl = static function (?string $configuredUrl): ?string {
            $configuredUrl = trim((string) $configuredUrl);

            if ($configuredUrl === '' || ! filter_var($configuredUrl, FILTER_VALIDATE_URL)) {
                return null;
            }

            $scheme = Str::lower((string) parse_url($configuredUrl, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) ? $configuredUrl : null;
        };

        $resolveRankIcon = static function (?string $rankName): string {
            $rankKey = Str::lower((string) $rankName);

            return match (true) {
                str_contains($rankKey, 'offiziell'), str_contains($rankKey, 'official'), str_contains($rankKey, 'system') => '🏅',
                str_contains($rankKey, 'projekt'), str_contains($rankKey, 'management') => '👑',
                str_contains($rankKey, 'admin') => '🛡️',
                str_contains($rankKey, 'moder') => '🧙',
                str_contains($rankKey, 'spiel'), str_contains($rankKey, 'event') => '🏅',
                str_contains($rankKey, 'guide') => '📖',
                str_contains($rankKey, 'support') => '🎧',
                default => '⭐',
            };
        };

        $resolveTabIcon = static function (?string $rankName): string {
            $rankKey = Str::lower((string) $rankName);

            return match (true) {
                str_contains($rankKey, 'offiziell'), str_contains($rankKey, 'official'), str_contains($rankKey, 'system') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.75 14.4 7.6l5.35.78-3.87 3.77.91 5.33L12 14.96l-4.79 2.52.91-5.33-3.87-3.77 5.35-.78L12 2.75Z"/><path d="M8.3 15.9 6.8 21l5.2-2.45L17.2 21l-1.5-5.1" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                str_contains($rankKey, 'projekt'), str_contains($rankKey, 'management') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 4.4 3.25L12 4l4.6 6.25L21 7l-1.55 10.25H4.55L3 7Z"/><path d="M5 20h14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
                str_contains($rankKey, 'admin') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8 20 6v5.55c0 4.88-3.38 8.18-8 9.65-4.62-1.47-8-4.77-8-9.65V6l8-3.2Z"/><path d="m8.55 12.1 2.15 2.15 4.75-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                str_contains($rankKey, 'moder') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.15 11.2A4.15 4.15 0 1 0 8.15 2.9a4.15 4.15 0 0 0 0 8.3Zm7.7 1.25a3.35 3.35 0 1 0 0-6.7 3.35 3.35 0 0 0 0 6.7ZM1.9 20.8v-1.55c0-3.35 2.8-5.65 6.25-5.65s6.25 2.3 6.25 5.65v1.55H1.9Zm11.65 0v-1.2c0-1.98-.75-3.65-2-4.85 1.1-.66 2.48-1.05 4.3-1.05 3.25 0 5.85 2.15 5.85 5.25v1.85h-8.15Z"/></svg>',
                str_contains($rankKey, 'guide') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.4 4.4c2.95-.72 5.47-.08 8.6 1.62v14.05c-3.13-1.7-5.65-2.34-8.6-1.62V4.4Zm17.2 0c-2.95-.72-5.47-.08-8.6 1.62v14.05c3.13-1.7 5.65-2.34 8.6-1.62V4.4Z"/><path d="M12 6.02v14.05" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>',
                str_contains($rankKey, 'support'), str_contains($rankKey, 'helfer') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13.2v-1.35a8 8 0 0 1 16 0v1.35"/><path d="M4 12.8h2.65v6H5.3A2.3 2.3 0 0 1 3 16.5v-1.4a2.3 2.3 0 0 1 1-1.9Zm16 0h-2.65v6h1.35a2.3 2.3 0 0 0 2.3-2.3v-1.4a2.3 2.3 0 0 0-1-1.9ZM17.35 18.8c-.45 1.55-1.65 2.35-3.6 2.35h-1.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                str_contains($rankKey, 'spiel'), str_contains($rankKey, 'event') =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3.5v3M19 3.5v3M3 9h18M4.8 5h14.4A1.8 1.8 0 0 1 21 6.8v12.4a1.8 1.8 0 0 1-1.8 1.8H4.8A1.8 1.8 0 0 1 3 19.2V6.8A1.8 1.8 0 0 1 4.8 5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M7.2 12.2h2.3v2.3H7.2v-2.3Zm3.65 0h2.3v2.3h-2.3v-2.3Zm3.65 0h2.3v2.3h-2.3v-2.3Zm-7.3 3.65h2.3v2.3H7.2v-2.3Zm3.65 0h2.3v2.3h-2.3v-2.3Z"/></svg>',
                default =>
                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8 14.75 8l5.8.85-4.2 4.1.99 5.78L12 15.92l-5.34 2.81.99-5.78-4.2-4.1L9.25 8 12 2.8Z"/></svg>',
            };
        };

        // hidden_rank ist der einzige Schalter für die Sichtbarkeit eines Rangs.
        // Sichtbare Ränge bleiben daher auch ohne aktuell zugeordnetes Teammitglied erhalten.
        $visibleRanks = $employees
            ->filter(function ($rank) {
                $isHidden = filter_var($rank->hidden_rank ?? false, FILTER_VALIDATE_BOOLEAN);

                return ! $isHidden;
            })
            ->values();

        $teamGroups = $visibleRanks
            ->groupBy(function ($rank) {
                $presentationGroup = trim((string) ($rank->staff_page_name ?? $rank->staff_group ?? ''));

                return $presentationGroup !== '' ? $presentationGroup : $rank->rank_name;
            })
            ->map(function ($ranks, $presentationName) use ($resolveTeamAccent) {
                $representative = $ranks->first();
                $members = $ranks
                    ->flatMap(function ($rank) use ($resolveTeamAccent) {
                        return $rank->users->map(function ($user) use ($rank, $resolveTeamAccent) {
                            $user->hp_source_rank_name = $rank->rank_name;
                            $user->hp_staff_color = $resolveTeamAccent($rank->staff_color);
                            $user->hp_staff_background = $rank->staff_background;

                            return $user;
                        });
                    })
                    ->unique('id')
                    ->values();

                return (object) [
                    'rank_name' => (string) $presentationName,
                    'staff_color' => $resolveTeamAccent($representative->staff_color),
                    'badge' => $representative->badge,
                    'job_description' => $representative->job_description,
                    'users' => $members,
                    'source_ranks' => $ranks->pluck('rank_name')->values(),
                ];
            })
            ->values();

        $allMembers = $teamGroups
            ->flatMap(fn ($group) => $group->users)
            ->unique('id')
            ->values();
        $groupCount = $teamGroups->count();
        $hotelName = setting('hotel_name', 'Habbo');
        $avatarImager = setting('avatar_imager');
    @endphp

    <div class="col-span-12">
        <section class="hp-team-page hp-team-page--premium" data-team-page>
            <div class="hp-team-hero hp-team-hero--premium">
                <div class="hp-team-hero__copy">
                    <span class="hp-team-kicker">Unser Team</span>
                    <h1>Die Menschen hinter <b>{{ $hotelName }} Prime</b></h1>
                    <p>Unser Team arbeitet jeden Tag daran, dir das beste Habbo-Erlebnis zu bieten. Lerne die kreativen Köpfe, helfenden Hände und engagierten Mitglieder kennen.</p>

                    <div class="hp-team-stats" aria-label="Team-Statistiken">
                        <div class="hp-team-stat hp-team-stat--members">
                            <span class="hp-team-stat__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false"><path d="M16 11c1.66 0 3-1.57 3-3.5S17.66 4 16 4s-3 1.57-3 3.5 1.34 3.5 3 3.5ZM8 11c1.66 0 3-1.57 3-3.5S9.66 4 8 4 5 5.57 5 7.5 6.34 11 8 11Zm0 2c-3.31 0-6 1.79-6 4v2h12v-2c0-2.21-2.69-4-6-4Zm8 0c-.45 0-.89.04-1.3.11 1.38 1.01 2.3 2.38 2.3 3.89v2h5v-2c0-2.21-2.69-4-6-4Z"/></svg>
                            </span>
                            <span class="hp-team-stat__copy"><strong>{{ $allMembers->count() }}</strong><small>Teammitglieder</small></span>
                        </div>

                        <div class="hp-team-stat hp-team-stat--departments">
                            <span class="hp-team-stat__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false"><path d="M19.43 12.98c.04-.32.07-.65.07-.98s-.03-.66-.08-.98l2.11-1.65a.5.5 0 0 0 .12-.64l-2-3.46a.5.5 0 0 0-.61-.22l-2.49 1a7.3 7.3 0 0 0-1.69-.98L14.5 2.42A.49.49 0 0 0 14 2h-4a.49.49 0 0 0-.49.42L9.13 5.07c-.61.25-1.17.59-1.69.98l-2.49-1a.49.49 0 0 0-.61.22l-2 3.46a.49.49 0 0 0 .12.64l2.11 1.65c-.04.32-.08.66-.08.98s.03.66.08.98l-2.11 1.65a.5.5 0 0 0-.12.64l2 3.46c.12.22.38.31.61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.04.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38-2.65c.61-.25 1.17-.58 1.69-.98l2.49 1c.23.08.49 0 .61-.22l2-3.46a.5.5 0 0 0-.12-.64l-2.11-1.65ZM12 15.5A3.5 3.5 0 1 1 12 8a3.5 3.5 0 0 1 0 7.5Z"/></svg>
                            </span>
                            <span class="hp-team-stat__copy"><strong>{{ $groupCount }}</strong><small>Abteilungen</small></span>
                        </div>

                        <div class="hp-team-stat hp-team-stat--players">
                            <span class="hp-team-stat__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false"><path d="M12 21.35 10.55 20C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09A6 6 0 0 1 16.5 3C19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.51L12 21.35Z"/></svg>
                            </span>
                            <span class="hp-team-stat__copy"><strong>—</strong><small>Noch offen</small></span>
                        </div>

                        <div class="hp-team-stat hp-team-stat--availability">
                            <span class="hp-team-stat__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false"><path d="m12 2 2.96 6 6.62.96-4.79 4.67 1.13 6.6L12 17.15l-5.92 3.08 1.13-6.6-4.79-4.67L9.04 8 12 2Z"/></svg>
                            </span>
                            <span class="hp-team-stat__copy"><strong>—</strong><small>Noch offen</small></span>
                        </div>
                    </div>
                </div>

                <div class="hp-team-hero__art" role="img" aria-label="Platzhalter für das spätere Habbo-Teamfoto" style="--hp-team-hero-image:url('{{ asset('assets/images/dusk/staff_hero_placeholder_v3857.jpg') }}')">
                </div>
            </div>

            <div class="hp-team-tabs" role="tablist" aria-label="Team Kategorien">
                <button type="button" class="is-active" data-team-filter="all" aria-label="Alle Teammitglieder anzeigen">
                    <span class="hp-team-tab__icon hp-team-tab__icon--all" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M8.1 11.15A4.15 4.15 0 1 0 8.1 2.85a4.15 4.15 0 0 0 0 8.3Zm7.8 1.25a3.35 3.35 0 1 0 0-6.7 3.35 3.35 0 0 0 0 6.7ZM1.85 20.85V19.3c0-3.35 2.8-5.7 6.25-5.7s6.25 2.35 6.25 5.7v1.55H1.85Zm11.65 0v-1.2c0-1.95-.75-3.65-2-4.85 1.12-.68 2.52-1.08 4.4-1.08 3.25 0 5.8 2.18 5.8 5.28v1.85h-8.2Z"/></svg>
                    </span>
                    <span class="hp-team-tab__label">Alle Teammitglieder</span>
                    <span class="hp-team-tab__count" aria-label="{{ $allMembers->count() }} Teammitglieder">{{ $allMembers->count() }}</span>
                </button>
                @foreach ($teamGroups as $group)
                    @php
                        $groupSlug = Str::slug($group->rank_name);
                        $tabIcon = $resolveTabIcon($group->rank_name);
                        $accent = $resolveTeamAccent($group->staff_color);
                    @endphp
                    <button type="button" data-team-filter="{{ $groupSlug }}" style="--team-color: {{ $accent }}" aria-label="{{ $group->rank_name }} anzeigen">
                        <span class="hp-team-tab__icon" aria-hidden="true">{!! $tabIcon !!}</span>
                        <span class="hp-team-tab__label">{{ $group->rank_name }}</span>
                        <span class="hp-team-tab__count" aria-label="{{ $group->users->count() }} Teammitglieder">{{ $group->users->count() }}</span>
                    </button>
                @endforeach
            </div>

            <div class="hp-team-toolbar">
                <label class="hp-team-search">
                    <span>Teammitglieder durchsuchen</span>
                    <input type="search" data-team-search placeholder="Nach Teammitglied suchen..." autocomplete="off">
                    <i aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false"><path d="m20.7 19.3-4.1-4.1a7.5 7.5 0 1 0-1.4 1.4l4.1 4.1a1 1 0 0 0 1.4-1.4ZM5 10.5a5.5 5.5 0 1 1 11 0 5.5 5.5 0 0 1-11 0Z"/></svg>
                    </i>
                </label>

                <div class="hp-team-toolbar__actions">
                    <div class="hp-team-view-toggle" role="group" aria-label="Darstellung wählen">
                        <button type="button" class="is-active" data-team-view="grid" aria-label="Kartenansicht" aria-pressed="true">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h6v6h-6v-6Z"/></svg>
                        </button>
                        <button type="button" data-team-view="list" aria-label="Listenansicht" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h3v3H4V5Zm5 0h11v3H9V5ZM4 10.5h3v3H4v-3Zm5 0h11v3H9v-3ZM4 16h3v3H4v-3Zm5 0h11v3H9v-3Z"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="hp-team-groups">
                @forelse ($teamGroups as $group)
                    @php
                        $slug = Str::slug($group->rank_name);
                        $accent = $resolveTeamAccent($group->staff_color);
                        $rankIcon = $resolveRankIcon($group->rank_name);
                        $rankKey = Str::lower((string) $group->rank_name);
                        $isCompactGroup = str_contains($rankKey, 'admin')
                            || str_contains($rankKey, 'moder')
                            || str_contains($rankKey, 'spiel')
                            || str_contains($rankKey, 'event')
                            || str_contains($rankKey, 'guide')
                            || str_contains($rankKey, 'support')
                            || str_contains($rankKey, 'helfer')
                            || str_contains($rankKey, 'game');
                    @endphp

                    <section class="hp-team-group {{ $isCompactGroup ? 'hp-team-group--compact' : 'hp-team-group--featured' }} {{ $group->users->isEmpty() ? 'hp-team-group--empty' : '' }}" data-team-group="{{ $slug }}" data-team-layout="{{ $isCompactGroup ? 'compact' : 'featured' }}" data-member-count="{{ $group->users->count() }}" style="--team-color: {{ $accent }}">
                        <header class="hp-team-group__head">
                            <div class="hp-team-group__title">
                                <span>{{ $rankIcon }}</span>
                                <h2>{{ $group->rank_name }}</h2>
                                <small>{{ $group->users->count() }}</small>
                            </div>

                            <div class="hp-team-group__tools">
                                @if($group->users->count() >= 2)
                                    <button type="button" class="hp-team-online-toggle hp-team-online-toggle--group" data-team-online-group aria-pressed="false">
                                        <span class="hp-team-online-toggle__label">Online zuerst</span>
                                        <span class="hp-team-online-toggle__switch" aria-hidden="true"><b></b></span>
                                    </button>
                                @endif

                                @if($group->users->count() > ($isCompactGroup ? 4 : 3))
                                    <div class="hp-team-group__nav" data-team-nav aria-label="Teammitglieder durchblättern" hidden>
                                        <button type="button" data-team-prev aria-label="Vorherige Teammitglieder">‹</button>
                                        <button type="button" data-team-next aria-label="Nächste Teammitglieder">›</button>
                                    </div>
                                @endif
                            </div>
                        </header>

                        <div class="hp-team-grid" data-team-grid data-member-count="{{ $group->users->count() }}">
                            @forelse ($group->users as $staff)
                                @php
                                    $sourceRankName = trim((string) ($staff->hp_source_rank_name ?? '')) ?: $group->rank_name;
                                    $displayRole = trim((string) ($staff->staff_role_title ?? '')) ?: $sourceRankName;
                                    $cardAccent = $resolveTeamAccent($staff->hp_staff_color ?? $group->staff_color);
                                    $staffBackground = trim((string) ($staff->hp_staff_background ?? 'staff-bg.png')) ?: 'staff-bg.png';
                                    $staffBackground = ltrim(str_replace('\\', '/', str_replace('..', '', $staffBackground)), '/');
                                    $staffBackgroundUrl = asset(sprintf('assets/images/%s', $staffBackground));
                                    $memberSince = null;
                                    if (! empty($staff->staff_since)) {
                                        try {
                                            $memberSince = \Carbon\Carbon::parse($staff->staff_since)->format('d.m.Y');
                                        } catch (\Throwable $exception) {
                                            $memberSince = null;
                                        }
                                    }

                                    $staffDiscordUrl = $resolveExternalStaffUrl($staff->staff_discord_url ?? null);
                                    $staffInstagramUrl = $resolveExternalStaffUrl($staff->staff_instagram_url ?? null);
                                    $staffEmail = trim((string) ($staff->staff_email ?? ''));
                                    $staffEmail = filter_var($staffEmail, FILTER_VALIDATE_EMAIL) ? $staffEmail : null;
                                    $hasStaffContacts = $staffDiscordUrl || $staffEmail || $staffInstagramUrl;
                                @endphp
                                <article class="hp-team-card hp-team-card--premium hp-team-card--mockup" data-team-card data-team="{{ $slug }}" data-online="{{ $staff->online ? '1' : '0' }}" data-name="{{ Str::lower($staff->username . ' ' . $staff->motto . ' ' . $group->rank_name . ' ' . $sourceRankName . ' ' . $displayRole) }}" style="--team-color: {{ $cardAccent }}; --team-background: url('{{ $staffBackgroundUrl }}')">
                                    <div class="hp-team-card__avatar-wrap {{ $hasStaffContacts ? 'has-contacts' : 'has-no-contacts' }}">
                                        <div class="hp-team-card__avatar">
                                            <img class="hp-team-card__avatar-image hp-team-card__avatar-image--tile" src="{{ $avatarImager }}{{ $staff->look }}&direction=2&head_direction=2&gesture=sml&action=wav&size=l" alt="{{ $staff->username }}">
                                            <img class="hp-team-card__avatar-image hp-team-card__avatar-image--list" src="{{ $avatarImager }}{{ $staff->look }}&direction=2&head_direction=2&gesture=sml&action=wav" alt="" aria-hidden="true">
                                        </div>

                                        @if($hasStaffContacts)
                                            <div class="hp-team-card__socials" aria-label="Öffentliche Kontaktmöglichkeiten von {{ $staff->username }}">
                                                @if($staffDiscordUrl)
                                                    <a href="{{ $staffDiscordUrl }}" target="_blank" rel="noopener noreferrer" title="Discord öffnen" aria-label="Discord von {{ $staff->username }} öffnen" class="hp-team-social hp-team-social--discord">
                                                        <img src="{{ asset('assets/images/icons/discord.png') }}" alt="">
                                                    </a>
                                                @endif

                                                @if($staffEmail)
                                                    <a href="mailto:{{ $staffEmail }}" title="E-Mail schreiben" aria-label="E-Mail an {{ $staff->username }} schreiben" class="hp-team-social hp-team-social--mail">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 5.5h17A1.5 1.5 0 0 1 22 7v10a1.5 1.5 0 0 1-1.5 1.5h-17A1.5 1.5 0 0 1 2 17V7a1.5 1.5 0 0 1 1.5-1.5Z" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m3.2 7 8.8 6.5L20.8 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    </a>
                                                @endif

                                                @if($staffInstagramUrl)
                                                    <a href="{{ $staffInstagramUrl }}" target="_blank" rel="noopener noreferrer" title="Instagram öffnen" aria-label="Instagram von {{ $staff->username }} öffnen" class="hp-team-social hp-team-social--instagram">
                                                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.35" cy="6.75" r="1.1" fill="currentColor"/></svg>
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="hp-team-card__body">
                                        <div class="hp-team-card__title">
                                            <h3>{{ $staff->username }} <span>{{ $rankIcon }}</span></h3>
                                            <strong>{{ $displayRole }}</strong>
                                        </div>

                                        <p>„{{ Str::limit($staff->motto ?: 'Für ein besseres Habbo-Erlebnis.', 72) }}“</p>

                                        <div class="hp-team-card__meta">
                                            <span class="hp-team-card__status {{ $staff->online ? 'is-online' : 'is-offline' }}"><i></i>{{ $staff->online ? 'Online' : 'Offline' }}</span>
                                            @if($memberSince)
                                                <span class="hp-team-card__since" title="Eintrittsdatum ins Habbo-Team">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v3M17 2v3M4.5 8.5h15M6 4h12a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    Im Team seit {{ $memberSince }}
                                                </span>
                                            @endif
                                        </div>

                                        <a class="hp-team-card__profile" href="{{ route('profile.show', $staff->username) }}">Profil ansehen</a>
                                    </div>
                                </article>
                            @empty
                                <div class="hp-team-vacancy" data-team-vacancy data-team="{{ $slug }}">
                                    <span class="hp-team-vacancy__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24"><path d="M12 3.25a4.15 4.15 0 1 0 0 8.3 4.15 4.15 0 0 0 0-8.3ZM4.25 20.6v-1.45c0-3.45 3.1-5.95 7.75-5.95s7.75 2.5 7.75 5.95v1.45H4.25Z"/><path d="M18.7 5.1v4.8M16.3 7.5h4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="hp-team-vacancy__copy">
                                        <strong>Dieser Bereich ist derzeit nicht besetzt.</strong>
                                        <small>Sobald ein Teammitglied zugeordnet ist, erscheint es automatisch an dieser Stelle.</small>
                                    </span>
                                </div>
                            @endforelse
                        </div>
                    </section>
                @empty
                    <div class="hp-team-empty">
                        <strong>Keine sichtbaren Teambereiche vorhanden</strong>
                        <p>Aktiviere mindestens einen Rang über permissions.hidden_rank, damit er hier angezeigt wird.</p>
                    </div>
                @endforelse
            </div>

            <div class="hp-team-empty hp-team-empty--search" data-team-empty hidden>
                <strong>Keine passenden Teammitglieder gefunden</strong>
                <p>Ändere deine Suche oder wähle eine andere Abteilung.</p>
            </div>
        </section>
    </div>

    @push('javascript')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const page = document.querySelector('[data-team-page]');
                if (!page) return;

                const groups = Array.from(page.querySelectorAll('[data-team-group]'));
                const tabs = Array.from(page.querySelectorAll('[data-team-filter]'));
                const search = page.querySelector('[data-team-search]');
                const viewButtons = Array.from(page.querySelectorAll('[data-team-view]'));
                const empty = page.querySelector('[data-team-empty]');
                let activeTeam = 'all';

                groups.forEach(group => {
                    Array.from(group.querySelectorAll('[data-team-card]')).forEach((card, index) => {
                        card.dataset.originalIndex = String(index);
                    });
                });

                const syncNavigation = () => {
                    // Kachel- und Listenansicht brechen Mitglieder in echte Reihen um.
                    // Die früheren Carousel-Pfeile bleiben deshalb dauerhaft verborgen.
                    groups.forEach(group => {
                        const nav = group.querySelector('[data-team-nav]');
                        if (nav) nav.hidden = true;
                    });
                };

                const apply = () => {
                    const term = (search?.value || '').trim().toLowerCase();
                    let totalVisible = 0;
                    let visibleEmptyGroups = 0;

                    groups.forEach(group => {
                        let visibleInGroup = 0;
                        const grid = group.querySelector('[data-team-grid]');
                        const groupCards = Array.from(group.querySelectorAll('[data-team-card]'));
                        const memberCount = Number(group.dataset.memberCount || groupCards.length || 0);
                        const matchesGroup = activeTeam === 'all' || group.dataset.teamGroup === activeTeam;
                        const onlineFirst = group.dataset.onlineFirst === '1';

                        // Ein sichtbarer Rang mit 0 Mitgliedern bleibt als echter Leerzustand bestehen.
                        if (memberCount === 0) {
                            const showEmptyGroup = matchesGroup && term === '';
                            group.hidden = !showEmptyGroup;
                            if (showEmptyGroup) visibleEmptyGroups++;
                            return;
                        }

                        groupCards
                            .sort((a, b) => {
                                if (onlineFirst) {
                                    const byOnline = Number(b.dataset.online) - Number(a.dataset.online);
                                    if (byOnline !== 0) return byOnline;
                                }

                                return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
                            })
                            .forEach(card => grid.appendChild(card));

                        groupCards.forEach(card => {
                            const matchesTeam = activeTeam === 'all' || card.dataset.team === activeTeam;
                            const matchesSearch = !term || (card.dataset.name || '').includes(term);
                            const visible = matchesTeam && matchesSearch;
                            card.hidden = !visible;
                            if (visible) {
                                visibleInGroup++;
                                totalVisible++;
                            }
                        });

                        group.hidden = visibleInGroup === 0;
                    });

                    if (empty) empty.hidden = totalVisible !== 0 || visibleEmptyGroups !== 0;
                    requestAnimationFrame(syncNavigation);
                };

                tabs.forEach(tab => tab.addEventListener('click', () => {
                    activeTeam = tab.dataset.teamFilter;
                    tabs.forEach(item => item.classList.toggle('is-active', item === tab));
                    apply();
                }));


                search?.addEventListener('input', apply);

                groups.forEach(group => {
                    const toggle = group.querySelector('[data-team-online-group]');
                    toggle?.addEventListener('click', () => {
                        const nextState = group.dataset.onlineFirst === '1' ? '0' : '1';
                        group.dataset.onlineFirst = nextState;
                        toggle.setAttribute('aria-pressed', nextState === '1' ? 'true' : 'false');
                        toggle.classList.toggle('is-active', nextState === '1');
                        apply();
                    });
                });

                viewButtons.forEach(button => button.addEventListener('click', () => {
                    const mode = button.dataset.teamView;
                    page.classList.toggle('is-list-view', mode === 'list');
                    viewButtons.forEach(item => {
                        const active = item === button;
                        item.classList.toggle('is-active', active);
                        item.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });
                    requestAnimationFrame(syncNavigation);
                }));

                groups.forEach(group => {
                    const grid = group.querySelector('[data-team-grid]');
                    group.querySelector('[data-team-prev]')?.addEventListener('click', () => {
                        grid?.scrollBy({ left: -(grid.clientWidth * .82), behavior: 'smooth' });
                    });
                    group.querySelector('[data-team-next]')?.addEventListener('click', () => {
                        grid?.scrollBy({ left: grid.clientWidth * .82, behavior: 'smooth' });
                    });
                });

                window.addEventListener('resize', syncNavigation, { passive: true });
                requestAnimationFrame(syncNavigation);
            });
        </script>
    @endpush
</x-app-layout>
