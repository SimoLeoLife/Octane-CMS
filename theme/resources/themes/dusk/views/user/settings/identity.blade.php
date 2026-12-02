<x-app-layout>
    @push('title', 'Einstellungen - ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $privacy = $preference->privacy ?? [];
        $profile = $preference->profile ?? [];
        $profileAccent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($profile['accent'] ?? ''))
            ? mb_strtolower((string) $profile['accent'])
            : '#8edb32';
        $profileBanner = in_array((string) ($profile['banner_style'] ?? 'genesis'), ['genesis', 'aurora', 'minimal'], true)
            ? (string) $profile['banner_style']
            : 'genesis';
        $selectedProfileBadges = collect(old('featured_badges', $profile['featured_badges'] ?? []))
            ->map(fn ($code) => (string) $code)
            ->unique()
            ->take(8)
            ->values()
            ->all();
        $profileBadgePath = rtrim((string) setting('badges_path', ''), '/');
        $notificationSettings = $preference->notifications ?? [];
        $appearance = $preference->appearance ?? [];
        $siteAccent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($appearance['accent_color'] ?? ''))
            ? mb_strtolower((string) $appearance['accent_color'])
            : mb_strtolower((string) config('hubbo-prime.design_system.default_accent', '#8edb32'));
        $accentPresets = collect(config('hubbo-prime.design_system.presets', []));
        $seasonalState = $seasonalDesignState ?? ['available' => false, 'applied' => false, 'enabled_by_user' => false, 'theme' => null];
        $activeSeasonalTheme = $seasonalState['theme'] ?? null;
        $seasonalDesignsEnabled = (bool) ($appearance['seasonal_designs_enabled'] ?? false);
        $collectibleDesigns = collect($collectibleDesigns ?? []);
        $seasonalStatusText = ! $seasonalDesignsEnabled
            ? 'Deaktiviert'
            : (($seasonalState['applied'] ?? false) ? 'Saison aktiv' : 'Automatik aktiv');
        $accessibility = $preference->accessibility ?? [];
        $client = $preference->client_settings ?? [];
        $streamerMode = false;
        $noticeText = $unreadNotifications === 1 ? '1 neuer Hinweis' : $unreadNotifications . ' neue Hinweise';
        $displayEmail = $streamerMode && $user->mail
            ? preg_replace('/(^.).*(@.*$)/u', '$1••••$2', (string) $user->mail)
            : ($user->mail ?: 'Keine E-Mail hinterlegt');
        $discordStatusClass = ($discordChannelAvailable ?? false) ? 'is-ready' : (($discordNeedsTest ?? false) ? 'is-warning' : (($discordLastError ?? false) ? 'is-error' : ''));
        $discordStatusText = ($discordChannelAvailable ?? false)
            ? 'bereit'
            : (($discordNeedsTest ?? false) ? 'Test ausstehend' : (($discordConnected ?? false) ? 'nicht zustellbar' : 'Konto nicht verbunden'));
        $sectionTitles = [
            'overview' => ['Kontrollzentrum', 'Alles, was dein Habbo-Erlebnis persönlich und sicher macht.'],
            'account' => ['Konto', 'E-Mail und grundlegende Kontodaten verwalten.'],
            'password' => ['Passwort', 'Ein starkes Passwort schützt dein Hotelkonto.'],
            'two-factor' => ['Zwei-Faktor-Schutz', 'Sichere dein Konto mit einem zweiten Faktor ab.'],
            'dashboard' => ['Mein Habbo', 'Ordne dein persönliches Dashboard so an, wie du es brauchst.'],
            'security' => ['Sicherheitszentrale', 'Geräte, Sitzungen und Sicherheitsereignisse im Blick.'],
            'profile' => ['Öffentliches Profil', 'Gestalte deinen Auftritt in der Habbo-Community.'],
            'privacy' => ['Privatsphäre', 'Du entscheidest, wer was von dir sehen darf.'],
            'notifications' => ['Benachrichtigungen', 'Bestimme Thema, Kanal und Ruhezeiten.'],
            'appearance' => ['Darstellung', 'Passe Website und Barrierefreiheit an dich an.'],
            'automations' => ['Automationen', 'Wenn etwas passiert, reagiert Habbo für dich.'],
            'connections' => ['Verknüpfungen', 'Verbinde Habbo sicher mit externen Diensten.'],
            'client-cloud' => ['Client Cloud', 'Deine Nitro-Einstellungen auf jedem Gerät.'],
        ];
        $titleData = $sectionTitles[$section] ?? $sectionTitles['overview'];
        $avatarUrl = rtrim((string) setting('avatar_imager', ''), '/') . '/' . ($user->look ?? '') . '&direction=2&head_direction=2&gesture=sml&size=m';
        $dashboardLayout = collect($preference->dashboard_layout ?? array_keys($widgets));
        $dashboardHidden = collect($preference->dashboard_hidden ?? []);
        $dashboardVisibleCount = max(0, $dashboardLayout->count() - $dashboardHidden->count());
        $dashboardDefaultLayout = array_keys(\App\Services\User\PrimeSettingsService::DASHBOARD_WIDGETS);
        $dashboardDefaultSizes = collect(\App\Services\User\PrimeSettingsService::DASHBOARD_WIDGETS)
            ->mapWithKeys(fn (array $widget, string $key) => [$key => $widget['default_size']])
            ->all();
        $dashboardStartLabels = [
            'dashboard' => 'Mein Dashboard',
            'community' => 'Community',
            'news' => 'News',
            'events' => 'Eventplan',
            'hotel' => 'Direkt ins Hotel',
        ];
        $dashboardStartLabel = $dashboardStartLabels[$preference->default_start_page ?? 'dashboard'] ?? 'Mein Dashboard';
        $twoFactorActive = ! empty($user->two_factor_secret)
            && ! empty($user->two_factor_confirmed_at);
        $forcedStaffTwoFactor = app(\App\Services\Security\StaffSecurityService::class)->isEnforced()
            && app(\App\Services\Security\StaffSecurityService::class)->isStaff($user);
    @endphp

    <div class="hp-identity-bg" aria-hidden="true"></div>

    <div class="hp-identity-page" data-identity-section="{{ $section }}">
        <div class="hp-identity-shell">
            <section class="hp-identity-hero">
                <div class="hp-identity-hero__copy">
                    <span class="hp-identity-kicker"><i></i> Habbo Einstellungen</span>
                    <h1>{{ $titleData[0] }}</h1>
                    <p>{{ $titleData[1] }}</p>
                    <div class="hp-identity-hero__meta">
                        <span><b>●</b> Persönlich eingerichtet</span>
                        <span><b>{{ $securityScore['score'] }}%</b> geschützt</span>
                        <span><b>{{ $unreadNotifications }}</b> {{ $unreadNotifications === 1 ? 'neuer Hinweis' : 'neue Hinweise' }}</span>
                    </div>
                </div>
                <div class="hp-identity-profile-card">
                    <span class="hp-identity-profile-card__avatar"><img src="{{ $avatarUrl }}" alt="{{ $user->username }}"></span>
                    <div><small>Einstellungen für</small><strong>{{ $user->username }}</strong><span class="hp-sensitive-email">{{ $displayEmail }}</span></div>
                    <a href="{{ route('me.show') }}">Dashboard öffnen</a>
                </div>
            </section>

            <div class="hp-identity-layout">
                <aside class="hp-identity-nav" aria-label="Einstellungen">
                    <div class="hp-identity-nav__title"><span>Habbo Prime</span><strong>Einstellungen</strong></div>
                    <a class="{{ $section === 'overview' ? 'is-active' : '' }}" href="{{ route('settings.index') }}"><i>⌂</i><span><strong>Übersicht</strong><small>Status und Schnellzugriffe</small></span></a>
                    <a class="{{ $section === 'dashboard' ? 'is-active' : '' }}" href="{{ route('settings.dashboard') }}"><i>▦</i><span><strong>Mein Habbo</strong><small>Dashboard anpassen</small></span></a>
                    <span class="hp-identity-nav__group">Konto & Schutz</span>
                    <a class="{{ $section === 'account' ? 'is-active' : '' }}" href="{{ route('settings.account.show') }}"><i>●</i><span><strong>Konto</strong><small>E-Mail und Daten</small></span></a>
                    <a class="{{ $section === 'password' ? 'is-active' : '' }}" href="{{ route('settings.password.show') }}"><i>◆</i><span><strong>Passwort</strong><small>Zugang absichern</small></span></a>
                    <a class="{{ in_array($section, ['security', 'two-factor'], true) ? 'is-active' : '' }}" href="{{ route('settings.security') }}"><i>▰</i><span><strong>Sicherheit</strong><small>Geräte und 2FA</small></span></a>
                    <span class="hp-identity-nav__group">Persönlich</span>
                    <a class="{{ $section === 'profile' ? 'is-active' : '' }}" href="{{ route('settings.profile') }}"><i>★</i><span><strong>Öffentliches Profil</strong><small>Design und Showcase</small></span></a>
                    <a class="{{ $section === 'privacy' ? 'is-active' : '' }}" href="{{ route('settings.privacy') }}"><i>◌</i><span><strong>Privatsphäre</strong><small>Sichtbarkeit steuern</small></span></a>
                    <a class="{{ $section === 'notifications' ? 'is-active' : '' }}" href="{{ route('settings.notifications') }}"><i>◒</i><span><strong>Benachrichtigungen</strong><small>Kanäle und Ruhezeit</small></span>@if($unreadNotifications)<b>{{ $unreadNotifications }}</b>@endif</a>
                    <a class="{{ $section === 'appearance' ? 'is-active' : '' }}" href="{{ route('settings.appearance') }}"><i>◐</i><span><strong>Darstellung</strong><small>Komfort und Barrierefreiheit</small></span></a>
                    <a class="{{ $section === 'automations' ? 'is-active' : '' }}" href="{{ route('settings.automations') }}"><i>⚡</i><span><strong>Automationen</strong><small>Wenn → Dann</small></span></a>
                    <a class="{{ $section === 'connections' ? 'is-active' : '' }}" href="{{ route('settings.connections') }}"><i>∞</i><span><strong>Verknüpfungen</strong><small>Discord verbinden</small></span></a>
                    <a class="{{ $section === 'client-cloud' ? 'is-active' : '' }}" href="{{ route('settings.client-cloud') }}"><i>☁</i><span><strong>Client Cloud</strong><small>Nitro synchronisieren</small></span></a>
                </aside>

                <section class="hp-identity-content">
                    @if($section === 'overview')
                        <div class="hp-identity-overview-grid">
                            <section class="hp-identity-card hp-identity-card--security">
                                <div class="hp-identity-card__head"><div><span>Sicherheitsstatus</span><h2>{{ $securityScore['score'] }}% geschützt</h2></div><strong class="hp-score-ring" style="--score:{{ $securityScore['score'] }}">{{ $securityScore['active'] }}/{{ $securityScore['total'] }}</strong></div>
                                <div class="hp-security-checks">
                                    @foreach($securityScore['checks'] as $check)
                                        <div class="{{ $check['active'] ? 'is-active' : '' }}"><i>{{ $check['active'] ? '✓' : '!' }}</i><span>{{ $check['label'] }}</span></div>
                                    @endforeach
                                </div>
                                <a class="hp-identity-button hp-identity-button--ghost" href="{{ route('settings.security') }}">Sicherheitszentrale öffnen</a>
                            </section>

                            <section class="hp-identity-card hp-identity-card--wide">
                                <div class="hp-identity-card__head"><div><span>Dein Kontrollzentrum</span><h2>Was möchtest du verändern?</h2></div></div>
                                <div class="hp-identity-launch-grid">
                                    <a href="{{ route('settings.dashboard') }}"><i>▦</i><strong>Dashboard bauen</strong><small>Karten verschieben, verstecken und vergrößern.</small></a>
                                    <a href="{{ route('settings.automations') }}"><i>⚡</i><strong>Automation erstellen</strong><small>Habbo reagiert automatisch auf wichtige Ereignisse.</small></a>
                                    <a href="{{ route('settings.security') }}"><i>▰</i><strong>Geräte prüfen</strong><small>Unbekannte Sitzungen sofort beenden.</small></a>
                                    <a href="{{ route('settings.client-cloud') }}"><i>☁</i><strong>Client synchronisieren</strong><small>Nitro-Einstellungen überall mitnehmen.</small></a>
                                </div>
                            </section>

                            <section class="hp-identity-card hp-identity-card--wide">
                                <div class="hp-identity-card__head"><div><span>Benachrichtigungszentrale</span><h2>Neu für dich</h2></div>@if($unreadNotifications)<form method="POST" action="{{ route('settings.notifications.read') }}">@csrf<button class="hp-text-button">Alle gelesen</button></form>@endif</div>
                                <div class="hp-prime-notifications">
                                    @forelse($primeNotifications->take(6) as $notification)
                                        @php($duplicateCount = (int) ($notification->duplicate_count ?? 1))
                                        <a class="{{ $notification->read_at ? '' : 'is-unread' }}" href="{{ $notification->url ?: '#' }}"><i>{{ $notification->type === 'security' ? '▰' : '◒' }}</i><span><strong>{{ $notification->title }}</strong><small>{{ $notification->body }}</small><em>{{ $duplicateCount > 1 ? $duplicateCount . ' Ereignisse · ' : '' }}{{ $notification->created_at?->locale('de')->diffForHumans() }}</em></span></a>
                                    @empty
                                        <div class="hp-identity-empty"><i>✓</i><strong>Alles ruhig</strong><p>Neue Hinweise erscheinen hier automatisch.</p></div>
                                    @endforelse
                                </div>
                            </section>
                        </div>

                    @elseif($section === 'account')
                        <div class="hp-identity-stack">
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Kontodaten</span><h2>Dein Habbo-Konto</h2><p>Motto und Avatar werden weiterhin direkt im Client verwaltet.</p></div></div>
                                @if($preference->pending_email)
                                    <div class="hp-pending-change"><i>✉</i><div><strong>Bestätigung ausstehend</strong><p>Wir warten auf die Bestätigung von <span class="hp-sensitive-email">{{ $streamerMode ? 'deiner neuen Adresse' : $preference->pending_email }}</span>. Der Link ist 60 Minuten gültig; eine neue Anforderung ersetzt die alte.</p></div></div>
                                @endif
                                <form method="POST" action="{{ route('settings.account.update') }}" class="hp-identity-form">
                                    @csrf @method('PUT')
                                    <label><span>Benutzername</span><input value="{{ $user->username }}" disabled><small>Der Benutzername kann hier nicht verändert werden.</small></label>
                                    <label><span>E-Mail-Adresse</span><input class="hp-sensitive-input" type="email" name="mail" value="{{ old('mail', $user->mail) }}" required autocomplete="email"><small>Eine Änderung wird erst nach Bestätigung der neuen Adresse übernommen.</small></label>
                                    <label><span>Aktuelles Passwort</span><span class="hp-password-input"><input type="password" name="current_password" autocomplete="current-password" placeholder="Nur bei einer E-Mail-Änderung erforderlich"><button type="button" data-password-toggle aria-label="Passwort anzeigen">👁</button></span><small>Schützt deine Wiederherstellungsadresse vor Änderungen durch fremde Sitzungen.</small></label>
                                    @if(setting('google_recaptcha_enabled'))<div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>@endif
                                    @if(setting('cloudflare_turnstile_enabled'))<x-turnstile />@endif
                                    <button class="hp-identity-button hp-identity-button--primary">Änderung bestätigen</button>
                                </form>
                            </section>
                            <section class="hp-identity-card hp-identity-card--compact-info"><div class="hp-identity-feature"><i>▰</i><div><strong>Sichere E-Mail-Änderung</strong><p>Die bisherige Adresse bleibt aktiv, bis du den Link an die neue Adresse bestätigt hast. Die alte Adresse erhält zusätzlich einen Sicherheitshinweis.</p></div></div></section>
                        </div>

                    @elseif($section === 'password')
                        <div class="hp-identity-stack">
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Zugangsschutz</span><h2>Passwort ändern</h2><p>Nutze ein einzigartiges Passwort, das du nirgendwo sonst verwendest.</p></div></div>
                                <form method="POST" action="{{ route('settings.password.update') }}" class="hp-identity-form" data-password-form>
                                    @csrf @method('PUT')
                                    <label><span>Aktuelles Passwort</span><span class="hp-password-input"><input type="password" name="current_password" required autocomplete="current-password"><button type="button" data-password-toggle aria-label="Passwort anzeigen">👁</button></span></label>
                                    <label><span>Neues Passwort</span><span class="hp-password-input"><input type="password" name="password" required autocomplete="new-password" data-new-password><button type="button" data-password-toggle aria-label="Passwort anzeigen">👁</button></span></label>
                                    <div class="hp-password-strength" data-password-strength><i></i><span>Noch kein Passwort eingegeben</span></div>
                                    <ul class="hp-password-rules" data-password-rules><li data-rule="length">Mindestens 8 Zeichen</li><li data-rule="mixed">Groß- und Kleinbuchstaben</li><li data-rule="number">Mindestens eine Zahl</li><li data-rule="common">Kein häufig verwendetes Muster</li></ul>
                                    <label><span>Neues Passwort wiederholen</span><span class="hp-password-input"><input type="password" name="password_confirmation" required autocomplete="new-password"><button type="button" data-password-toggle aria-label="Passwort anzeigen">👁</button></span></label>
                                    @if(setting('google_recaptcha_enabled'))<div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>@endif
                                    @if(setting('cloudflare_turnstile_enabled'))<x-turnstile />@endif
                                    <div class="hp-form-security-note"><i>!</i><span>Nach der Änderung werden alle anderen aktiven Sitzungen automatisch beendet.</span></div>
                                    <button class="hp-identity-button hp-identity-button--primary">Passwort aktualisieren</button>
                                </form>
                            </section>
                        </div>

                    @elseif($section === 'two-factor')
                        <section class="hp-identity-card">
                            <div class="hp-identity-card__head"><div><span>Zweiter Faktor</span><h2>Authenticator-Schutz</h2><p>Selbst mit deinem Passwort bleibt dein Konto geschützt.</p></div></div>
                            @if($forcedStaffTwoFactor)
                                <div class="hp-form-security-note"><i>!</i><span>Der Authenticator ist für alle Housekeeping-Berechtigten verpflichtend. Ohne bestätigte Einrichtung bleiben Website und Housekeeping auf diesen Bereich beschränkt.</span></div>
                            @endif
                            @if($twoFactorActive)
                                <div class="hp-security-success"><i>✓</i><div><strong>2FA ist aktiv</strong><p>Dein Konto verlangt bei neuen Anmeldungen einen zusätzlichen Code.</p></div></div>
                                @if($forcedStaffTwoFactor)
                                    <div class="hp-form-security-note"><i>!</i><span>Für Mitarbeiter ist der Zwei-Faktor-Schutz verpflichtend und kann nicht deaktiviert werden.</span></div>
                                @else
                                    <form action="{{ route('user.two-factor.disable') }}" method="POST" class="hp-identity-form">
                                        @csrf @method('DELETE')
                                        <label><span>Aktuelles Passwort</span><span class="hp-password-input"><input type="password" name="current_password" required autocomplete="current-password"><button type="button" data-password-toggle aria-label="Passwort anzeigen">👁</button></span><small>Die Deaktivierung wird erst nach erneuter Passwortbestätigung ausgeführt.</small></label>
                                        <button class="hp-identity-button hp-identity-button--danger">2FA deaktivieren</button>
                                    </form>
                                @endif
                            @elseif(auth()->user()->two_factor_secret)
                                <div class="hp-2fa-setup">
                                    <div class="hp-2fa-qr">{!! auth()->user()->twoFactorQrCodeSvg() !!}</div>
                                    <div><strong>Wiederherstellungscodes</strong><p>Bewahre diese Codes sicher auf.</p><code class="hp-sensitive-block">@foreach(auth()->user()->recoveryCodes() as $code){{ $code }}<br>@endforeach</code></div>
                                </div>
                                <form action="{{ route('two-factor.verify') }}" method="POST" class="hp-identity-form">@csrf<label><span>6-stelliger Code</span><input name="code" required inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6"></label><button class="hp-identity-button hp-identity-button--primary">2FA bestätigen</button></form>
                            @else
                                <div class="hp-identity-feature"><i>▰</i><div><strong>Mehr Schutz in wenigen Sekunden</strong><p>Bestätige zuerst dein aktuelles Passwort. Anschließend kannst du den QR-Code mit deiner Authenticator-App scannen.</p></div></div>
                                <form action="{{ route('user.two-factor.enable') }}" method="POST" class="hp-identity-form">
                                    @csrf
                                    <label><span>Aktuelles Passwort</span><span class="hp-password-input"><input type="password" name="current_password" required autocomplete="current-password"><button type="button" data-password-toggle aria-label="Passwort anzeigen">👁</button></span></label>
                                    <button class="hp-identity-button hp-identity-button--primary">2FA-Einrichtung starten</button>
                                </form>
                            @endif
                        </section>
                    @elseif($section === 'dashboard')
                        <section
                            class="hp-identity-card hp-dashboard-builder hp-dashboard-builder--simple"
                            data-dashboard-builder
                            data-save-url="{{ route('settings.dashboard.update') }}"
                            data-default-layout='@json($dashboardDefaultLayout)'
                            data-default-sizes='@json($dashboardDefaultSizes)'
                        >
                            <div class="hp-identity-card__head">
                                <div><span>Mein Habbo</span><h2>Was möchtest du auf deiner Startseite sehen?</h2><p>Die Seite besitzt jetzt eine feste, ruhige Anordnung. Du entscheidest nur noch, welche persönlichen Bereiche sichtbar sind.</p></div>
                                <a class="hp-identity-button hp-identity-button--ghost" href="{{ route('me.show') }}">Meine Seite öffnen</a>
                            </div>

                            <div class="hp-dashboard-overview" aria-label="Aktuelle Einstellungen für Mein Habbo">
                                <div><span>Sichtbar</span><strong data-dashboard-visible-count>{{ $dashboardVisibleCount }} von {{ $dashboardLayout->count() }}</strong><small>persönliche Bereiche</small></div>
                                <div><span>Startseite</span><strong data-dashboard-start-label>{{ $dashboardStartLabel }}</strong><small>nach dem Login</small></div>
                                <div><span>Darstellung</span><strong>Persönlich</strong><small>Farbe und Lesbarkeit</small></div>
                            </div>

                            <div class="hp-dashboard-builder__toolbar">
                                <label class="hp-dashboard-start-card"><span>Startseite nach Login</span><select data-dashboard-start><option value="dashboard" @selected($preference->default_start_page === 'dashboard')>Mein Habbo</option><option value="community" @selected($preference->default_start_page === 'community')>Community</option><option value="news" @selected($preference->default_start_page === 'news')>News</option><option value="events" @selected($preference->default_start_page === 'events')>Eventplan</option><option value="hotel" @selected($preference->default_start_page === 'hotel')>Direkt ins Hotel</option></select><small>Die Auswahl kann jederzeit geändert werden.</small></label>
                                <div class="hp-dashboard-builder__actions">
                                    <button class="hp-identity-button hp-identity-button--ghost" type="button" data-dashboard-reset>Alle Bereiche anzeigen</button>
                                    <button class="hp-identity-button hp-identity-button--primary" type="button" data-dashboard-save>Auswahl speichern</button>
                                </div>
                            </div>

                            <div class="hp-dashboard-visibility-grid" data-dashboard-list>
                                @foreach($dashboardLayout as $widgetKey)
                                    @php($widget = $widgets[$widgetKey] ?? null)
                                    @continue(!$widget)
                                    @php($isWidgetHidden = $dashboardHidden->contains($widgetKey))
                                    <article data-widget="{{ $widgetKey }}" data-default-size="{{ $widget['default_size'] }}" class="{{ $isWidgetHidden ? 'is-hidden' : '' }}">
                                        <div class="hp-dashboard-widget-copy"><span class="hp-dashboard-widget-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><strong>{{ $widget['label'] }}</strong><small>{{ $widget['description'] }}</small></div></div>
                                        <label class="hp-switch"><input type="checkbox" data-widget-visible @checked(!$isWidgetHidden)><i></i><span data-widget-visibility-label>{{ $isWidgetHidden ? 'Ausgeblendet' : 'Sichtbar' }}</span></label>
                                        <input type="hidden" value="{{ $widget['default_size'] }}" data-widget-size>
                                    </article>
                                @endforeach
                            </div>
                            <div class="hp-dashboard-save-status" data-dashboard-status role="status" aria-live="polite">Keine ungespeicherten Änderungen.</div>
                        </section>

                    @elseif($section === 'security')
                        <div class="hp-identity-stack">
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Schutzstatus</span><h2>{{ $securityScore['score'] }}% Sicherheit</h2><p>{{ $securityScore['active'] }} von {{ $securityScore['total'] }} Schutzmaßnahmen sind aktiv.</p></div><a class="hp-identity-button hp-identity-button--primary" href="{{ route('settings.two-factor') }}">2FA verwalten</a></div>
                                <div class="hp-security-checks hp-security-checks--grid">@foreach($securityScore['checks'] as $check)<div class="{{ $check['active'] ? 'is-active' : '' }}"><i>{{ $check['active'] ? '✓' : '!' }}</i><span>{{ $check['label'] }}</span></div>@endforeach</div>
                            </section>

                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Aktive Sitzungen</span><h2>Wo du angemeldet bist</h2></div><form method="POST" action="{{ route('settings.sessions.revoke-others') }}">@csrf @method('DELETE')<button class="hp-text-button">Alle anderen beenden</button></form></div>
                                <div class="hp-device-list">
                                    @forelse($sessions as $session)
                                        <article><i>{{ $session->is_current ? '●' : '◉' }}</i><div><strong>{{ $session->browser }} auf {{ $session->platform }}</strong><small class="hp-sensitive-session">{{ $streamerMode ? 'IP ausgeblendet' : $session->ip_address }} · {{ $session->last_activity->locale('de')->diffForHumans() }}</small></div>@if($session->is_current)<b>Dieses Gerät</b>@else<form method="POST" action="{{ route('settings.sessions.revoke', $session->id) }}">@csrf @method('DELETE')<button>Beenden</button></form>@endif</article>
                                    @empty<div class="hp-identity-empty"><strong>Keine Sitzungen gefunden</strong></div>@endforelse
                                </div>
                            </section>

                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Geräteerkennung</span><h2>Erkannte Geräte</h2><p>Ein langlebiger, sicherer Geräte-Token verhindert wiederholte Fehlalarme im selben Browser.</p></div></div>
                                <div class="hp-device-list">
                                    @forelse($devices as $device)
                                        @php($isCurrentDevice = $currentDevice && (int) $currentDevice->id === (int) $device->id)
                                        <article><i>▣</i><div><strong>{{ $device->label }}</strong><small class="hp-sensitive-device">{{ $streamerMode ? 'Standort ausgeblendet' : ($device->region ?: 'Region nicht verfügbar') }} · zuletzt {{ $device->last_seen_at?->locale('de')->diffForHumans() }}</small><span class="hp-device-state {{ $device->trusted_at ? 'is-trusted' : 'is-untrusted' }}">{{ $isCurrentDevice ? 'Dieses Gerät · ' : '' }}{{ $device->trusted_at ? 'Vertrauenswürdig' : 'Nicht vertrauenswürdig' }}</span></div><form method="POST" action="{{ route('settings.devices.trust', $device) }}">@csrf @method('PATCH')<button class="{{ $device->trusted_at ? 'is-trusted' : '' }}">{{ $device->trusted_at ? 'Vertrauen entfernen' : 'Vertrauen' }}</button></form>@unless($isCurrentDevice)<form method="POST" action="{{ route('settings.devices.delete', $device) }}">@csrf @method('DELETE')<button>Entfernen</button></form>@endunless</article>
                                    @empty<div class="hp-identity-empty"><strong>Noch keine Geräte erfasst</strong></div>@endforelse
                                </div>
                            </section>

                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Sicherheitsverlauf</span><h2>Letzte Ereignisse</h2></div></div>
                                <div class="hp-security-timeline">@forelse($securityEvents as $event)@php($eventCount = (int) ($event->duplicate_count ?? 1))<article><i></i><div><strong>{{ $event->title }}</strong><p>{{ $event->description }}</p><small class="hp-sensitive-session">{{ $eventCount > 1 ? $eventCount . ' Ereignisse · ' : '' }}{{ $event->created_at?->locale('de')->translatedFormat('d. F Y, H:i') }} Uhr · {{ $streamerMode ? 'IP ausgeblendet' : $event->ip_address }}</small></div></article>@empty<div class="hp-identity-empty"><strong>Keine Sicherheitsereignisse</strong></div>@endforelse</div>
                            </section>
                        </div>

                    @elseif($section === 'profile')
                        <form
                            method="POST"
                            action="{{ route('settings.preferences.update', 'profile') }}"
                            class="hp-identity-stack"
                            data-profile-customization-form
                        >
                            @csrf
                            @method('PATCH')

                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head">
                                    <div>
                                        <span>Genesis Profilgestaltung</span>
                                        <h2>Dein öffentlicher Auftritt</h2>
                                        <p>Alle Änderungen werden nach dem Speichern direkt auf deinem öffentlichen Profil verwendet.</p>
                                    </div>
                                    <a class="hp-text-button" href="{{ route('profile.show', $user->username) }}" target="_blank" rel="noopener">
                                        Profil öffnen
                                    </a>
                                </div>

                                <div class="hp-profile-customizer-grid">
                                    <div
                                        class="hp-profile-live-preview"
                                        data-profile-preview
                                        data-banner="{{ $profileBanner }}"
                                        style="--profile-preview-accent: {{ $profileAccent }};"
                                    >
                                        <div class="hp-profile-live-preview__glow"></div>
                                        <span class="hp-profile-live-preview__avatar">
                                            <img src="{{ $avatarUrl }}" alt="Avatar von {{ $user->username }}">
                                        </span>
                                        <div class="hp-profile-live-preview__copy">
                                            <small>Öffentliches Profil</small>
                                            <strong>{{ $user->username }}</strong>
                                            <b>{{ $user->motto ?: 'Habbo – Dreaming is so easy!' }}</b>
                                            <p data-profile-preview-bio>
                                                {{ old('bio', $profile['bio'] ?? '') ?: 'Noch keine persönliche Beschreibung hinterlegt.' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="hp-identity-form hp-profile-customizer-fields">
                                        <label>
                                            <span>Profil-Biografie</span>
                                            <textarea
                                                name="bio"
                                                rows="6"
                                                maxlength="600"
                                                data-profile-bio
                                                placeholder="Erzähle der Community etwas über dich …"
                                            >{{ old('bio', $profile['bio'] ?? '') }}</textarea>
                                            <small><b data-profile-bio-count>0</b>/600 Zeichen · HTML wird nicht übernommen.</small>
                                        </label>

                                        <label>
                                            <span>Akzentfarbe</span>
                                            <div class="hp-profile-accent-control">
                                                <input
                                                    type="color"
                                                    name="accent"
                                                    value="{{ old('accent', $profileAccent) }}"
                                                    data-profile-accent
                                                    aria-label="Profil-Akzentfarbe"
                                                >
                                                <div class="hp-profile-accent-presets">
                                                    @foreach(['#8edb32', '#42d6c5', '#4aa7ff', '#9d7cff', '#ff7da8', '#f0b941'] as $presetAccent)
                                                        <button
                                                            type="button"
                                                            data-profile-accent-preset="{{ $presetAccent }}"
                                                            style="--preset-accent: {{ $presetAccent }};"
                                                            aria-label="Akzentfarbe {{ $presetAccent }}"
                                                        ></button>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <small>Die Farbe steuert Ringe, Buttons, Statusflächen und Kartenakzente.</small>
                                        </label>
                                    </div>
                                </div>
                            </section>

                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head">
                                    <div>
                                        <span>Bannerstil</span>
                                        <h2>Wähle die Wirkung deines Profils</h2>
                                        <p>Der Aufbau bleibt gleich, aber Licht, Tiefe und Fokus verändern sich.</p>
                                    </div>
                                </div>

                                <div class="hp-choice-grid hp-profile-banner-choices">
                                    @foreach([
                                        'genesis' => ['Genesis', 'Prime-Grün, Tiefenlicht und der bekannte Kreisfokus.'],
                                        'aurora' => ['Aurora', 'Lebendigere Lichtflächen und ein stärkerer Farbübergang.'],
                                        'minimal' => ['Minimal', 'Ruhiger, flacher und mit weniger dekorativen Effekten.'],
                                    ] as $bannerKey => $bannerOption)
                                        <label class="hp-choice-card hp-profile-banner-choice" data-banner-choice="{{ $bannerKey }}">
                                            <input
                                                type="radio"
                                                name="banner_style"
                                                value="{{ $bannerKey }}"
                                                @checked(old('banner_style', $profileBanner) === $bannerKey)
                                            >
                                            <i></i>
                                            <span class="hp-profile-banner-choice__sample"></span>
                                            <strong>{{ $bannerOption[0] }}</strong>
                                            <small>{{ $bannerOption[1] }}</small>
                                        </label>
                                    @endforeach
                                </div>
                            </section>

                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head">
                                    <div>
                                        <span>Badge-Showcase</span>
                                        <h2>Deine wichtigsten Badges</h2>
                                        <p>Wähle bis zu acht Badges. Ohne Auswahl übernimmt Habbo automatisch deine ersten acht sichtbaren Badges.</p>
                                    </div>
                                    <b><span data-profile-badge-count>{{ count($selectedProfileBadges) }}</span>/8 gewählt</b>
                                </div>

                                @if($profileBadges->isNotEmpty())
                                    <div class="hp-profile-badge-picker" data-profile-badge-picker>
                                        @foreach($profileBadges as $badge)
                                            @php($badgeCode = (string) $badge->badge_code)
                                            <label title="{{ $badgeCode }}">
                                                <input
                                                    type="checkbox"
                                                    name="featured_badges[]"
                                                    value="{{ $badgeCode }}"
                                                    @checked(in_array($badgeCode, $selectedProfileBadges, true))
                                                >
                                                <span>
                                                    <img
                                                        src="{{ $profileBadgePath }}/{{ rawurlencode($badgeCode) }}.gif"
                                                        alt="{{ $badgeCode }}"
                                                        loading="lazy"
                                                        onerror="this.closest('label').classList.add('has-broken-image');this.remove();"
                                                    >
                                                    <b>{{ $badgeCode }}</b>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="hp-profile-badge-status" data-profile-badge-status>
                                        {{ count($selectedProfileBadges) > 0 ? 'Die gewählten Badges werden in dieser Reihenfolge priorisiert.' : 'Automatische Auswahl ist aktiv.' }}
                                    </p>
                                @else
                                    <div class="hp-identity-empty">
                                        <i>★</i>
                                        <strong>Noch keine Badges vorhanden</strong>
                                        <p>Sobald du Badges besitzt, kannst du sie hier für dein Profil auswählen.</p>
                                    </div>
                                @endif
                            </section>

                            <section class="hp-identity-card hp-identity-card--compact-info">
                                <div class="hp-toggle-list">
                                    <label>
                                        <span>
                                            <strong>Gästebuch aktivieren</strong>
                                            <small>Andere eingeloggte Bewohner dürfen kurze Nachrichten auf deinem Profil hinterlassen.</small>
                                        </span>
                                        <span class="hp-switch">
                                            <input
                                                type="checkbox"
                                                name="guestbook_enabled"
                                                value="1"
                                                @checked(old('guestbook_enabled', $profile['guestbook_enabled'] ?? true))
                                            >
                                            <i></i>
                                        </span>
                                    </label>
                                </div>

                                <div class="hp-profile-customizer-actions">
                                    <span>Privatsphäre und Sichtbarkeit werden weiterhin getrennt im Bereich „Privatsphäre“ verwaltet.</span>
                                    <button class="hp-identity-button hp-identity-button--primary" type="submit">
                                        Profilgestaltung speichern
                                    </button>
                                </div>
                            </section>
                        </form>

                    @elseif($section === 'privacy')
                        <form method="POST" action="{{ route('settings.preferences.update', 'privacy') }}" class="hp-identity-stack" data-privacy-form>@csrf @method('PATCH')
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Voreinstellung</span><h2>Wie sichtbar möchtest du sein?</h2></div></div>
                                <div class="hp-choice-grid hp-choice-grid--4">
                                    @foreach(['public' => ['Öffentlich', 'Dein Profil ist für alle sichtbar.'], 'friends' => ['Nur Freunde', 'Persönliche Inhalte bleiben im Freundeskreis.'], 'private' => ['Privat', 'Nur du siehst deine persönlichen Inhalte.'], 'custom' => ['Benutzerdefiniert', 'Du hast einzelne Regeln selbst angepasst.']] as $key => $option)
                                        <label class="hp-choice-card"><input type="radio" name="preset" value="{{ $key }}" @checked(($privacy['preset'] ?? 'public') === $key)><i></i><strong>{{ $option[0] }}</strong><small>{{ $option[1] }}</small></label>
                                    @endforeach
                                </div>
                                <input type="hidden" name="profile_visibility" value="{{ $privacy['profile_visibility'] ?? 'public' }}" data-profile-visibility>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Profildetails</span><h2>Was andere sehen dürfen</h2></div></div>
                                <div class="hp-toggle-list">
                                    @foreach(['show_online_status' => ['Online-Status', 'Zeigt, ob du gerade im Hotel bist.'], 'show_last_seen' => ['Letzte Aktivität', 'Zeigt, wann du zuletzt online warst.'], 'show_friends' => ['Freundesliste', 'Erlaubt anderen, deine Freunde zu sehen.'], 'show_rooms' => ['Räume', 'Zeigt deine öffentlichen Räume.'], 'show_photos' => ['Fotos', 'Zeigt deine Community-Fotos.'], 'show_activities' => ['Aktivitäten', 'Zeigt deine öffentlichen Community-Aktivitäten.'], 'show_rank' => ['Rang', 'Zeigt deinen Hotelrang.'], 'show_join_date' => ['Beitrittsdatum', 'Zeigt, seit wann du dabei bist.'], 'searchable' => ['Suche & Ranglisten', 'Dein Profil kann gefunden werden.']] as $key => $option)
                                        <label><span><strong>{{ $option[0] }}</strong><small>{{ $option[1] }}</small></span><span class="hp-switch"><input type="checkbox" name="{{ $key }}" value="1" @checked($privacy[$key] ?? true)><i></i></span></label>
                                    @endforeach
                                </div>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Kontakt</span><h2>Wer dich erreichen darf</h2></div></div>
                                <div class="hp-identity-form">
                                    <label><span>Freundschaftsanfragen auf der Website</span><select name="friend_requests"><option value="everyone" @selected(($privacy['friend_requests'] ?? '') === 'everyone')>Alle</option><option value="friends_of_friends" @selected(($privacy['friend_requests'] ?? '') === 'friends_of_friends')>Freunde von Freunden</option><option value="nobody" @selected(($privacy['friend_requests'] ?? '') === 'nobody')>Niemand</option></select><small>Diese Auswahl wird beim Anfrage-Button auf öffentlichen Profilen direkt durchgesetzt.</small></label>
                                </div>
                                <div class="hp-privacy-client-note">
                                    <i>☁</i>
                                    <div><strong>Raumeinladungen, Handel und Flüstern</strong><small>Diese Regeln gehören zum Nitro-Client und werden deshalb getrennt in der Client Cloud verwaltet.</small></div>
                                    <a href="{{ route('settings.client-cloud') }}">Client Cloud öffnen</a>
                                </div>
                                <button class="hp-identity-button hp-identity-button--primary">Privatsphäre speichern</button>
                            </section>
                        </form>

                    @elseif($section === 'notifications')
                        <div class="hp-identity-stack">
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Benachrichtigungszentrale</span><h2>Aktuelle Hinweise</h2><p>Alles, was im Menü gezählt wird, findest du hier.</p></div>@if($unreadNotifications)<form method="POST" action="{{ route('settings.notifications.read') }}">@csrf<button class="hp-text-button">Alle gelesen</button></form>@endif</div>
                                <div class="hp-prime-notifications hp-prime-notifications--compact">
                                    @forelse($primeNotifications->take(8) as $notification)
                                        <a class="{{ $notification->read_at ? '' : 'is-unread' }}" href="{{ $notification->url ?: route('settings.notifications') }}"><i>{{ $notification->type === 'security' ? '▰' : '◒' }}</i><span><strong>{{ $notification->title }}</strong><small>{{ $notification->body }}</small><em>{{ $notification->created_at?->locale('de')->diffForHumans() }}</em></span></a>
                                    @empty
                                        <div class="hp-identity-empty"><i>✓</i><strong>Keine offenen Hinweise</strong><p>Sobald ein Hinweis gezählt wird, erscheint er auch in dieser Liste.</p></div>
                                    @endforelse
                                </div>
                            </section>
                            <form method="POST" action="{{ route('settings.preferences.update', 'notifications') }}" class="hp-identity-stack">@csrf @method('PATCH')
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Kanäle</span><h2>Was dich wie erreicht</h2><p>Website, E-Mail und Discord können pro Thema getrennt gesteuert werden.</p></div></div>
                                <div class="hp-channel-matrix">
                                    <div class="hp-channel-matrix__head"><span>Thema</span><b>Website</b><b>E-Mail</b><b>Discord</b></div>
                                    @foreach(['support' => ['Supportantworten', 'Neue Antworten auf deine Hilferufe und Bewerbungsstatus.'], 'events' => ['Events', 'Automatische Erinnerungen vor veröffentlichten Terminen.'], 'friends' => ['Freunde', 'Neue Freundschaftsanfragen und persönliche Online-Automationen.'], 'news' => ['Neuigkeiten', 'Neue veröffentlichte Hotel-News.'], 'security' => ['Sicherheit', 'Neue Geräte und wichtige Kontoereignisse.']] as $key => $option)
                                        <div><span><strong>{{ $option[0] }}</strong><small>{{ $option[1] }}</small></span>
                                            @foreach(['website', 'email', 'discord'] as $channel)
                                                @php($available = $channel === 'website' || ($channel === 'email' ? $emailChannelAvailable : $discordChannelAvailable))
                                                <label class="hp-switch hp-switch--solo {{ $available ? '' : 'is-disabled' }}" title="{{ $available ? '' : ($channel === 'email' ? 'Bestätige zuerst deine E-Mail-Adresse.' : (($discordNeedsTest ?? false) ? 'Sende zuerst eine erfolgreiche Discord-Testnachricht.' : 'Verbinde Discord und konfiguriere den Benachrichtigungs-Bot.')) }}"><input type="checkbox" name="{{ $key }}_{{ $channel }}" value="1" @checked($available && ($notificationSettings[$key][$channel] ?? false)) @disabled(!$available)><i></i></label>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                                <div class="hp-channel-availability"><span class="{{ $emailChannelAvailable ? 'is-ready' : '' }}">E-Mail: {{ $emailChannelAvailable ? 'bereit' : 'Mailversand oder Bestätigung fehlt' }}</span><span class="{{ $discordStatusClass }}">Discord: {{ $discordStatusText }}</span></div>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Timing</span><h2>Erinnerungen und Ruhezeiten</h2><p>Event-Erinnerungen werden automatisch über die oben gewählten Event-Kanäle ausgelöst, solange du auf Habbo angemeldet bist.</p></div></div>
                                <div class="hp-identity-form hp-identity-form--columns">
                                    <label><span>Event-Erinnerung</span><select name="event_reminder_minutes">@foreach([5,15,30,60,120] as $minute)<option value="{{ $minute }}" @selected((int)($notificationSettings['event_reminder_minutes'] ?? 15) === $minute)>{{ $minute }} Minuten vorher</option>@endforeach</select></label>
                                    <label><span>Ruhezeit ab</span><input type="time" name="quiet_hours_from" value="{{ $notificationSettings['quiet_hours_from'] ?? '22:00' }}"></label>
                                    <label><span>Ruhezeit bis</span><input type="time" name="quiet_hours_until" value="{{ $notificationSettings['quiet_hours_until'] ?? '08:00' }}"></label>
                                </div>
                                <label class="hp-inline-toggle"><span><strong>Ruhezeiten aktivieren</strong><small>E-Mail und Discord werden für normale Hinweise zwischengespeichert und nach der Ruhezeit bei deinem nächsten Besuch zugestellt. Website-Hinweise bleiben sichtbar; Sicherheit und Support werden weiterhin sofort zugestellt.</small></span><span class="hp-switch"><input type="checkbox" name="quiet_hours_enabled" value="1" @checked($notificationSettings['quiet_hours_enabled'] ?? false)><i></i></span></label>
                                <button class="hp-identity-button hp-identity-button--primary">Benachrichtigungen speichern</button>
                            </section>
                            </form>
                        </div>

                    @elseif($section === 'appearance')
                        <form method="POST" action="{{ route('settings.preferences.update', 'appearance') }}" class="hp-identity-stack" data-prime-theme-form style="--prime-editor-accent: {{ old('accent_color', $siteAccent) }}">@csrf @method('PATCH')
                            <section class="hp-identity-card hp-theme-studio">
                                <div class="hp-identity-card__head">
                                    <div><span>Prime Design System</span><h2>Deine Website-Farbe</h2><p>@if($seasonalState['applied']) Aktuell ist das Saisondesign „{{ $activeSeasonalTheme['label'] ?? 'Saison' }}“ aktiv. Hier bearbeitest du nur deine gespeicherte Default-Farbe; die laufende Saison bleibt während der Vorschau erhalten. @else Diese Akzentfarbe gehört zu deinem Default-Design und bleibt auch während einer Saison unverändert gespeichert. @endif</p></div>
                                    <strong class="hp-theme-studio__value" data-prime-theme-value>{{ mb_strtoupper($siteAccent) }}</strong>
                                </div>
                                <div class="hp-theme-studio__layout">
                                    <div>
                                        <div class="hp-theme-presets" role="list" aria-label="Farbauswahl">
                                            @foreach($accentPresets as $presetKey => $preset)
                                                @php($presetColor = mb_strtolower((string) ($preset['color'] ?? '#8edb32')))
                                                <button type="button" role="listitem" class="hp-theme-preset {{ $siteAccent === $presetColor ? 'is-active' : '' }}" data-prime-theme-preset="{{ $presetColor }}" style="--preset-color: {{ $presetColor }}">
                                                    <i></i><span>{{ $preset['label'] ?? ucfirst($presetKey) }}</span><b>✓</b>
                                                </button>
                                            @endforeach
                                        </div>
                                        <label class="hp-theme-custom">
                                            <span><strong>Eigene Farbe</strong><small>Wähle einen individuellen HEX-Farbton. Der Kontrast des Buttontexts wird automatisch angepasst.</small></span>
                                            <span class="hp-theme-custom__control"><input type="color" name="accent_color" value="{{ old('accent_color', $siteAccent) }}" data-prime-theme-input><code data-prime-theme-code>{{ mb_strtoupper(old('accent_color', $siteAccent)) }}</code></span>
                                        </label>
                                    </div>
                                    <div class="hp-theme-preview" data-prime-theme-preview style="--preview-accent: {{ $siteAccent }}">
                                        <span class="hp-theme-preview__eyebrow">Live-Vorschau</span>
                                        <div class="hp-theme-preview__nav"><i></i><strong>Prime Navigation</strong><span>Aktiv</span></div>
                                        <article><small>Dein Dashboard</small><h3>So sieht dein Habbo aus.</h3><p>Akzente, Fortschritt und aktive Elemente folgen zentral deinem gewählten Farbton.</p><button type="button">Prime-Aktion</button></article>
                                        <div class="hp-theme-preview__status"><i></i><span><strong>Hotel erreichbar</strong><small>Farbe + Symbol bleiben verständlich.</small></span></div>
                                    </div>
                                </div>
                            </section>
                            <section class="hp-identity-card hp-seasonal-setting {{ $seasonalState['applied'] ? 'is-applied' : '' }}">
                                <div class="hp-identity-card__head">
                                    <div><span>Saisonale Gestaltung</span><h2>Saisondesigns verwenden</h2><p>Aktiviere freiwillige Hotel-Saisons. Endet eine Aktion, erscheint automatisch wieder dein persönliches Default-Design.</p></div>
                                    <strong class="hp-seasonal-setting__status {{ $seasonalDesignsEnabled ? 'is-ready' : '' }}">{{ $seasonalStatusText }}</strong>
                                </div>
                                @if($activeSeasonalTheme)
                                    <div class="hp-seasonal-setting__preview" style="background-image:linear-gradient(90deg,rgba(3,8,7,.92),rgba(3,8,7,.42)),url('{{ asset($activeSeasonalTheme['background']) }}')">
                                        <img src="{{ asset($activeSeasonalTheme['logo']) }}" alt="{{ $activeSeasonalTheme['label'] }}-Logo">
                                        <div><small>Aktuell angeboten</small><strong>{{ $activeSeasonalTheme['label'] }}</strong><span>{{ $activeSeasonalTheme['description'] }}</span></div>
                                    </div>
                                @else
                                    <div class="hp-seasonal-setting__empty"><i>✦</i><span><strong>Momentan ist keine Saison aktiv</strong><small>Du kannst die Automatik trotzdem vorbereiten; das nächste veröffentlichte Design wird dann automatisch verwendet.</small></span></div>
                                @endif
                                <label class="hp-inline-toggle hp-seasonal-setting__toggle">
                                    <span><strong>Saisondesigns automatisch verwenden</strong><small>Ist diese Option aktiv, wechselst du automatisch auf das im Housekeeping veröffentlichte Design. Ausschalten bringt dich sofort zu deinen gespeicherten Farben zurück.</small></span>
                                    <span class="hp-switch"><input type="checkbox" name="seasonal_designs_enabled" value="1" @checked($seasonalDesignsEnabled)><i></i></span>
                                </label>
                            </section>
                            <section class="hp-identity-card hp-design-inventory">
                                <div class="hp-identity-card__head"><div><span>Deine Sammlung</span><h2>Meine Designs</h2><p>Diese Designs gehören dauerhaft dir. Eine aktive Hotel-Saison hat nur vorübergehend Vorrang.</p></div><strong class="hp-seasonal-setting__status is-ready">{{ $collectibleDesigns->count() }} gesammelt</strong></div>
                                @if($collectibleDesigns->isEmpty())
                                    <div class="hp-seasonal-setting__empty"><i>✦</i><span><strong>Deine Sammlung ist noch leer</strong><small>Event-Geschenke und gekaufte Designs erscheinen künftig hier.</small></span></div>
                                @else
                                    <div class="hp-design-inventory__grid">
                                        @foreach($collectibleDesigns as $ownership)
                                            @php($design = $ownership->design)
                                            @if($design)
                                            <article class="hp-design-inventory__card {{ $ownership->equipped_at ? 'is-active' : '' }}">
                                                <span>{{ $design->source_label }}</span><strong>{{ $design->name }}</strong><small>{{ $design->description }}</small>
                                                @if($ownership->equipped_at)
                                                    <button class="hp-identity-button" type="submit" form="hp-design-unequip">Aktiv · Default nutzen</button>
                                                @else
                                                    <button class="hp-identity-button hp-identity-button--primary" type="submit" form="hp-design-equip-{{ $ownership->id }}">Aktivieren</button>
                                                @endif
                                            </article>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Website</span><h2>Größe und Dichte</h2><p>Die Farbauswahl verändert die Marke, diese Optionen steuern den Platzbedarf und die Lesbarkeit.</p></div></div>
                                <div class="hp-identity-form hp-identity-form--columns">
                                    <label><span>Dichte</span><select name="density"><option value="compact" @selected(($appearance['density'] ?? '') === 'compact')>Kompakt</option><option value="comfortable" @selected(($appearance['density'] ?? 'comfortable') === 'comfortable')>Komfortabel</option><option value="spacious" @selected(($appearance['density'] ?? '') === 'spacious')>Großzügig</option></select></label>
                                    <label><span>Schriftgröße</span><select name="font_size"><option value="small" @selected(($appearance['font_size'] ?? '') === 'small')>Klein</option><option value="normal" @selected(($appearance['font_size'] ?? 'normal') === 'normal')>Normal</option><option value="large" @selected(($appearance['font_size'] ?? '') === 'large')>Groß</option></select></label>
                                    <label><span>Kontrast</span><select name="contrast"><option value="normal" @selected(($appearance['contrast'] ?? 'normal') === 'normal')>Normal</option><option value="high" @selected(($appearance['contrast'] ?? '') === 'high')>Hoch</option></select></label>
                                </div>
                                <div class="hp-toggle-list">
                                    @foreach(['background_effects' => ['Hintergrundeffekte', 'Atmosphärische Prime-Effekte anzeigen.'], 'remember_last_area' => ['Letzten Bereich merken', 'Nach dem nächsten Login den zuletzt besuchten Hauptbereich öffnen.']] as $key => $option)<label><span><strong>{{ $option[0] }}</strong><small>{{ $option[1] }}</small></span><span class="hp-switch"><input type="checkbox" name="{{ $key }}" value="1" @checked($appearance[$key] ?? false)><i></i></span></label>@endforeach
                                </div>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Barrierefreiheit</span><h2>Komfort ohne Kompromisse</h2></div></div>
                                <div class="hp-toggle-list">
                                    @foreach(['reduced_motion' => ['Bewegung reduzieren', 'Animationen und Übergänge minimieren.'], 'strong_focus' => ['Stärkere Fokusmarkierung', 'Tastaturnavigation deutlicher hervorheben.'], 'underline_links' => ['Links unterstreichen', 'Links auch ohne Farbe klar erkennen.'], 'color_independent_status' => ['Status ohne Farbabhängigkeit', 'Online- und Eventstatus zusätzlich mit eindeutigen Symbolen kennzeichnen.'], 'simplified_ui' => ['Vereinfachte Oberfläche', 'Dekorative Elemente reduzieren.'], 'screenreader_labels' => ['Erweiterte Screenreader-Hinweise', 'Sprunglink und zusätzliche Namen für geeignete Bedienelemente ergänzen.']] as $key => $option)<label><span><strong>{{ $option[0] }}</strong><small>{{ $option[1] }}</small></span><span class="hp-switch"><input type="checkbox" name="{{ $key }}" value="1" @checked($accessibility[$key] ?? false)><i></i></span></label>@endforeach
                                </div>
                                <button class="hp-identity-button hp-identity-button--primary">Design und Darstellung speichern</button>
                            </section>
                        </form>
                        <form id="hp-design-unequip" method="POST" action="{{ route('settings.designs.unequip') }}" class="hp-design-inventory__action">@csrf</form>
                        @foreach($collectibleDesigns as $ownership)
                            @if($ownership->design && ! $ownership->equipped_at)
                                <form id="hp-design-equip-{{ $ownership->id }}" method="POST" action="{{ route('settings.designs.equip', $ownership) }}" class="hp-design-inventory__action">@csrf</form>
                            @endif
                        @endforeach

                    @elseif($section === 'automations')
                        <div class="hp-identity-stack">
                            <section class="hp-identity-card hp-automation-builder">
                                <div class="hp-identity-card__head"><div><span>Wenn → Dann</span><h2>Neue Automation</h2><p>Wähle einen Auslöser und die Kanäle, über die Habbo dich informiert.</p></div></div>
                                <form method="POST" action="{{ route('settings.automations.store') }}" data-automation-form>@csrf
                                    <div class="hp-automation-flow">
                                        <label><span>Wenn</span><select name="trigger_key" data-automation-trigger><option value="support_reply">ein Supportticket beantwortet wird</option><option value="event_starts">ein Event bald beginnt</option><option value="room_popular">ein Raum beliebt wird</option><option value="friend_online">ein bestimmter Freund online kommt</option><option value="news_category">eine passende News erscheint</option><option value="unknown_device">ein unbekanntes Gerät erkannt wird</option></select></label>
                                        <i>→</i>
                                        <div><span>Dann</span><div class="hp-automation-actions"><label><input type="checkbox" name="action_website" value="1" checked> Website</label><label class="{{ $emailChannelAvailable ? '' : 'is-disabled' }}" title="{{ $emailChannelAvailable ? '' : 'E-Mail-Adresse noch nicht bestätigt' }}"><input type="checkbox" name="action_email" value="1" @disabled(!$emailChannelAvailable)> E-Mail</label><label class="{{ $discordChannelAvailable ? '' : 'is-disabled' }}" title="{{ $discordChannelAvailable ? '' : 'Discord-Benachrichtigungen noch nicht verfügbar' }}"><input type="checkbox" name="action_discord" value="1" @disabled(!$discordChannelAvailable)> Discord</label></div></div>
                                    </div>
                                    <div class="hp-automation-conditions">
                                        <label data-condition="event_starts"><span>Erinnerung</span><select name="minutes"><option value="5">5 Minuten vorher</option><option value="15" selected>15 Minuten vorher</option><option value="30">30 Minuten vorher</option><option value="60">60 Minuten vorher</option></select></label>
                                        <label data-condition="room_popular"><span>Raum</span><select name="room_id"><option value="">Raum wählen</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach</select></label>
                                        <label data-condition="room_popular"><span>Ab Besuchern</span><input type="number" name="threshold" value="10" min="1"></label>
                                        <label data-condition="friend_online"><span>Freund</span><select name="friend_id"><option value="">Freund wählen</option>@foreach($friends as $friend)<option value="{{ $friend->id }}">{{ $friend->username }}</option>@endforeach</select></label>
                                        <label data-condition="news_category"><span>Stichwort oder Kategorie</span><input name="keyword" placeholder="z. B. Update oder Event"></label>
                                    </div>
                                    <label class="hp-automation-name"><span>Name deiner Automation</span><input name="name" required maxlength="120" placeholder="z. B. Event-Erinnerung"></label>
                                    <button class="hp-identity-button hp-identity-button--primary">Automation aktivieren</button>
                                </form>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Aktive Regeln</span><h2>Deine Automationen</h2></div><b>{{ $automationRules->where('enabled', true)->count() }} aktiv</b></div>
                                <div class="hp-automation-list">
                                    @forelse($automationRules as $rule)
                                        <article class="{{ $rule->enabled ? 'is-active' : '' }}"><i>⚡</i><div><strong>{{ $rule->name }}</strong><small>{{ str_replace('_', ' ', $rule->trigger_key) }} · zuletzt {{ $rule->last_fired_at?->locale('de')->diffForHumans() ?: 'noch nie' }}</small></div><form method="POST" action="{{ route('settings.automations.toggle', $rule) }}">@csrf @method('PATCH')<button>{{ $rule->enabled ? 'Pausieren' : 'Aktivieren' }}</button></form><form method="POST" action="{{ route('settings.automations.delete', $rule) }}">@csrf @method('DELETE')<button>Löschen</button></form></article>
                                    @empty<div class="hp-identity-empty"><i>⚡</i><strong>Noch keine Automation</strong><p>Baue deine erste persönliche Regel.</p></div>@endforelse
                                </div>
                            </section>
                        </div>

                    @elseif($section === 'connections')
                        <section class="hp-identity-card">
                            <div class="hp-identity-card__head"><div><span>Discord</span><h2>Habbo mit Discord verbinden</h2><p>Zeige deine verknüpfte Identität und erhalte auf Wunsch wichtige Hinweise per Discord.</p></div><b class="hp-discord-mark">Discord</b></div>
                            @if($preference->discord_user_id)
                                <div class="hp-connection-card is-connected">
                                    <span class="hp-connection-avatar">@if($preference->discord_avatar)<img src="https://cdn.discordapp.com/avatars/{{ $preference->discord_user_id }}/{{ $preference->discord_avatar }}.png" alt="">@else D @endif</span>
                                    <div class="hp-sensitive-discord"><small>Verbunden als</small><strong>{{ $streamerMode ? 'Discord-Konto' : $preference->discord_username }}</strong><span>{{ $streamerMode ? 'Identität ausgeblendet' : 'ID ' . $preference->discord_user_id }}</span></div><em>Verbunden</em>
                                </div>
                                <div class="hp-discord-state">
                                    @if(!($discordBotConfigured ?? false))
                                        <div class="hp-discord-state__box is-warning"><i>!</i><span><strong>Bot noch nicht bereit</strong><small>Die OAuth-Verknüpfung funktioniert. Für Nachrichten fehlt noch <code>DISCORD_BOT_TOKEN</code>.</small></span></div>
                                    @elseif($discordChannelAvailable ?? false)
                                        <div class="hp-discord-state__box"><i>✓</i><span><strong>Discord-Nachrichten sind bereit</strong><small>Die letzte Testnachricht wurde erfolgreich zugestellt. Dieser Kanal kann für Benachrichtigungen verwendet werden.</small></span></div>
                                    @elseif($discordNeedsTest ?? false)
                                        <div class="hp-discord-state__box is-warning"><i>!</i><span><strong>Testnachricht erforderlich</strong><small>Sende einmal eine erfolgreiche Testnachricht. Erst danach werden Discord-Schalter für Benachrichtigungen freigegeben.</small></span></div>
                                    @elseif($discordLastError)
                                        <div class="hp-discord-state__box is-error"><i>!</i><span><strong>Discord ist noch nicht zustellbar</strong><small>{{ $discordLastError }}</small></span></div>
                                    @endif
                                </div>
                                <div class="hp-identity-inline-actions">
                                    <form method="POST" action="{{ route('settings.discord.test') }}">@csrf<button class="hp-identity-button hp-identity-button--discord" @disabled(!($discordBotConfigured ?? false))>Testnachricht senden</button></form>
                                    <form method="POST" action="{{ route('settings.discord.disconnect') }}">@csrf @method('DELETE')<button class="hp-identity-button hp-identity-button--danger">Discord trennen</button></form>
                                </div>
                            @elseif($discordConfigured)
                                <div class="hp-identity-feature"><i>∞</i><div><strong>Sicher über Discord OAuth</strong><p>Habbo erhält nur deine öffentliche Discord-Identität. Dein Passwort wird niemals geteilt.</p></div></div>
                                <a class="hp-identity-button hp-identity-button--discord" href="{{ route('settings.discord.connect') }}">Mit Discord verbinden</a>
                            @else
                                <div class="hp-identity-empty hp-identity-empty--warning"><i>!</i><strong>Discord momentan nicht verfügbar</strong><p>Die Verknüpfung wird vom Hotelteam vorbereitet und erscheint hier automatisch, sobald sie einsatzbereit ist.</p></div>
                            @endif
                        </section>

                    @elseif($section === 'client-cloud')
                        <form method="POST" action="{{ route('settings.preferences.update', 'client-cloud') }}" class="hp-identity-stack">@csrf @method('PATCH')
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Nitro Cloud</span><h2>Dein Client auf jedem Gerät</h2><p>Diese Werte stehen über die geschützte Client-Cloud-Schnittstelle bereit.</p></div><span class="hp-cloud-status is-{{ $clientSyncState['key'] }}"><i></i>{{ $clientSyncState['label'] }}</span></div>
                                <p class="hp-cloud-description">{{ $clientSyncState['description'] }}</p><label class="hp-inline-toggle"><span><strong>Client Cloud aktivieren</strong><small>Nur wenn diese Option aktiv ist, werden gespeicherte Werte an Nitro übertragen und Rückmeldungen des Clients angenommen.</small></span><span class="hp-switch"><input type="checkbox" name="sync_enabled" value="1" @checked($client['sync_enabled'] ?? true)><i></i></span></label>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Audio & Ansicht</span><h2>Dein Client-Gefühl</h2></div></div>
                                <div class="hp-range-grid">
                                    @foreach(['music_volume' => ['Musik', 60], 'effects_volume' => ['Effekte', 70], 'ambient_volume' => ['Umgebung', 55]] as $key => $option)<label><span>{{ $option[0] }} <b data-range-output>{{ $client[$key] ?? $option[1] }}%</b></span><input type="range" name="{{ $key }}" min="0" max="100" value="{{ $client[$key] ?? $option[1] }}"></label>@endforeach
                                </div>
                                <div class="hp-identity-form hp-identity-form--columns"><label><span>Client-Zoom</span><select name="zoom">@foreach([0.75,1,1.25,1.5,2] as $zoom)<option value="{{ $zoom }}" @selected((float)($client['zoom'] ?? 1) === (float)$zoom)>{{ $zoom * 100 }}%</option>@endforeach</select></label><label><span>Chat-Schriftgröße</span><select name="chat_font_size"><option value="small" @selected(($client['chat_font_size'] ?? '') === 'small')>Klein</option><option value="normal" @selected(($client['chat_font_size'] ?? '') === 'normal')>Normal</option><option value="large" @selected(($client['chat_font_size'] ?? '') === 'large')>Groß</option></select></label></div>
                            </section>
                            <section class="hp-identity-card">
                                <div class="hp-identity-card__head"><div><span>Interaktion</span><h2>Einladungen und Chat</h2></div></div>
                                <div class="hp-toggle-list">@foreach(['chat_timestamps' => ['Zeitstempel im Chat', 'Zeigt die Uhrzeit jeder Nachricht.'], 'allow_friend_requests' => ['Freundschaftsanfragen', 'Andere Bewohner dürfen Anfragen senden.'], 'allow_room_invites' => ['Raumeinladungen', 'Freunde dürfen dich in Räume einladen.'], 'allow_trade_requests' => ['Handelsanfragen', 'Andere Bewohner dürfen Handel starten.'], 'allow_whispers' => ['Flüstern erlauben', 'Private Nachrichten im Raum zulassen.'], 'open_hotel_after_login' => ['Hotel direkt öffnen', 'Startet Nitro nach dem Login und hat solange Vorrang vor deiner gewählten Startseite.']] as $key => $option)<label><span><strong>{{ $option[0] }}</strong><small>{{ $option[1] }}</small></span><span class="hp-switch"><input type="checkbox" name="{{ $key }}" value="1" @checked($client[$key] ?? false)><i></i></span></label>@endforeach</div>
                                <button class="hp-identity-button hp-identity-button--primary">Client Cloud speichern</button>
                            </section>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
