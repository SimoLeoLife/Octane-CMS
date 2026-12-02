<x-app-layout>
    @push('title', 'Mein Habbo - ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $me = $user ?? auth()->user();
        $num = static fn ($value) => number_format((int) ($value ?? 0), 0, ',', '.');
        $safeCount = static function ($callback, int $fallback = 0): int {
            try { return (int) $callback(); } catch (\Throwable $e) { return $fallback; }
        };
        $safeCurrency = static function (string $currency) use ($me): int {
            try { return (int) ($me?->currency($currency) ?? 0); } catch (\Throwable $e) { return 0; }
        };
        $humanTime = static function ($value): string {
            try {
                if (is_numeric($value) && (int) $value > 0) {
                    return \Illuminate\Support\Carbon::createFromTimestamp((int) $value)->locale('de')->diffForHumans();
                }
                if (! empty($value)) {
                    return \Illuminate\Support\Carbon::parse($value)->locale('de')->diffForHumans();
                }
            } catch (\Throwable $e) {}
            return 'kürzlich';
        };

        $credits = (int) ($me?->credits ?? 0);
        $duckets = $safeCurrency('duckets');
        $diamonds = $safeCurrency('diamonds');
        $flames = (int) ($me?->points ?? 0);
        $eventPoints = 0;
        try {
            foreach (['event_points', 'eventpoints', 'event_points_balance', 'seasonal_points'] as $column) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', $column)) {
                    $eventPoints = (int) ($me->{$column} ?? 0);
                    break;
                }
            }
        } catch (\Throwable $e) {}

        $roomsCount = $safeCount(fn () => $me?->rooms()->count());
        $badgesCount = $safeCount(fn () => $me?->badges()->count());
        $friendsCount = $safeCount(fn () => $me?->friends()->count());
        $onlineFriendCollection = collect($onlineFriends ?? []);
        $onlineFriendsCount = $onlineFriendCollection->count();
        $nextEvent = collect($upcomingEvents ?? [])->first();
        $recommendedRooms = collect($popularRooms ?? [])->take(2);
        $latestArticles = collect($articles ?? [])->take(2);
        $importantNotifications = collect($primeNotifications ?? [])->take(2);
        $unreadPrimeCount = collect($primeNotifications ?? [])->whereNull('read_at')->count() + (int) (($ticketNotification['count'] ?? 0) > 0);
        $isOnline = (bool) ($me?->online ?? false);
        $lastOnline = $humanTime($me?->last_online ?? null);
        $rankName = $me?->permission?->rank_name ?? 'Spieler';

        $profileUrl = \Illuminate\Support\Facades\Route::has('profile.show') ? route('profile.show', $me?->username) : '#';
        $clientUrl = \Illuminate\Support\Facades\Route::has('nitro-client') ? route('nitro-client') : url('/game/nitro');
        $settingsUrl = \Illuminate\Support\Facades\Route::has('settings.index') ? route('settings.index') : '#';
        $profileSettingsUrl = \Illuminate\Support\Facades\Route::has('settings.profile') ? route('settings.profile') : $settingsUrl;
        $friendsUrl = \Illuminate\Support\Facades\Route::has('community.friends.index') ? route('community.friends.index') : url('/community/friends');
        $eventsUrl = \Illuminate\Support\Facades\Route::has('community.events.index') ? route('community.events.index') : url('/community/events');
        $newsUrl = \Illuminate\Support\Facades\Route::has('article.index') ? route('article.index') : url('/community/articles');
        $communityUrl = \Illuminate\Support\Facades\Route::has('community.index') ? route('community.index') : url('/community');
        $leaderboardUrl = \Illuminate\Support\Facades\Route::has('leaderboard.index') ? route('leaderboard.index') : url('/leaderboard');
        $notificationsUrl = \Illuminate\Support\Facades\Route::has('settings.notifications') ? route('settings.notifications') : $settingsUrl;

        $dashboardHidden = collect($primePreference?->dashboard_hidden ?? []);
        $starterPath = (string) ($me?->onboarding?->starter_path ?? 'social');
        $starterMeta = [
            'builder' => [
                'eyebrow' => 'Für dich ausgewählt',
                'title' => 'Räume, Ideen und dein nächstes Bauprojekt',
                'copy' => 'Entdecke aktive Räume und starte direkt dort, wo Habbo kreativ wird.',
                'primary_label' => 'Räume entdecken',
                'primary_url' => $communityUrl,
            ],
            'social' => [
                'eyebrow' => 'Für dich ausgewählt',
                'title' => 'Freunde, Events und das Leben im Hotel',
                'copy' => 'Sieh, wer online ist, was als Nächstes passiert und wo sich die Community trifft.',
                'primary_label' => 'Freunde ansehen',
                'primary_url' => $friendsUrl,
            ],
            'explorer' => [
                'eyebrow' => 'Für dich ausgewählt',
                'title' => 'Neue Räume, News und besondere Momente',
                'copy' => 'Dein Einstieg zeigt dir zuerst, was es in Habbo neu zu entdecken gibt.',
                'primary_label' => 'Habbo entdecken',
                'primary_url' => $communityUrl,
            ],
        ];
        $focus = $starterMeta[$starterPath] ?? $starterMeta['social'];
        $interests = collect($me?->onboarding?->interests ?? [])->take(3);
        $interestLabels = collect(config('hubbo-prime.registration.interests', []));

        $referralUrl = '#';
        try {
            if (! empty($me?->referral_code)) {
                $referralUrl = sprintf('%s/register/%s', rtrim((string) config('habbo.site.site_url'), '/'), $me->referral_code);
            }
        } catch (\Throwable $e) {}
        $referralStoredTotal = (int) ($me?->referrals?->referrals_total ?? 0);
        $referralRealTotal = 0;
        try { $referralRealTotal = (int) ($me?->userReferrals()->count() ?? 0); } catch (\Throwable $e) {}
        $referralTotal = max($referralStoredTotal, $referralRealTotal);
        $referralMilestones = collect(config('hubbo-prime.referrals.milestones', [5, 10, 25]))->map(fn ($value) => (int) $value)->filter()->sort()->values();
        $referralTarget = (int) ($referralMilestones->first(fn (int $milestone) => $milestone > $referralTotal) ?? $referralMilestones->last() ?? 5);
        $referralComplete = $referralMilestones->isNotEmpty() && $referralTotal >= (int) $referralMilestones->last();
        $referralRemaining = $referralComplete ? 0 : max(0, $referralTarget - $referralTotal);
        $referralProgress = $referralComplete ? 100 : min(100, ($referralTotal / max(1, $referralTarget)) * 100);

        $currencyIcons = collect([
            ['value' => $credits, 'label' => 'Taler', 'icon' => asset('assets/images/icons/currency/credits.png'), 'always' => true],
            ['value' => $diamonds, 'label' => 'Diamanten', 'icon' => asset('assets/images/icons/currency/diamonds.png'), 'always' => true],
            ['value' => $duckets, 'label' => 'Duckets', 'icon' => asset('assets/images/icons/currency/duckets.png'), 'always' => true],
            ['value' => $flames, 'label' => 'Flammen', 'icon' => asset('assets/images/hubbo-prime/flames.png'), 'always' => false],
            ['value' => $eventPoints, 'label' => 'Eventpunkte', 'icon' => asset('assets/images/hubbo-prime/eventpoints-v27.png'), 'always' => false],
        ])->filter(fn (array $currency) => $currency['always'] || (int) $currency['value'] > 0)->values();

        $seasonalOffer = ($seasonalDesignState['offer'] ?? false)
            ? ($seasonalDesignState['theme'] ?? null)
            : null;
        $claimableCollectibleDesigns = collect($claimableCollectibleDesigns ?? []);
    @endphp

    <div class="hp-me2-page">
        <div class="hp-me2-shell">
        @if($seasonalOffer)
                <section class="prime-card prime-card--notice hp-seasonal-offer hp-seasonal-offer--{{ $seasonalOffer['key'] }}" aria-labelledby="seasonal-offer-title" style="--prime-accent:{{ $seasonalOffer['accent'] }};--prime-accent-rgb:{{ implode(',', $seasonalOffer['accent_rgb']) }};--prime-accent-hover:{{ $seasonalOffer['accent_hover'] }};--prime-accent-strong:{{ $seasonalOffer['accent_strong'] }};--prime-accent-text:{{ $seasonalOffer['accent_text'] }};--prime-seasonal-secondary:{{ $seasonalOffer['secondary'] }};--prime-seasonal-secondary-rgb:{{ implode(',', $seasonalOffer['secondary_rgb']) }}">
                    <div class="hp-seasonal-offer__visual" aria-hidden="true">
                        <img src="{{ asset($seasonalOffer['logo']) }}" alt="">
                    </div>
                    <div class="hp-seasonal-offer__copy">
                        <span>Optionales Saisondesign</span>
                        <strong id="seasonal-offer-title">{{ $seasonalOffer['announcement_title'] }}</strong>
                        <p>{{ $seasonalOffer['announcement_message'] }}</p>
                    </div>
                    <form method="POST" action="{{ route('settings.seasonal-design.activate') }}">
                        @csrf
                        <button class="prime-button prime-button--primary" type="submit">Aktivieren</button>
                    </form>
                    <form method="POST" action="{{ route('settings.seasonal-design.dismiss') }}">
                        @csrf
                        <button class="hp-seasonal-offer__dismiss" type="submit" aria-label="Dieses Saisondesign ablehnen" title="Dieses Angebot ablehnen">×</button>
                    </form>
                </section>
        @endif
        @foreach($claimableCollectibleDesigns as $collectibleDesign)
            <section class="prime-card prime-card--notice hp-seasonal-offer" aria-label="Design-Geschenk">
                <div class="hp-seasonal-offer__copy"><span>Exklusives Design-Geschenk</span><strong>{{ $collectibleDesign->name }}</strong><p>{{ $collectibleDesign->description }} Sichere es dir jetzt dauerhaft für deine persönliche Sammlung.</p></div>
                <form method="POST" action="{{ route('settings.designs.claim', $collectibleDesign) }}">@csrf<button class="hp-identity-button hp-identity-button--primary" type="submit">Jetzt abholen</button></form>
            </section>
        @endforeach

            <section class="prime-card prime-card--hero hp-me2-hero">
                <div class="hp-me2-hero__identity">
                    <div class="hp-me2-avatar">
                        <span></span>
                        <img src="{{ setting('avatar_imager') }}/{{ $me?->look }}&direction=2&head_direction=2&gesture=sml&action=wav&size=l" alt="{{ $me?->username }}">
                    </div>
                    <div class="hp-me2-hero__copy">
                        <span class="prime-kicker"><i class="{{ $isOnline ? 'is-online' : '' }}"></i>{{ $isOnline ? 'Gerade im Hotel' : 'Zuletzt online ' . $lastOnline }}</span>
                        <h1>Schön, dass du da bist,<br><strong>{{ $me?->username }}</strong></h1>
                        <p>{{ $me?->motto ?: 'Dein nächster Habbo-Moment wartet schon.' }}</p>
                        <div class="hp-me2-actions">
                            <a class="prime-button prime-button--primary" href="{{ $clientUrl }}">Hotel betreten</a>
                            <a class="prime-button prime-button--secondary" href="{{ $profileSettingsUrl }}">Profil bearbeiten</a>
                        </div>
                    </div>
                </div>

                <aside class="hp-me2-today">
                    <div class="hp-me2-today__head">
                        <div><span>Heute für dich</span><strong>Dein nächster Schritt</strong></div>
                        <a href="{{ $settingsUrl }}" aria-label="Einstellungen öffnen">⚙</a>
                    </div>
                    <a class="hp-me2-today__item is-featured" href="{{ $nextEvent ? route('community.events.show', $nextEvent) : $eventsUrl }}">
                        <i>◇</i>
                        <span><small>Nächstes Event</small><strong>{{ $nextEvent?->title ?? 'Eventplan entdecken' }}</strong><em>{{ $nextEvent?->starts_at?->locale('de')->translatedFormat('d. M · H:i') ?? 'Neue Termine ansehen' }}</em></span>
                    </a>
                    <a class="hp-me2-today__item" href="{{ $friendsUrl }}">
                        <i>●</i><span><small>Freunde online</small><strong>{{ $num($onlineFriendsCount) }}</strong><em>{{ $onlineFriendsCount === 0 ? 'Gerade niemand online' : ($onlineFriendsCount === 1 ? '1 Freund ist gerade da' : $num($onlineFriendsCount) . ' Freunde sind gerade da') }}</em></span>
                    </a>
                    <a class="hp-me2-today__item" href="{{ $notificationsUrl }}">
                        <i>!</i><span><small>Neue Hinweise</small><strong>{{ $num($unreadPrimeCount) }}</strong><em>{{ $unreadPrimeCount ? 'Kurz nachsehen' : 'Alles erledigt' }}</em></span>
                    </a>
                </aside>
            </section>

            @include('help-center.tickets.partials.notification-banner', ['ticketNotification' => $ticketNotification])

            <section class="prime-card prime-card--secondary hp-me2-wallet" aria-label="Dein Guthaben und Fortschritt">
                <div class="hp-me2-wallet__profile">
                    <span>Dein Rang</span>
                    <strong>{{ $rankName }}</strong>
                    <small>{{ $num($friendsCount) }} Freunde · {{ $num($roomsCount) }} Räume · {{ $num($badgesCount) }} Badges</small>
                </div>
                <div class="hp-me2-wallet__currencies">
                    @foreach($currencyIcons as $currency)
                        <div><img src="{{ $currency['icon'] }}" alt=""><span><strong>{{ $num($currency['value']) }}</strong><small>{{ $currency['label'] }}</small></span></div>
                    @endforeach
                </div>
            </section>

            @unless($dashboardHidden->contains('quick'))
            <section class="prime-card prime-card--content hp-me2-focus">
                <div class="hp-me2-section-head">
                    <div><span>{{ $focus['eyebrow'] }}</span><h2>{{ $focus['title'] }}</h2><p>{{ $focus['copy'] }}</p></div>
                    <a class="prime-button prime-button--secondary prime-button--small" href="{{ $focus['primary_url'] }}">{{ $focus['primary_label'] }}</a>
                </div>
                <div class="hp-me2-quick-grid">
                    <a href="{{ $clientUrl }}"><i>⌂</i><span><strong>Hotel betreten</strong><small>Direkt in den Nitro-Client</small></span><b>→</b></a>
                    @if($recommendedRooms->first())
                        <a href="{{ $clientUrl }}?roomId={{ (int) $recommendedRooms->first()->id }}"><i>▦</i><span><strong>{{ \Illuminate\Support\Str::limit((string) ($recommendedRooms->first()->name ?? 'Beliebter Raum'), 24) }}</strong><small>Raum direkt öffnen</small></span><b>→</b></a>
                    @else
                        <a href="{{ $communityUrl }}"><i>▦</i><span><strong>Räume entdecken</strong><small>Die Community wartet</small></span><b>→</b></a>
                    @endif
                    <a href="{{ $friendsUrl }}"><i>●</i><span><strong>Freunde ansehen</strong><small>Kontakte und Anfragen</small></span><b>→</b></a>
                    <a href="{{ $profileUrl }}"><i>★</i><span><strong>Meine Seite</strong><small>Dein öffentliches Profil</small></span><b>→</b></a>
                </div>
                @if($interests->isNotEmpty())
                    <div class="hp-me2-interest-row"><span>Deine Interessen</span>@foreach($interests as $interest)<b>{{ data_get($interestLabels->get($interest), 'label', $interest) }}</b>@endforeach</div>
                @endif
            </section>
            @endunless

            <div class="hp-me2-grid hp-me2-grid--community">
                @unless($dashboardHidden->contains('friends'))
                <section class="prime-card prime-card--content hp-me2-friends">
                    <div class="hp-me2-section-head hp-me2-section-head--compact">
                        <div><span>Deine Community</span><h2>Freunde im Hotel</h2></div>
                        <a href="{{ $friendsUrl }}">Alle ansehen →</a>
                    </div>
                    @if($onlineFriendCollection->isNotEmpty())
                        <div class="hp-me2-friend-list">
                            @foreach($onlineFriendCollection->take(4) as $friend)
                                <a href="{{ route('profile.show', $friend->username) }}"><span><img src="{{ setting('avatar_imager') }}/{{ $friend->look }}&direction=2&head_direction=2&gesture=sml&size=m" alt=""></span><strong>{{ $friend->username }}</strong><small>Online</small></a>
                            @endforeach
                        </div>
                    @else
                        <div class="hp-me2-empty"><i>☾</i><div><strong>Gerade niemand online</strong><p>Deine Freunde erscheinen hier, sobald sie das Hotel betreten.</p></div><a href="{{ $friendsUrl }}">Freunde finden</a></div>
                    @endif
                </section>
                @endunless

                @unless($dashboardHidden->contains('events'))
                <section class="prime-card prime-card--content hp-me2-event">
                    <div class="hp-me2-section-head hp-me2-section-head--compact">
                        <div><span>Als Nächstes</span><h2>Event im Hotel</h2></div>
                        <a href="{{ $eventsUrl }}">Kalender →</a>
                    </div>
                    @if($nextEvent)
                        <a class="hp-me2-event-card" href="{{ route('community.events.show', $nextEvent) }}">
                            <time><strong>{{ $nextEvent->starts_at?->format('d') }}</strong><small>{{ mb_strtoupper($nextEvent->starts_at?->locale('de')->translatedFormat('M') ?? '') }}</small></time>
                            <span><b>{{ $nextEvent->state_label }}</b><strong>{{ $nextEvent->title }}</strong><small>{{ $nextEvent->starts_at?->format('H:i') }} Uhr · {{ $nextEvent->location_display }}</small></span><i>→</i>
                        </a>
                    @else
                        <div class="hp-me2-empty"><i>◇</i><div><strong>Noch kein Event geplant</strong><p>Neue Termine erscheinen hier automatisch.</p></div><a href="{{ $eventsUrl }}">Eventplan öffnen</a></div>
                    @endif
                </section>
                @endunless
            </div>

            <div class="hp-me2-grid hp-me2-grid--discover">
                @unless($dashboardHidden->contains('rooms'))
                <section class="prime-card prime-card--media hp-me2-rooms">
                    <div class="hp-me2-section-head hp-me2-section-head--compact">
                        <div><span>Deine Welt</span><h2>Räume, die gerade auffallen</h2></div>
                        <a href="{{ $communityUrl }}">Mehr Räume →</a>
                    </div>
                    <div class="hp-me2-room-grid">
                        @forelse($recommendedRooms as $room)
                            <a href="{{ $clientUrl }}?roomId={{ (int) $room->id }}">
                                <div class="hp-me2-room-visual"><span class="hp-me2-room-house">⌂</span>@if(!empty($room->look))<img src="{{ setting('avatar_imager') }}/{{ $room->look }}&direction=2&head_direction=2&gesture=sml&size=m" alt="">@endif</div>
                                <div><small>{{ (int) ($room->users ?? 0) }} Bewohner</small><strong>{{ \Illuminate\Support\Str::limit((string) ($room->name ?? 'Community-Raum'), 28) }}</strong><span>von {{ $room->username ?? $room->owner_name ?? 'Community' }}</span></div><i>Betreten →</i>
                            </a>
                        @empty
                            <div class="hp-me2-empty hp-me2-empty--wide"><i>⌂</i><div><strong>Noch keine Räume sichtbar</strong><p>Sobald die Community aktiv wird, findest du hier Empfehlungen.</p></div></div>
                        @endforelse
                    </div>
                </section>
                @endunless

                @unless($dashboardHidden->contains('news'))
                <section class="prime-card prime-card--media hp-me2-news">
                    <div class="hp-me2-section-head hp-me2-section-head--compact">
                        <div><span>Aktuelles</span><h2>Neuigkeiten aus Habbo</h2></div>
                        <a href="{{ $newsUrl }}">Alle News →</a>
                    </div>
                    <div class="hp-me2-news-list">
                        @forelse($latestArticles as $article)
                            <a href="{{ route('article.show', $article->slug) }}">
                                <span style="background-image:url('{{ !empty($article->image) ? asset('storage/' . $article->image) : asset('assets/images/dusk/background_image.png') }}')"></span>
                                <div><small>{{ $article->created_at?->locale('de')->translatedFormat('d. M Y') }}</small><strong>{{ \Illuminate\Support\Str::limit((string) $article->title, 54) }}</strong><p>{{ \Illuminate\Support\Str::limit(strip_tags((string) ($article->short_story ?? $article->content ?? '')), 92) }}</p></div><i>→</i>
                            </a>
                        @empty
                            <div class="hp-me2-empty"><i>▤</i><div><strong>Noch keine News vorhanden</strong><p>Neue Hotelmeldungen erscheinen hier.</p></div></div>
                        @endforelse
                    </div>
                </section>
                @endunless
            </div>

            <div class="hp-me2-grid hp-me2-grid--utility">
                @unless($dashboardHidden->contains('alerts'))
                <section class="prime-card prime-card--notice hp-me2-alerts">
                    <div class="hp-me2-section-head hp-me2-section-head--compact">
                        <div><span>Wichtig für dich</span><h2>Hinweise und Antworten</h2></div>
                        <a href="{{ $notificationsUrl }}">Zentrale →</a>
                    </div>
                    <div class="hp-me2-alert-list">
                        @if(($ticketNotification['count'] ?? 0) > 0)
                            <a href="{{ $ticketNotification['url'] ?? route('help-center.index') }}"><i>?</i><span><strong>{{ $ticketNotification['title'] }}</strong><small>{{ $ticketNotification['message'] }}</small></span><b>{{ $ticketNotification['count'] }}</b></a>
                        @endif
                        @foreach($importantNotifications as $notification)
                            <a href="{{ $notification->url ?: $notificationsUrl }}" class="{{ $notification->read_at ? '' : 'is-unread' }}"><i>{{ $notification->type === 'security' ? '▰' : '⚡' }}</i><span><strong>{{ $notification->title }}</strong><small>{{ \Illuminate\Support\Str::limit((string) $notification->body, 86) }}</small></span><em>{{ $notification->created_at?->locale('de')->diffForHumans() }}</em></a>
                        @endforeach
                        @if(($ticketNotification['count'] ?? 0) === 0 && $importantNotifications->isEmpty())
                            <div class="hp-me2-empty"><i>✓</i><div><strong>Alles erledigt</strong><p>Neue Hinweise erscheinen hier automatisch.</p></div></div>
                        @endif
                    </div>
                </section>
                @endunless

                @unless($dashboardHidden->contains('referral'))
                <aside class="prime-card prime-card--secondary hp-me2-referral">
                    <div class="hp-me2-section-head hp-me2-section-head--compact"><div><span>Gemeinsam starten</span><h2>Freunde einladen</h2></div><i>🎁</i></div>
                    <div class="hp-me2-referral__progress"><span><strong>{{ $referralTotal }}</strong> Empfehlungen</span><b>{{ $referralComplete ? 'Alle Ziele erreicht' : 'Noch ' . $referralRemaining . ' bis zur nächsten Belohnung' }}</b><div><i style="width:{{ $referralProgress }}%"></i></div></div>
                    <div class="hp-me2-referral__link"><input id="hp-me2-referral" value="{{ $referralUrl }}" readonly><button type="button" data-hp-copy="#hp-me2-referral">Link kopieren</button></div>
                </aside>
                @endunless
            </div>
        </div>
    </div>

    @push('javascript')
        <script>
            document.querySelectorAll('[data-hp-copy]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const target = document.querySelector(button.getAttribute('data-hp-copy'));
                    if (!target) return;
                    try {
                        await navigator.clipboard.writeText(target.value);
                    } catch (error) {
                        target.select();
                        document.execCommand('copy');
                    }
                    const oldText = button.textContent;
                    button.textContent = 'Kopiert';
                    setTimeout(() => button.textContent = oldText, 1600);
                });
            });
        </script>
    @endpush
</x-app-layout>
