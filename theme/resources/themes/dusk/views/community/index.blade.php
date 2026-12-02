<x-app-layout>
    @push('title', 'Community')

    @php
        $hotelName = $community['hotelName'] ?? setting('hotel_name', 'Habbo Hotel');
        $latestUsers = collect($community['latestUsers'] ?? [])->take(4);
        $communityEvents = collect($community['communityEvents'] ?? [])->take(6);
        $latestPhotos = collect($community['latestPhotos'] ?? [])->take(4);
        $latestArticles = collect($community['latestArticles'] ?? [])->take(2);
        $upcomingEvents = collect($community['upcomingEvents'] ?? [])->take(3);
        $popularRooms = collect($community['popularRooms'] ?? [])->take(3);
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
    @endphp

    <div class="hp-unity-community-bg" aria-hidden="true"></div>

    <div class="hp-unity-community">
        <section class="hp-unity-hero">
            <div class="hp-unity-hero__content">
                <span class="hp-unity-kicker"><i></i> Habbo Prime Community</span>
                <h1>Gemeinsam wird aus einem Hotel eine <strong>Community.</strong></h1>
                <p>
                    Entdecke neue Screenshots, lerne das Team kennen und bleibe über alles informiert,
                    was die Bewohner von {{ $hotelName }} gerade bewegt.
                </p>

                <div class="hp-unity-hero__actions">
                    <a class="hp-unity-button hp-unity-button--primary" href="{{ route('photos.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h3l1.4-2h7.2L17 7h3a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Zm8 3.2A3.8 3.8 0 1 0 12 17.8a3.8 3.8 0 0 0 0-7.6Zm0 2A1.8 1.8 0 1 1 12 15.8a1.8 1.8 0 0 1 0-3.6Z"/></svg>
                        Community-Fotos
                    </a>
                    <a class="hp-unity-button hp-unity-button--ghost" href="{{ route('staff.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm-8 9a8 8 0 0 1 16 0H4Z"/></svg>
                        Unser Team
                    </a>
                </div>

                <div class="hp-unity-stats" aria-label="Community-Statistiken">
                    <div><strong>{{ number_format((int) ($community['onlineUsers'] ?? 0), 0, ',', '.') }}</strong><span>gerade online</span></div>
                    <div><strong>{{ number_format((int) ($community['registeredUsers'] ?? 0), 0, ',', '.') }}</strong><span>Bewohner</span></div>
                    <div><strong>{{ number_format((int) ($community['roomsTotal'] ?? 0), 0, ',', '.') }}</strong><span>Räume gebaut</span></div>
                </div>
            </div>

            <div class="hp-unity-hero__visual" aria-label="Aktive Habbo-Community">
                <div class="hp-unity-orbit hp-unity-orbit--outer"></div>
                <div class="hp-unity-orbit hp-unity-orbit--inner"></div>
                <div class="hp-unity-community-core">
                    <span>UNITY</span>
                    <strong>Community</strong>
                    <small>Gemeinsam aktiv</small>
                </div>

                @forelse($latestUsers as $index => $user)
                    <a class="hp-unity-avatar hp-unity-avatar--{{ $index + 1 }}" href="{{ route('profile.show', $user->username) }}" title="{{ $user->username }}">
                        <span class="hp-unity-avatar__portrait">
                            @if($avatarImager !== '' && !empty($user->look))
                                <img src="{{ $avatarImager }}/{{ $user->look }}&direction=2&head_direction=2&size=m&gesture=sml" alt="{{ $user->username }}">
                            @else
                                <b>{{ mb_strtoupper(mb_substr((string) $user->username, 0, 1)) }}</b>
                            @endif
                        </span>
                        <small>{{ $user->username }}</small>
                    </a>
                @empty
                    <div class="hp-unity-avatar hp-unity-avatar--1"><span class="hp-unity-avatar__portrait"><b>H</b></span><small>Habbo</small></div>
                    <div class="hp-unity-avatar hp-unity-avatar--2"><span class="hp-unity-avatar__portrait"><b>P</b></span><small>Prime</small></div>
                    <div class="hp-unity-avatar hp-unity-avatar--3"><span class="hp-unity-avatar__portrait"><b>U</b></span><small>Unity</small></div>
                @endforelse
            </div>
        </section>

        <section class="hp-unity-shortcuts" aria-label="Community-Bereiche">
            <a href="{{ route('photos.index') }}">
                <span class="hp-unity-shortcut__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h3l1.4-2h7.2L17 6h3a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Zm8 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>
                </span>
                <span><strong>Fotos</strong><small>Momente aus dem Hotel</small></span>
                <i>→</i>
            </a>
            <a href="{{ route('staff.index') }}">
                <span class="hp-unity-shortcut__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 11A3.5 3.5 0 1 0 8.5 4a3.5 3.5 0 0 0 0 7Zm7-1a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM2 20a6.5 6.5 0 0 1 13 0H2Zm12.8 0a7.8 7.8 0 0 0-2.1-5.4A5.5 5.5 0 0 1 22 18.5V20h-7.2Z"/></svg>
                </span>
                <span><strong>Team</strong><small>Menschen hinter Habbo</small></span>
                <i>→</i>
            </a>
            <a href="{{ route('leaderboard.index') }}">
                <span class="hp-unity-shortcut__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8v3h4v3c0 3-2 5-5 5.7V17h3v3H6v-3h3v-2.3C6 14 4 12 4 9V6h4V3Zm-2 5v1c0 1.4.8 2.6 2 3V8H6Zm10 4c1.2-.4 2-1.6 2-3V8h-2v4Z"/></svg>
                </span>
                <span><strong>Ranglisten</strong><small>Die Besten im Überblick</small></span>
                <i>→</i>
            </a>
            <a href="{{ route('community.events.index') }}">
                <span class="hp-unity-shortcut__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h2v2h6V2h2v2h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h3V2Zm13 8H4v10h16V10ZM6 12h4v3H6v-3Z"/></svg>
                </span>
                <span><strong>Eventplan</strong><small>Termine und Highlights</small></span>
                <i>→</i>
            </a>
        </section>

        @if($communityEvents->isNotEmpty())
            <section class="hp-unity-activity">
                <div class="hp-unity-section-heading">
                    <div><span>Live aus der Community</span><h2>Was gerade passiert</h2></div>
                    <a href="{{ route('photos.index') }}">Mehr entdecken →</a>
                </div>
                <div class="hp-unity-activity__grid">
                    @foreach($communityEvents as $event)
                        <article class="hp-unity-activity__item hp-unity-activity__item--{{ $event['kind'] ?? 'user' }}">
                            <span class="hp-unity-activity__symbol">
                                @switch($event['kind'] ?? 'user')
                                    @case('photo')
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h3l1.4-2h7.2L17 6h3a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Zm8 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>
                                        @break
                                    @case('news')
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13a2 2 0 0 1 2 2v12h1a1 1 0 0 0 1-1V7h2v9a3 3 0 0 1-3 3H6a4 4 0 0 1-4-4V5a2 2 0 0 1 2-2Zm2 4v2h9V7H6Zm0 5v2h9v-2H6Z"/></svg>
                                        @break
                                    @case('room')
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10h-6v-6H9v6H3V10Zm4 0h10l-5-4-5 4Z"/></svg>
                                        @break
                                    @case('badge')
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a6 6 0 0 1 4.8 9.6L19 22l-7-4-7 4 2.2-10.4A6 6 0 0 1 12 2Zm0 3.2-1.1 2.2-2.5.4 1.8 1.8-.4 2.5 2.2-1.2 2.2 1.2-.4-2.5 1.8-1.8-2.5-.4L12 5.2Z"/></svg>
                                        @break
                                    @default
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm-8 9a8 8 0 0 1 16 0H4Z"/></svg>
                                @endswitch
                            </span>
                            <div>
                                <strong>{{ $event['username'] ?? 'Community' }}</strong>
                                <p>{{ $event['text'] ?? '' }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="hp-unity-discover">
            <div class="hp-unity-photos-panel">
                <div class="hp-unity-section-heading">
                    <div><span>Direkt aus dem Hotel</span><h2>Frische Community-Fotos</h2></div>
                    <a href="{{ route('photos.index') }}">Alle Fotos →</a>
                </div>

                <div class="hp-unity-photo-grid">
                    @forelse($latestPhotos as $index => $photo)
                        <a class="hp-unity-photo-card {{ $index === 0 ? 'hp-unity-photo-card--featured' : '' }}" href="{{ $photo->url }}" data-fancybox="unity-community" data-caption="Foto von {{ $photo->user->username ?? 'Community' }}" aria-label="Foto von {{ $photo->user->username ?? 'Community' }} öffnen">
                            <img src="{{ $photo->url }}" alt="Community-Foto von {{ $photo->user->username ?? 'Habbo' }}">
                            <span class="hp-unity-photo-card__shade"></span>
                            <span class="hp-unity-photo-card__meta">
                                <strong>{{ $photo->user->username ?? 'Community' }}</strong>
                                <small>Neuer Moment aus dem Hotel</small>
                            </span>
                        </a>
                    @empty
                        <div class="hp-unity-empty hp-unity-empty--photos">
                            <span>📸</span>
                            <strong>Noch keine Fotos veröffentlicht</strong>
                            <p>Sobald die ersten Momente geteilt werden, erscheinen sie genau hier.</p>
                            <a href="{{ route('photos.index') }}">Zur Fotogalerie</a>
                        </div>
                    @endforelse
                </div>
            </div>

            <aside class="hp-unity-news-panel">
                <div class="hp-unity-section-heading hp-unity-section-heading--stacked">
                    <div><span>Events & Hotel</span><h2>Heute und demnächst</h2></div>
                    <a href="{{ route('community.events.index') }}">Eventplan öffnen →</a>
                </div>

                <div class="hp-unity-live-card">
                    <span class="hp-unity-live-card__pulse"></span>
                    <div>
                        <small>Jetzt im Hotel</small>
                        <strong>{{ number_format((int) ($community['onlineUsers'] ?? 0), 0, ',', '.') }} Bewohner online</strong>
                    </div>
                    <a href="{{ url('/game/nitro') }}">Beitreten</a>
                </div>

                <div class="hp-unity-panel-block">
                    <div class="hp-unity-panel-block__head">
                        <span>Eventplan</span>
                        <a href="{{ route('community.events.index') }}">Alle Termine</a>
                    </div>
                    <div class="hp-unity-event-preview-list">
                        @forelse($upcomingEvents as $event)
                            <a class="hp-unity-event-preview {{ $event->state_key === 'live' ? 'is-live' : '' }}" href="{{ route('community.events.show', $event) }}">
                                <span class="hp-unity-event-preview__date">
                                    <strong>{{ $event->starts_at?->format('d') }}</strong>
                                    <small>{{ $event->starts_at?->translatedFormat('M') }}</small>
                                </span>
                                <span class="hp-unity-event-preview__body">
                                    <small>{{ $event->state_label }} · {{ $event->starts_at?->format('H:i') }} Uhr</small>
                                    <strong>{{ \Illuminate\Support\Str::limit($event->title, 42) }}</strong>
                                    <p>{{ \Illuminate\Support\Str::limit($event->location_display, 48) }}</p>
                                </span>
                                <i>→</i>
                            </a>
                        @empty
                            <div class="hp-unity-panel-empty">
                                <strong>Noch kein Event geplant</strong>
                                <p>Neue Termine erscheinen hier automatisch.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="hp-unity-panel-block">
                    <div class="hp-unity-panel-block__head">
                        <span>Beliebte Räume</span>
                        <a href="{{ route('community.rooms.index') }}">Alle Räume</a>
                    </div>
                    <div class="hp-unity-room-list">
                        @forelse($popularRooms as $room)
                            <a class="hp-unity-room-item" href="{{ route('community.rooms.show', ['roomId' => (int) $room->id]) }}">
                                <span class="hp-unity-room-item__icon">⌂</span>
                                <span>
                                    <strong>{{ \Illuminate\Support\Str::limit((string) ($room->name ?? 'Community-Raum'), 34) }}</strong>
                                    <small>von {{ $room->username ?? $room->owner_name ?? 'Community' }}</small>
                                </span>
                                <b>{{ (int) ($room->users ?? 0) }} online</b>
                            </a>
                        @empty
                            <div class="hp-unity-panel-empty hp-unity-panel-empty--compact">
                                <strong>Keine öffentlichen Räume gefunden</strong>
                            </div>
                        @endforelse
                    </div>
                </div>

                @if($latestArticles->isNotEmpty())
                    <div class="hp-unity-panel-block hp-unity-panel-block--news">
                        <div class="hp-unity-panel-block__head">
                            <span>Neuigkeiten</span>
                            @if(\Illuminate\Support\Facades\Route::has('article.index'))
                                <a href="{{ route('article.index') }}">Alle News</a>
                            @endif
                        </div>
                        <div class="hp-unity-news-list hp-unity-news-list--compact">
                            @foreach($latestArticles as $article)
                                @php
                                    $articleTime = \App\Support\Hubbo\HubboTime::normalize($article->published_at ?? $article->created_at ?? $article->updated_at ?? null);
                                    $articleUrl = \Illuminate\Support\Facades\Route::has('article.show') ? route('article.show', $article->slug) : '#';
                                @endphp
                                <a href="{{ $articleUrl }}" class="hp-unity-news-item">
                                    <span class="hp-unity-news-item__date">
                                        <strong>{{ $articleTime?->format('d') ?? '—' }}</strong>
                                        <small>{{ $articleTime?->translatedFormat('M') ?? 'Neu' }}</small>
                                    </span>
                                    <span>
                                        <small>Community-News</small>
                                        <strong>{{ \Illuminate\Support\Str::limit((string) ($article->title ?? 'Neuigkeit aus dem Hotel'), 46) }}</strong>
                                    </span>
                                    <i>→</i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </section>
    </div>
</x-app-layout>
