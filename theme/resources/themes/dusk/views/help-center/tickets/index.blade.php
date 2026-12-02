<x-app-layout>
    @push('title', 'Meine Support-Tickets - ' . setting('hotel_name', 'Habbo Hotel'))

    <section class="hp-ticket-page">
        <div class="hp-ticket-page__glow" aria-hidden="true"></div>
        <div class="hp-container hp-ticket-shell">
            @include('help-center.tickets.partials.navigation')

            <header class="hp-ticket-hero">
                <div>
                    <span class="hp-ticket-kicker"><i></i> Persönlicher Supportbereich</span>
                    <h1>Meine Tickets</h1>
                    <p>Hier findest du alle Anfragen, Antworten des Teams und den aktuellen Bearbeitungsstand.</p>
                </div>
                <a class="hp-ticket-button hp-ticket-button--primary" href="{{ route('help-center.ticket.create') }}">Neues Ticket erstellen</a>
            </header>

            <div class="hp-ticket-stats">
                @foreach($statuses as $status => $label)
                    <a href="{{ route('help-center.ticket.index', array_filter(['status' => $status, 'q' => $search, 'category' => $activeCategory ?: null])) }}" class="is-{{ str_replace('_', '-', $status) }} {{ $activeStatus === $status ? 'is-active' : '' }}">
                        <strong>{{ $stats[$status] ?? 0 }}</strong>
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>

            <section class="hp-ticket-panel">
                <form class="hp-ticket-filter" method="GET" action="{{ route('help-center.ticket.index') }}">
                    <label class="hp-ticket-search">
                        <span aria-hidden="true">⌕</span>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Titel oder Ticketnummer suchen">
                    </label>
                    <select name="status" aria-label="Status filtern">
                        <option value="">Alle Status</option>
                        @foreach($statuses as $status => $label)
                            <option value="{{ $status }}" @selected($activeStatus === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="category" aria-label="Kategorie filtern">
                        <option value="">Alle Kategorien</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) $activeCategory === (int) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit">Filtern</button>
                    @if($search !== '' || $activeStatus || $activeCategory)
                        <a href="{{ route('help-center.ticket.index') }}">Zurücksetzen</a>
                    @endif
                </form>

                <div class="hp-ticket-list">
                    @forelse($tickets as $ticket)
                        <a class="hp-ticket-card {{ in_array((int) $ticket->id, $unreadTicketIds ?? [], true) ? 'is-unread' : '' }}" href="{{ route('help-center.ticket.show', $ticket) }}">
                            <span class="hp-ticket-card__icon">#</span>
                            <span class="hp-ticket-card__content">
                                <span class="hp-ticket-card__topline">
                                    <strong>{{ $ticket->title }}</strong>
                                    @include('help-center.tickets.partials.status', ['status' => $ticket->status])
                                </span>
                                <span class="hp-ticket-card__meta">
                                    <b>#{{ $ticket->reference() }} @if(in_array((int) $ticket->id, $unreadTicketIds ?? [], true)) <em class="hp-ticket-new-label">Neu</em> @endif</b>
                                    <i>•</i>
                                    <span>{{ $ticket->category?->name ?? 'Allgemeine Anfrage' }}</span>
                                    <i>•</i>
                                    <span>{{ $ticket->replies_count }} {{ $ticket->replies_count === 1 ? 'Antwort' : 'Antworten' }}</span>
                                    <i>•</i>
                                    <span>Aktualisiert {{ ($ticket->last_activity_at ?? $ticket->updated_at)?->diffForHumans() }}</span>
                                </span>
                                @if($ticket->latestReply)
                                    <small>Letzte Nachricht von {{ $ticket->latestReply->user?->username ?? 'Support-Team' }}</small>
                                @else
                                    <small>Noch keine Antwort – dein Ticket ist beim Support eingegangen.</small>
                                @endif
                            </span>
                            <span class="hp-ticket-card__arrow">›</span>
                        </a>
                    @empty
                        <div class="hp-ticket-empty">
                            <span>⌁</span>
                            <h2>Keine passenden Tickets gefunden</h2>
                            <p>{{ $search !== '' || $activeStatus || $activeCategory ? 'Passe deine Filter an oder setze sie zurück.' : 'Du hast bisher noch kein Support-Ticket erstellt.' }}</p>
                            <a class="hp-ticket-button hp-ticket-button--primary" href="{{ route('help-center.ticket.create') }}">Erstes Ticket erstellen</a>
                        </div>
                    @endforelse
                </div>

                @if($tickets->hasPages())
                    <div class="hp-ticket-pagination">{{ $tickets->links() }}</div>
                @endif
            </section>
        </div>
    </section>
</x-app-layout>
