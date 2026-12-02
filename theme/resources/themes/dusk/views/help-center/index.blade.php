<x-app-layout>
    @push('title', 'Hilfezentrum - ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $iconSvg = static function (string $key): string {
            return match ($key) {
                'account' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.4 4.4 0 1 0 0-8.8 4.4 4.4 0 0 0 0 8.8Zm-8.2 8.4c.45-4.15 3.55-6.55 8.2-6.55s7.75 2.4 8.2 6.55H3.8Z"/></svg>',
                'game' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.1 7.2h9.8a4.8 4.8 0 0 1 4.65 5.98l-1.05 4.1a3.15 3.15 0 0 1-5.15 1.63L13.8 17.6h-3.6l-1.55 1.3a3.15 3.15 0 0 1-5.15-1.62l-1.05-4.1A4.8 4.8 0 0 1 7.1 7.2Zm.35 3.15v2.15H5.3v1.65h2.15v2.15H9.1v-2.15h2.15V12.5H9.1v-2.15H7.45Zm8.2 1.1a1.15 1.15 0 1 0 0 2.3 1.15 1.15 0 0 0 0-2.3Zm2.65 2.45a1.15 1.15 0 1 0 0 2.3 1.15 1.15 0 0 0 0-2.3Z"/></svg>',
                'shield' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.4 20 5.6v5.55c0 5-3.3 8.45-8 10.05-4.7-1.6-8-5.05-8-10.05V5.6L12 2.4Zm-1.15 12.9 5.25-5.25-1.45-1.45-3.8 3.8-1.95-1.95-1.45 1.45 3.4 3.4Z"/></svg>',
                'support' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-1.2a8 8 0 0 1 16 0V13h-2v-1.2a6 6 0 0 0-12 0V13H4Zm0-.4h2.8v6.1H5.5A2.5 2.5 0 0 1 3 16.2v-1.1a2.5 2.5 0 0 1 1-2.5Zm16 0h-2.8v6.1h1.3a2.5 2.5 0 0 0 2.5-2.5v-1.1a2.5 2.5 0 0 0-1-2.5Zm-2.8 6.1c-.45 1.65-1.75 2.5-3.9 2.5h-1.8v-1.7h1.8c1.15 0 1.85-.27 2.15-.8h1.75Z"/></svg>',
                'shop' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.2l1.1 10.05a2.2 2.2 0 0 0 2.18 1.95h8.65a2.2 2.2 0 0 0 2.15-1.72L21 7H6.2l-.25-2.2A1.6 1.6 0 0 0 4.36 3.4H3V4Zm5.8 13.8a1.7 1.7 0 1 0 0 3.4 1.7 1.7 0 0 0 0-3.4Zm8.1 0a1.7 1.7 0 1 0 0 3.4 1.7 1.7 0 0 0 0-3.4Z"/></svg>',
                'technical' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13.2 2 .55 2.25c.62.2 1.2.45 1.75.75l1.98-1.2 2.72 2.72L19 8.5c.3.55.55 1.13.75 1.75L22 10.8v3.4l-2.25.55c-.2.62-.45 1.2-.75 1.75l1.2 1.98-2.72 2.72L15.5 20c-.55.3-1.13.55-1.75.75L13.2 23H9.8l-.55-2.25A8.2 8.2 0 0 1 7.5 20l-1.98 1.2-2.72-2.72L4 16.5a8.2 8.2 0 0 1-.75-1.75L1 14.2v-3.4l2.25-.55C3.45 9.63 3.7 9.05 4 8.5L2.8 6.52 5.52 3.8 7.5 5c.55-.3 1.13-.55 1.75-.75L9.8 2h3.4ZM11.5 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg>',
                'lock' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h1.2A2.8 2.8 0 0 1 21 12.8v6.4a2.8 2.8 0 0 1-2.8 2.8H5.8A2.8 2.8 0 0 1 3 19.2v-6.4A2.8 2.8 0 0 1 5.8 10H7Zm2 0h6V7a3 3 0 0 0-6 0v3Zm3 3.2a1.65 1.65 0 0 0-1 2.96V19h2v-2.84a1.65 1.65 0 0 0-1-2.96Z"/></svg>',
                'ticket' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.2A2.2 2.2 0 0 1 5.2 4h13.6A2.2 2.2 0 0 1 21 6.2V9a3 3 0 0 0 0 6v2.8a2.2 2.2 0 0 1-2.2 2.2H5.2A2.2 2.2 0 0 1 3 17.8V15a3 3 0 0 0 0-6V6.2Zm8 1.3v2h2v-2h-2Zm0 3.5v2h2v-2h-2Zm0 3.5v2h2v-2h-2Z"/></svg>',
                'warning' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.25 3.6a2 2 0 0 1 3.5 0l8 14.4a2 2 0 0 1-1.75 3H4a2 2 0 0 1-1.75-3l8-14.4ZM11 8v6h2V8h-2Zm0 8v2h2v-2h-2Z"/></svg>',
                'flag' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 2.5h2V4h10.8l-1.4 3.5 1.4 3.5H7v10.5H5v-19Zm2 3.5v3h7.85l-.65-1.5.65-1.5H7Z"/></svg>',
                'gavel' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13.7 3.2 7.1 7.1-2.1 2.1-1.05-1.05-4.1 4.1 1.05 1.05-2.1 2.1-7.1-7.1 2.1-2.1 1.05 1.05 4.1-4.1L11.6 5.3l2.1-2.1Zm.4 4.55-4.1 4.1 2.15 2.15 4.1-4.1-2.15-2.15ZM3.2 18.5h8.6V21H3.2v-2.5Z"/></svg>',
                'bell' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4h2v2.15c3.18.48 5.58 3.16 5.92 6.85H20v2H4v-2h1.08C5.42 9.31 7.82 6.63 11 6.15V4Zm-3.9 9h9.8c-.35-2.84-2.24-4.9-4.9-4.9S7.45 10.16 7.1 13ZM3 17h18v2H3v-2Zm5 3h8v2H8v-2Z"/></svg>',
                default => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5a9.5 9.5 0 1 0 0 19 9.5 9.5 0 0 0 0-19Zm-.15 14.2a1.3 1.3 0 1 1 0 2.6 1.3 1.3 0 0 1 0-2.6ZM12 5.8c2.35 0 4.15 1.35 4.15 3.45 0 1.75-.95 2.65-2.2 3.45-.85.55-1.15.9-1.15 1.75v.45h-2v-.65c0-1.4.65-2.15 1.75-2.85.95-.6 1.55-1.05 1.55-2 0-1.05-.85-1.65-2.15-1.65-1.2 0-2.1.55-2.9 1.45L7.6 7.85C8.7 6.55 10.1 5.8 12 5.8Z"/></svg>',
            };
        };

        if ($categories->isEmpty()) {
            $categories = collect([
                ['name' => 'Einstieg & Konto', 'slug' => 'einstieg-konto', 'description' => 'Registrierung, Login, Passwort und Kontoverwaltung', 'icon_key' => 'account', 'accent_color' => '#8edb32', 'articles_count' => 0],
                ['name' => 'Hotel & Spielhilfe', 'slug' => 'hotel-spielhilfe', 'description' => 'Spielanleitungen, Funktionen und Events', 'icon_key' => 'game', 'accent_color' => '#35bdf3', 'articles_count' => 0],
                ['name' => 'Sicherheit & Regeln', 'slug' => 'sicherheit-regeln', 'description' => 'Meldungen, Ban Appeals und Sicherheit', 'icon_key' => 'shield', 'accent_color' => '#f5bd2c', 'articles_count' => 0],
                ['name' => 'Tickets & Support', 'slug' => 'tickets-support', 'description' => 'Support-Tickets, Status und Kontaktmöglichkeiten', 'icon_key' => 'support', 'accent_color' => '#c35af2', 'articles_count' => 0],
                ['name' => 'Käufe & Shop', 'slug' => 'kaeufe-shop', 'description' => 'Taler, Diamanten, Shop und Zahlungen', 'icon_key' => 'shop', 'accent_color' => '#f2b62c', 'articles_count' => 0],
                ['name' => 'Technische Hilfe', 'slug' => 'technische-hilfe', 'description' => 'Verbindungsprobleme, Fehler und Lösungen', 'icon_key' => 'technical', 'accent_color' => '#52d6e7', 'articles_count' => 0],
            ])->map(fn ($item) => (object) $item);
        }

        if ($featuredArticles->isEmpty() && ! $searchActive) {
            $featuredArticles = collect([
                ['title' => 'Passwort vergessen – was tun?', 'slug' => 'passwort-vergessen-was-tun', 'excerpt' => 'So setzt du dein Passwort zurück und erhältst wieder Zugriff auf dein Konto.', 'content' => 'Nutze die Passwort-vergessen-Funktion auf der Startseite und prüfe anschließend dein Postfach.', 'icon_key' => 'lock', 'badge' => 'Konto', 'category' => ['accent_color' => '#8edb32']],
                ['title' => 'Wie erstelle ich ein Ticket?', 'slug' => 'wie-erstelle-ich-ein-ticket', 'excerpt' => 'Schritt-für-Schritt-Anleitung zum Erstellen eines Support-Tickets.', 'content' => 'Wähle eine passende Kategorie und beschreibe dein Anliegen vollständig.', 'icon_key' => 'ticket', 'badge' => 'Support', 'category' => ['accent_color' => '#c35af2']],
                ['title' => 'Warum kann ich mich nicht einloggen?', 'slug' => 'warum-kann-ich-mich-nicht-einloggen', 'excerpt' => 'Mögliche Gründe und Lösungen, wenn dein Login nicht funktioniert.', 'content' => 'Prüfe deine Zugangsdaten und lösche bei Bedarf die Website-Daten deines Browsers.', 'icon_key' => 'warning', 'badge' => 'Konto', 'category' => ['accent_color' => '#f05b4f']],
                ['title' => 'VPN-Freischaltung beantragen', 'slug' => 'vpn-freischaltung-beantragen', 'excerpt' => 'So beantragst du die Prüfung und Freischaltung deiner Verbindung.', 'content' => 'Erstelle ein Ticket und erkläre, weshalb deine Verbindung fälschlich blockiert wird.', 'icon_key' => 'shield', 'badge' => 'Sicherheit', 'category' => ['accent_color' => '#35bdf3']],
                ['title' => 'Betrug oder verdächtiges Verhalten melden', 'slug' => 'betrug-verdaechtiges-verhalten-melden', 'excerpt' => 'Melde Scammer oder verdächtige Aktivitäten mit nachvollziehbaren Angaben.', 'content' => 'Nenne Benutzername, Zeitpunkt, Ablauf und füge vorhandene Belege hinzu.', 'icon_key' => 'flag', 'badge' => 'Sicherheit', 'category' => ['accent_color' => '#ed7046']],
                ['title' => 'Ban Appeal einreichen', 'slug' => 'ban-appeal-einreichen', 'excerpt' => 'Du wurdest gebannt? Reiche hier einen sachlichen Widerspruch ein.', 'content' => 'Beschreibe den Vorfall ruhig und vollständig. Das Team prüft den Fall anhand der Protokolle.', 'icon_key' => 'gavel', 'badge' => 'Sicherheit', 'category' => ['accent_color' => '#f5bd2c']],
            ])->map(function ($item) {
                $item['category'] = (object) $item['category'];
                return (object) $item;
            });
        }

        if ($faqs->isEmpty()) {
            $faqs = collect([
                ['question' => 'Wie kann ich mein Passwort zurücksetzen?', 'answer' => 'Nutze auf der Startseite „Passwort vergessen“ und prüfe danach dein E-Mail-Postfach sowie den Spam-Ordner.'],
                ['question' => 'Wie beantrage ich eine VPN-Freischaltung?', 'answer' => 'Erstelle ein Support-Ticket und erkläre kurz, weshalb die Verbindung fälschlich blockiert wird.'],
                ['question' => 'Wie melde ich einen Betrugsfall?', 'answer' => 'Nenne Benutzername, Zeitpunkt und Ablauf. Ergänze vorhandene Belege und bewahre Originalscreenshots auf.'],
                ['question' => 'Wie kann ich einen Ban Appeal einreichen?', 'answer' => 'Wähle beim Ticket die passende Kategorie und schildere den Sachverhalt sachlich und vollständig.'],
                ['question' => 'Warum wurde mein Talerstand nicht aktualisiert?', 'answer' => 'Lade die Seite und den Hotelclient neu. Bleibt der Stand unverändert, erstelle ein Ticket mit Zeitpunkt und einer kurzen Beschreibung.'],
                ['question' => 'Was kann ich tun, wenn der Hotelclient nicht lädt?', 'answer' => 'Aktualisiere die Seite vollständig, lösche Browser-Cache und Website-Daten und teste einen aktuellen Browser ohne störende Erweiterungen.'],
            ])->map(fn ($item) => (object) $item);
        }

        $statusMeta = [
            'open' => ['label' => 'Offen', 'class' => 'is-open'],
            'in_progress' => ['label' => 'In Bearbeitung', 'class' => 'is-progress'],
            'answered' => ['label' => 'Beantwortet', 'class' => 'is-answered'],
            'closed' => ['label' => 'Geschlossen', 'class' => 'is-closed'],
        ];

        $avatarImager = setting('avatar_imager');
        $ticketCreateUrl = auth()->check()
            ? route('help-center.ticket.create')
            : route('help-center.ticket.login', ['target' => 'create']);
        $myTicketsUrl = auth()->check()
            ? route('help-center.ticket.index')
            : route('help-center.ticket.login', ['target' => 'index']);
        $discordUrl = setting('discord_invitation_link', '#');
        $horizonSearchIndex = collect($searchArticles ?? [])->map(function ($article) {
            return [
                'title' => $article->title,
                'text' => trim(implode(' ', array_filter([
                    $article->title,
                    $article->excerpt,
                    $article->content,
                    $article->search_terms,
                    $article->badge,
                    optional($article->category)->name,
                ]))),
                'url' => route('help-center.index', ['q' => $article->title]) . '#beliebte-artikel',
            ];
        })->values();
    @endphp

    <section class="hp-horizon" data-horizon-help-center>
        <div class="hp-horizon__background" aria-hidden="true"></div>
        <div class="hp-horizon__glow hp-horizon__glow--left" aria-hidden="true"></div>
        <div class="hp-horizon__glow hp-horizon__glow--right" aria-hidden="true"></div>

        <div class="hp-container hp-horizon__content">
            <section class="hp-horizon-hero hp-reveal">
                <div class="hp-horizon-hero__copy">
                    <span class="hp-horizon-kicker"><i></i> Habbo Prime Hilfezentrum</span>
                    <h1>Wie können wir dir helfen?</h1>
                    <p>Finde Antworten auf häufige Fragen, hilfreiche Anleitungen und erstelle ein Support-Ticket, wenn du weitere Hilfe benötigst.</p>

                    <div class="hp-horizon-search-shell">
                        <form class="hp-horizon-search" action="{{ route('help-center.index') }}" method="GET" data-horizon-search-form role="search">
                            <button class="hp-horizon-search__submit" type="submit" aria-label="Suche starten">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m20.3 19-4.15-4.15a7.4 7.4 0 1 0-1.3 1.3L19 20.3 20.3 19ZM5.3 10.4a5.1 5.1 0 1 1 10.2 0 5.1 5.1 0 0 1-10.2 0Z"/></svg>
                            </button>
                            <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Suche nach Hilfeartikeln, Tickets oder Themen..." autocomplete="off" aria-autocomplete="list" aria-controls="horizon-search-results" aria-expanded="false" data-horizon-search-input>
                        </form>

                        <div id="horizon-search-results" class="hp-horizon-search-results" role="listbox" aria-label="Suchergebnisse" aria-hidden="true" data-horizon-search-results hidden>
                            <strong data-horizon-search-title>Suchergebnisse</strong>
                            <div data-horizon-search-list></div>
                            <p data-horizon-search-empty hidden>Keine passenden Themen gefunden.</p>
                        </div>
                    </div>

                    <div class="hp-horizon-hero__actions">
                        <a class="hp-horizon-button hp-horizon-button--primary" data-turbolinks="false" href="{{ $ticketCreateUrl }}">
                            {!! $iconSvg('ticket') !!}<span>Ticket erstellen</span>
                        </a>
                        <a class="hp-horizon-button hp-horizon-button--secondary" href="{{ $myTicketsUrl }}">
                            {!! $iconSvg('support') !!}<span>Meine Tickets</span>
                        </a>
                    </div>
                </div>

                <div class="hp-horizon-hero__art" aria-hidden="true">
                    <img src="{{ asset('assets/images/help-center/horizon-support-desk.png') }}" alt="">
                </div>
            </section>

            @auth
                @include('help-center.tickets.partials.notification-banner', ['ticketNotification' => $ticketNotification])
            @endauth

            @if(! $contentReady)
                <div class="hp-horizon-setup-note" role="status">
                    <strong>Horizon-Inhalte vorbereitet</strong>
                    <span>Führe <code>php artisan migrate --force</code> aus, damit Kategorien, Artikel und FAQ aus der Datenbank geladen werden.</span>
                </div>
            @endif

            <section class="hp-horizon-categories" aria-label="Hilfekategorien">
                @foreach($categories as $category)
                    <a class="hp-horizon-category hp-reveal"
                       style="--horizon-accent: {{ $category->accent_color }}"
                       href="{{ route('help-center.index', ['q' => $category->name]) }}#beliebte-artikel"
                       data-horizon-search-item
                       data-horizon-search-title="{{ $category->name }}"
                       data-horizon-search-text="{{ $category->name }} {{ $category->description }}">
                        <span class="hp-horizon-category__icon">{!! $iconSvg($category->icon_key) !!}</span>
                        <strong>{{ $category->name }}</strong>
                        <p>{{ $category->description }}</p>
                        <span class="hp-horizon-category__footer">
                            <small>{{ (int) ($category->articles_count ?? 0) > 0 ? $category->articles_count . ' Artikel' : 'Themen entdecken' }}</small>
                            <b>→</b>
                        </span>
                    </a>
                @endforeach
            </section>

            <div class="hp-horizon-main-grid">
                <section class="hp-horizon-panel hp-horizon-articles" id="beliebte-artikel">
                    <header class="hp-horizon-panel__head">
                        <div>
                            <span class="hp-horizon-panel__icon">★</span>
                            <div>
                                <h2>{{ $searchActive ? 'Suchergebnisse' : 'Beliebte Hilfeartikel' }}</h2>
                                <p>{{ $searchActive ? $searchResultCount . ' passende Hilfeartikel gefunden.' : 'Schnelle Antworten auf häufige Fragen.' }}</p>
                            </div>
                        </div>
                        @if($searchActive)
                            <a href="{{ route('help-center.index') }}#beliebte-artikel">Suche zurücksetzen</a>
                        @else
                            <button type="button" data-horizon-focus-search>Alle Artikel anzeigen</button>
                        @endif
                    </header>

                    <div class="hp-horizon-article-grid">
                        @forelse($featuredArticles as $article)
                            @php
                                $articleAccent = optional($article->category)->accent_color ?: '#8edb32';
                            @endphp
                            <details class="hp-horizon-article"
                                     id="article-{{ $article->slug }}"
                                     data-horizon-accordion-group="articles"
                                     style="--horizon-accent: {{ $articleAccent }}"
                                     data-horizon-search-item
                                     data-horizon-search-title="{{ $article->title }}"
                                     data-horizon-search-text="{{ $article->title }} {{ $article->excerpt }} {{ $article->badge }}">
                                <summary>
                                    <span class="hp-horizon-article__icon">{!! $iconSvg($article->icon_key) !!}</span>
                                    <span class="hp-horizon-article__copy">
                                        <strong>{{ $article->title }}</strong>
                                        <small>{{ $article->excerpt }}</small>
                                    </span>
                                    @if($article->badge)
                                        <b>{{ $article->badge }}</b>
                                    @endif
                                    <i>⌄</i>
                                </summary>
                                <div class="hp-horizon-article__answer">{{ $article->content }}</div>
                            </details>
                        @empty
                            <div class="hp-horizon-article-empty">
                                <span>{!! $iconSvg('support') !!}</span>
                                <div>
                                    <strong>Keine passenden Hilfeartikel gefunden</strong>
                                    <p>Versuche einen kürzeren Suchbegriff oder wähle eine der Hilfekategorien.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <button class="hp-horizon-more" type="button" data-horizon-focus-search>
                        Weitere Artikel durchsuchen <span>⌄</span>
                    </button>
                </section>

                <section class="hp-horizon-panel hp-horizon-tickets" id="meine-tickets">
                    <header class="hp-horizon-panel__head">
                        <div>
                            <span class="hp-horizon-panel__icon">⌁</span>
                            <div><h2>Support-Tickets</h2><p>Reiche ein Ticket ein und behalte den Status im Blick.</p></div>
                        </div>
                        @if(auth()->check() && hasPermission('manage_website_tickets'))
                            <a data-turbolinks="false" href="{{ route('help-center.ticket.manage') }}">Verwaltung</a>
                        @else
                            <a data-turbolinks="false" href="{{ $ticketCreateUrl }}">Neues Ticket</a>
                        @endif
                    </header>

                    <div class="hp-horizon-ticket-stats">
                        <span class="is-open"><b>{{ $ticketCounts['open'] }}</b> Offen</span>
                        <span class="is-progress"><b>{{ $ticketCounts['progress'] }}</b> In Bearbeitung</span>
                        <span class="is-answered"><b>{{ $ticketCounts['answered'] }}</b> Beantwortet</span>
                    </div>

                    <div class="hp-horizon-ticket-list {{ auth()->check() && $ticketPreview->isNotEmpty() ? '' : 'hp-horizon-ticket-list--empty' }}">
                        @auth
                            @forelse($ticketPreview as $ticket)
                                @php
                                    $meta = $statusMeta[$ticket->horizon_status] ?? $statusMeta['open'];
                                @endphp
                                <a data-turbolinks="false" href="{{ route('help-center.ticket.show', $ticket) }}" class="hp-horizon-ticket-row">
                                    <span class="hp-horizon-ticket-row__avatar">
                                        <img src="{{ $avatarImager }}{{ auth()->user()->look }}&direction=2&head_direction=2&gesture=sml" alt="">
                                    </span>
                                    <span class="hp-horizon-ticket-row__copy">
                                        <strong>{{ \Illuminate\Support\Str::limit($ticket->title, 42) }}</strong>
                                        <small>#TKT-{{ str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT) }} · {{ $ticket->updated_at ? $ticket->updated_at->diffForHumans() : 'Zeitpunkt offen' }}</small>
                                    </span>
                                    <b class="hp-horizon-ticket-status {{ $meta['class'] }}">{{ $meta['label'] }}</b>
                                </a>
                            @empty
                                <div class="hp-horizon-ticket-empty">
                                    <span>{!! $iconSvg('ticket') !!}</span>
                                    <div><strong>Noch keine Tickets</strong><p>Erstelle dein erstes Ticket, sobald du persönliche Hilfe benötigst.</p></div>
                                </div>
                            @endforelse
                        @else
                            <div class="hp-horizon-ticket-empty">
                                <span>{!! $iconSvg('account') !!}</span>
                                <div><strong>Anmelden für deine Ticketübersicht</strong><p>Nach dem Login siehst du offene, bearbeitete und beantwortete Anfragen direkt hier.</p></div>
                            </div>
                        @endauth
                    </div>

                    <a class="hp-horizon-ticket-link" data-turbolinks="false" href="{{ auth()->check() ? $myTicketsUrl : $ticketCreateUrl }}">
                        {{ auth()->check() ? 'Alle Tickets anzeigen' : 'Ticket erstellen' }} <span>→</span>
                    </a>
                </section>
            </div>

            <section class="hp-horizon-panel hp-horizon-faq">
                <header class="hp-horizon-panel__head hp-horizon-panel__head--compact">
                    <div>
                        <span class="hp-horizon-panel__icon">?</span>
                        <div><h2>Häufige Fragen</h2><p>Kompakte Antworten ohne lange Suche.</p></div>
                    </div>
                </header>

                @php
                    $faqItems = $faqs->values();
                    $faqColumns = collect([0, 1])->map(function (int $column) use ($faqItems) {
                        return $faqItems
                            ->map(fn ($faq, int $index) => ['faq' => $faq, 'order' => $index])
                            ->filter(fn (array $entry) => $entry['order'] % 2 === $column)
                            ->values();
                    });
                @endphp

                <div class="hp-horizon-faq__columns">
                    @foreach($faqColumns as $faqColumn)
                        <div class="hp-horizon-faq__column">
                            @foreach($faqColumn as $faqEntry)
                                @php
                                    $faq = $faqEntry['faq'];
                                @endphp
                                <details class="hp-horizon-faq-item"
                                         style="--hp-faq-order: {{ $faqEntry['order'] }}"
                                         data-horizon-accordion-group="faqs"
                                         data-horizon-search-item
                                         data-horizon-search-title="{{ $faq->question }}"
                                         data-horizon-search-text="{{ $faq->question }} {{ $faq->answer }}">
                                    <summary><strong>{{ $faq->question }}</strong><span>⌄</span></summary>
                                    <p>{{ $faq->answer }}</p>
                                </details>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="hp-horizon-cta">
                <span class="hp-horizon-cta__bell" aria-hidden="true">{!! $iconSvg('bell') !!}</span>
                <div>
                    <h2>Noch nicht fündig geworden? Unser Team hilft dir weiter.</h2>
                    <p>Erstelle ein Ticket oder kontaktiere unseren Support direkt.</p>
                </div>
                <div class="hp-horizon-cta__actions">
                    <a class="hp-horizon-button hp-horizon-button--primary" data-turbolinks="false" href="{{ $ticketCreateUrl }}">
                        {!! $iconSvg('ticket') !!}<span>Ticket erstellen</span>
                    </a>
                    <a class="hp-horizon-button hp-horizon-button--secondary" href="{{ $discordUrl }}" target="_blank" rel="noopener">
                        {!! $iconSvg('support') !!}<span>Support kontaktieren</span>
                    </a>
                </div>
            </section>
        </div>
        <script type="application/json" data-horizon-search-index>@json($horizonSearchIndex)</script>
    </section>

    @push('javascript')
        <script src="{{ asset('assets/js/horizon-help-center.js') }}?v={{ config('hubbo-prime.asset_version', '38.5.5') }}"></script>
    @endpush
</x-app-layout>
