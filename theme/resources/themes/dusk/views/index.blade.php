<x-app-layout>
    @push('title', setting('hotel_name', 'Habbo Hotel') . ' – Dein Hotel. Deine Community.')

    @php
        $hotelName = $hubboHome['hotelName'] ?? setting('hotel_name', 'Habbo Hotel');
        $onlineUsers = (int) ($hubboHome['onlineUsers'] ?? 0);
        $registeredUsers = (int) ($hubboHome['registeredUsers'] ?? 0);
        $roomsTotal = (int) ($hubboHome['roomsTotal'] ?? 0);
        $activeRoomsCount = (int) ($hubboHome['activeRoomsCount'] ?? 0);
        $photosTotal = (int) ($hubboHome['photosTotal'] ?? 0);
        $upcomingEventsCount = (int) ($hubboHome['upcomingEventsCount'] ?? 0);

        $latestArticles = collect($hubboHome['latestArticles'] ?? $articles ?? [])->values();
        $latestPhotos = collect($hubboHome['latestPhotos'] ?? $photos ?? [])->values();
        $featuredPhotos = $latestPhotos->take(3)->values();
        $communityEvents = collect($hubboHome['communityEvents'] ?? [])->take(5)->values();
        $upcomingEvents = collect($hubboHome['upcomingEvents'] ?? [])->values();
        $popularRooms = collect($hubboHome['popularRooms'] ?? [])->values();

        $featuredArticle = $latestArticles->first();
        $secondaryArticles = $latestArticles->skip(1)->take(2);
        $nextEvent = $upcomingEvents->first();
        $featuredRoom = $popularRooms->first();

        $articleImage = static function ($article): string {
            $image = trim((string) ($article->image ?? ''));

            if ($image === '') {
                return '';
            }

            if (\Illuminate\Support\Str::startsWith($image, ['http://', 'https://', '/'])) {
                return $image;
            }

            return asset('storage/' . ltrim($image, '/'));
        };

        $formatActivityTime = static function ($value): string {
            try {
                if ($value instanceof \DateTimeInterface) {
                    $time = \Illuminate\Support\Carbon::instance($value);
                } elseif (is_numeric($value)) {
                    $timestamp = (int) $value;
                    if ($timestamp > 9999999999) {
                        $timestamp = (int) floor($timestamp / 1000);
                    }
                    $time = $timestamp > 0 ? \Illuminate\Support\Carbon::createFromTimestamp($timestamp) : null;
                } elseif (is_string($value) && trim($value) !== '') {
                    $time = \Illuminate\Support\Carbon::parse($value);
                } else {
                    $time = null;
                }

                if (! $time) {
                    return 'kürzlich';
                }

                if ($time->isToday()) {
                    return $time->diffForHumans();
                }

                if ($time->isYesterday()) {
                    return 'gestern · ' . $time->format('H:i') . ' Uhr';
                }

                return $time->locale('de')->diffForHumans();
            } catch (\Throwable $exception) {
                return 'kürzlich';
            }
        };

        $eventStartsAt = $nextEvent?->starts_at;
        $eventDate = $eventStartsAt instanceof \DateTimeInterface
            ? \Illuminate\Support\Carbon::instance($eventStartsAt)->locale('de')->isoFormat('ddd, DD. MMM · HH:mm [Uhr]')
            : null;

        $discordUrl = setting('discord_invitation_link', '#');
    @endphp

    <section class="hp-index">
        <div class="hp-index__background" aria-hidden="true"></div>
        <div class="hp-index__shade" aria-hidden="true"></div>

        <div class="hp-container hp-index-hero">
            <div class="hp-index-hero__copy hp-reveal">
                <span class="hp-index-kicker">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.5 11h2.7v9h5.1v-5.6h3.4V20h5.1v-9h2.7L12 3Z"/></svg>
                    Premium Community Hotel
                </span>

                <h1>Dein Hotel.<br>Deine Community.<br><strong>Dein Zuhause.</strong></h1>
                <p>Erlebe {{ $hotelName }} – klassische Habbo-DNA, moderne Technik und eine Community, in der Räume, Events und gemeinsame Erlebnisse im Mittelpunkt stehen.</p>

                <div class="hp-index-hero__proof" aria-label="Habbo Highlights">
                    <span><i></i> Aktive Community</span>
                    <span><i></i> Events & Räume</span>
                    <span><i></i> Moderner Client</span>
                </div>

                <div class="hp-index-hero__actions">
                    @auth
                        <a href="{{ url('/game/nitro') }}" class="hp-index-button hp-index-button--primary">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7L8 5Z"/></svg>
                            Hotel betreten
                        </a>
                        <a href="{{ route('me.show') }}" class="hp-index-button hp-index-button--secondary">Meine Übersicht</a>
                    @else
                        <a href="{{ route('register') }}" class="hp-index-button hp-index-button--primary">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0H4Zm14-12V6h2v3h3v2h-3v3h-2v-3h-3V9h3Z"/></svg>
                            Kostenlos registrieren
                        </a>
                        <a href="#hp-index-discover" class="hp-index-button hp-index-button--secondary">Habbo entdecken</a>
                    @endauth
                </div>
            </div>

            <aside id="login" class="hp-index-login hp-reveal hp-reveal--delay">
                <div class="hp-index-login__glow" aria-hidden="true"></div>

                @guest
                    <div class="hp-index-login__head">
                        <span>Willkommen zurück</span>
                        <h2>Bei Habbo anmelden</h2>
                        <p>Mit deinem Bewohnerkonto direkt in deine Community.</p>
                    </div>

                    <form action="{{ route('login') }}" method="POST" class="hp-index-login__form">
                        @csrf

                        <label class="hp-index-field">
                            <span>Benutzername</span>
                            <span class="hp-index-field__control">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0H4Z"/></svg>
                                <input id="username-input" type="text" name="username" value="{{ old('username') }}" placeholder="Dein Benutzername" autocomplete="username" required autofocus>
                            </span>
                        </label>
                        @error('username')<p class="hp-index-form-error">{{ $message }}</p>@enderror

                        <label class="hp-index-field">
                            <span>Passwort</span>
                            <span class="hp-index-field__control">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h2v11H5V10h2Zm2 0h6V7a3 3 0 0 0-6 0v3Z"/></svg>
                                <input id="password-input" type="password" name="password" placeholder="Dein Passwort" autocomplete="current-password" required>
                            </span>
                        </label>
                        @error('password')<p class="hp-index-form-error">{{ $message }}</p>@enderror

                        <div class="hp-index-login__meta">
                            <label><input type="checkbox" name="remember" value="1"> <span>Eingeloggt bleiben</span></label>
                            @if(\Illuminate\Support\Facades\Route::has('forgot.password.get'))
                                <a href="{{ route('forgot.password.get') }}">Passwort vergessen?</a>
                            @endif
                        </div>

                        <x-site-captchas />

                        <button type="submit" class="hp-index-button hp-index-button--primary hp-index-button--full">
                            Einloggen
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13.5 5 7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.7l-4.6-4.6L13.5 5Z"/></svg>
                        </button>

                        <p class="hp-index-login__register">Noch kein Bewohnerkonto? <a href="{{ route('register') }}">Jetzt registrieren</a></p>
                    </form>
                @else
                    <div class="hp-index-user-card">
                        <div class="hp-index-user-card__avatar">
                            <img src="{{ setting('avatar_imager') }}/{{ auth()->user()->look }}&direction=2&head_direction=2&action=wav" alt="{{ auth()->user()->username }}">
                        </div>
                        <span>Willkommen zurück</span>
                        <h2>{{ auth()->user()->username }}</h2>
                        <p>Dein Hotel und deine Community warten bereits auf dich.</p>
                        <a href="{{ url('/game/nitro') }}" class="hp-index-button hp-index-button--primary hp-index-button--full">Hotel betreten</a>
                        <a href="{{ route('me.show') }}" class="hp-index-user-card__link">Zur Bewohnerübersicht</a>
                    </div>
                @endguest
            </aside>
        </div>

        <div class="hp-container hp-index-stats hp-reveal" aria-label="Habbo in Zahlen">
            <div class="hp-index-stat">
                <span class="hp-index-stat__icon hp-index-stat__icon--live"><i></i></span>
                <div><strong data-count="{{ $onlineUsers }}">{{ number_format($onlineUsers, 0, ',', '.') }}</strong><small>Bewohner online</small></div>
            </div>
            <div class="hp-index-stat">
                <span class="hp-index-stat__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0H4Z"/></svg>
                </span>
                <div><strong data-count="{{ $registeredUsers }}">{{ number_format($registeredUsers, 0, ',', '.') }}</strong><small>Registrierte Bewohner</small></div>
            </div>
            <div class="hp-index-stat">
                <span class="hp-index-stat__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v16H3V4Zm3 3v10h12V7H6Zm2 2h3v3H8V9Zm5 0h3v2h-3V9Zm0 4h3v2h-3v-2Z"/></svg>
                </span>
                <div><strong data-count="{{ $roomsTotal }}">{{ number_format($roomsTotal, 0, ',', '.') }}</strong><small>Erstellte Räume</small></div>
            </div>
            <div class="hp-index-stat">
                <span class="hp-index-stat__icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v2h2v16H3V5h2V3Zm2 0v4h2V3H7Zm8 0v4h2V3h-2ZM5 9v10h14V9H5Zm3 3h3v3H8v-3Z"/></svg>
                </span>
                <div><strong data-count="{{ $upcomingEventsCount }}">{{ number_format($upcomingEventsCount, 0, ',', '.') }}</strong><small>Kommende Events</small></div>
            </div>
        </div>

        <div id="hp-index-discover" class="hp-container hp-index-content">
            <div class="hp-index-content__main">
                <section class="hp-index-panel hp-index-news hp-reveal">
                    <header class="hp-index-section-head">
                        <div>
                            <span>Neu aus Habbo</span>
                            <h2>Aktuelle News</h2>
                        </div>
                        <a href="{{ route('article.index') }}">Alle News ansehen <b>→</b></a>
                    </header>

                    @if($featuredArticle)
                        <a href="{{ route('article.show', $featuredArticle->slug) }}" class="hp-index-news-feature {{ $articleImage($featuredArticle) === '' ? 'hp-index-news-feature--text-only' : '' }}">
                                @if($articleImage($featuredArticle) !== '')
                                    <span class="hp-index-news-feature__image" style="background-image:url('{{ $articleImage($featuredArticle) }}')"></span>
                                    <span class="hp-index-news-feature__overlay"></span>
                                @endif
                            <span class="hp-index-news-feature__body">
                                <small>Neuigkeit</small>
                                <strong>{{ $featuredArticle->title ?? 'Habbo News' }}</strong>
                                <em>{{ \Illuminate\Support\Str::limit(strip_tags($featuredArticle->short_story ?? $featuredArticle->content ?? ''), 150) }}</em>
                                <span>von {{ optional($featuredArticle->user ?? null)->username ?? 'Habbo Team' }} · {{ optional($featuredArticle->created_at ?? null)->format('d.m.Y') ?? 'Heute' }}</span>
                            </span>
                            <b>Artikel lesen →</b>
                        </a>
                    @else
                        <div class="hp-index-news-feature hp-index-news-feature--empty">
                            <span class="hp-index-news-empty__label">Neuigkeiten</span>
                            <strong>Noch keine News veröffentlicht</strong>
                            <span>Neue Beiträge aus dem Hotel erscheinen hier.</span>
                        </div>
                    @endif

                    @if($secondaryArticles->isNotEmpty())
                        <div class="hp-index-news-list">
                            @foreach($secondaryArticles as $article)
                                <a href="{{ route('article.show', $article->slug) }}" class="hp-index-news-row {{ $articleImage($article) === '' ? 'hp-index-news-row--text-only' : '' }}">
                                    @if($articleImage($article) !== '')
                                        <span class="hp-index-news-row__image" style="background-image:url('{{ $articleImage($article) }}')"></span>
                                    @endif
                                    <span class="hp-index-news-row__body">
                                        <small>Update · {{ optional($article->created_at ?? null)->format('d.m.Y') ?? 'Heute' }}</small>
                                        <strong>{{ $article->title ?? 'Habbo News' }}</strong>
                                        <em>{{ \Illuminate\Support\Str::limit(strip_tags($article->short_story ?? $article->content ?? ''), 90) }}</em>
                                    </span>
                                    <b>→</b>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="hp-index-panel hp-index-activity hp-reveal">
                    <header class="hp-index-section-head">
                        <div>
                            <span>Community live</span>
                            <h2>Was gerade passiert</h2>
                        </div>
                        <a href="{{ route('community.index') }}">Community öffnen <b>→</b></a>
                    </header>

                    <div class="hp-index-activity__list">
                        @forelse($communityEvents as $event)
                            <article class="hp-index-activity__item">
                                <span class="hp-index-activity__avatar">
                                    @if(!empty($event['look']))
                                        <img src="{{ setting('avatar_imager') }}/{{ $event['look'] }}&direction=2&head_direction=2&headonly=1" alt="">
                                    @else
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.5 11h2.7v9h5.1v-5.6h3.4V20h5.1v-9h2.7L12 3Z"/></svg>
                                    @endif
                                </span>
                                <span class="hp-index-activity__copy">
                                    <strong>{{ $event['username'] ?? 'Habbo' }}</strong>
                                    <span>{{ $event['text'] ?? 'Es gibt etwas Neues in der Community.' }}</span>
                                </span>
                                <time>{{ $formatActivityTime($event['time'] ?? null) }}</time>
                            </article>
                        @empty
                            <div class="hp-index-empty">
                                <strong>Noch ist es ruhig.</strong>
                                <span>Die nächsten Community-Aktivitäten erscheinen automatisch an dieser Stelle.</span>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="hp-index-content__side">
                <section class="hp-index-panel hp-index-status hp-reveal hp-reveal--delay">
                    <header class="hp-index-status__head">
                        <span><i></i> Aus dem Hotel</span>
                        <strong>Community im Blick</strong>
                        <small>Aktuelle Zahlen direkt aus dem Hotel.</small>
                    </header>

                    <div class="hp-index-status__server">
                        <span><i></i></span>
                        <div><small>Bewohner gerade online</small><strong>{{ number_format($onlineUsers, 0, ',', '.') }}</strong></div>
                        <b>Bewohner</b>
                    </div>

                    <div class="hp-index-status__metrics">
                        <div><strong>{{ number_format($onlineUsers, 0, ',', '.') }}</strong><span>Bewohner online</span></div>
                        <div><strong>{{ number_format($activeRoomsCount, 0, ',', '.') }}</strong><span>Aktive Räume</span></div>
                        <div><strong>{{ number_format($upcomingEventsCount, 0, ',', '.') }}</strong><span>Kommende Events</span></div>
                    </div>

                    <a href="{{ auth()->check() ? url('/game/nitro') : route('login') }}" class="hp-index-button hp-index-button--primary hp-index-button--full">
                        {{ auth()->check() ? 'Hotel betreten' : 'Jetzt einloggen' }}
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13.5 5 7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.7l-4.6-4.6L13.5 5Z"/></svg>
                    </a>
                </section>

                <section class="hp-index-panel hp-index-gallery hp-reveal hp-reveal--delay">
                    <header class="hp-index-section-head hp-index-section-head--compact">
                        <div>
                            <span>Aus dem Hotel</span>
                            <h2>Galerie</h2>
                        </div>
                        <a href="{{ route('photos.index') }}">Öffnen <b>→</b></a>
                    </header>

                    <div class="hp-index-gallery__grid hp-index-gallery__grid--{{ $featuredPhotos->count() }}">
                        @forelse($featuredPhotos as $photo)
                            <a href="{{ $photo->url }}" data-fancybox="index-gallery" class="hp-index-gallery__shot {{ $loop->first ? 'hp-index-gallery__shot--main' : '' }}">
                                <img src="{{ $photo->url }}" alt="Habbo Screenshot" loading="lazy">
                            </a>
                        @empty
                            <div class="hp-index-gallery__empty">
                                <strong>Noch keine Hotel-Fotos</strong>
                                <span>Sobald Bewohner Bilder teilen, erscheinen hier die neuesten drei.</span>
                            </div>
                        @endforelse
                    </div>

                    @if($latestPhotos->isNotEmpty())
                        <p>{{ number_format($photosTotal, 0, ',', '.') }} Community-Momente wurden bereits festgehalten.</p>
                    @endif
                </section>

                <section class="hp-index-panel hp-index-today hp-reveal hp-reveal--delay">
                    <header class="hp-index-section-head hp-index-section-head--compact">
                        <div>
                            <span>Heute bei Habbo</span>
                            <h2>Dein nächster Stopp</h2>
                        </div>
                    </header>

                    <div class="hp-index-today__list">
                        @if($nextEvent)
                            <a href="{{ route('community.events.show', $nextEvent) }}" class="hp-index-today__item">
                                <span class="hp-index-today__icon">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v2h2v16H3V5h2V3Zm2 0v4h2V3H7Zm8 0v4h2V3h-2ZM5 9v10h14V9H5Zm3 3h3v3H8v-3Z"/></svg>
                                </span>
                                <span><small>{{ $nextEvent->state_label ?? 'Nächstes Event' }}</small><strong>{{ $nextEvent->title ?? 'Habbo Event' }}</strong><em>{{ $eventDate ?? 'Termin folgt' }}</em></span>
                                <b>→</b>
                            </a>
                        @else
                            <a href="{{ route('community.events.index') }}" class="hp-index-today__item">
                                <span class="hp-index-today__icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14v2h2v16H3V5h2V3Zm2 0v4h2V3H7Zm8 0v4h2V3h-2ZM5 9v10h14V9H5Z"/></svg></span>
                                <span><small>Eventplan</small><strong>Neue Termine folgen</strong><em>Behalte den Eventplan im Blick.</em></span>
                                <b>→</b>
                            </a>
                        @endif

                        @if($featuredRoom)
                            <a href="{{ route('community.rooms.show', $featuredRoom->id) }}" class="hp-index-today__item">
                                <span class="hp-index-today__icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v16H3V4Zm3 3v10h12V7H6Zm2 2h3v3H8V9Zm5 0h3v2h-3V9Z"/></svg></span>
                                <span><small>Beliebter Raum</small><strong>{{ $featuredRoom->name ?? 'Community-Raum' }}</strong><em>von {{ $featuredRoom->username ?? $featuredRoom->owner_name ?? 'Community' }}</em></span>
                                <b>→</b>
                            </a>
                        @else
                            <a href="{{ route('community.rooms.index') }}" class="hp-index-today__item">
                                <span class="hp-index-today__icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18v16H3V4Zm3 3v10h12V7H6Z"/></svg></span>
                                <span><small>Hotel-Navigator</small><strong>Räume entdecken</strong><em>Finde deinen nächsten Lieblingsraum.</em></span>
                                <b>→</b>
                            </a>
                        @endif

                        <a href="{{ $discordUrl }}" target="_blank" rel="noopener" class="hp-index-today__item">
                            <span class="hp-index-today__icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.5 5.3A16 16 0 0 0 15.7 4l-.5 1.1a14 14 0 0 0-6.4 0L8.3 4a16 16 0 0 0-3.8 1.3C2.1 8.9 1.5 12.4 1.8 15.9a15 15 0 0 0 4.7 2.4l1.1-1.6-1.7-.8.4-.3c3.6 1.7 7.5 1.7 11.1 0l.5.3-1.8.8 1.2 1.6a15 15 0 0 0 4.7-2.4c.4-4.1-.7-7.6-2.5-10.6ZM8.7 14.1c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Zm6.6 0c-1.1 0-2-1-2-2.2s.9-2.2 2-2.2 2 1 2 2.2-.9 2.2-2 2.2Z"/></svg></span>
                            <span><small>Discord Community</small><strong>Dabei sein und austauschen</strong><em>Updates, Gespräche und gemeinsame Planung.</em></span>
                            <b>↗</b>
                        </a>
                    </div>
                </section>
            </aside>
        </div>
    </section>

    @push('javascript')
        <script>
            window.HUBBO_AVATAR_IMAGER = @json(setting('avatar_imager'));
        </script>
    @endpush
</x-app-layout>
