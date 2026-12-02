<x-app-layout>
    @push('title', 'Ticketverwaltung - ' . setting('hotel_name', 'Habbo Hotel'))

    <section class="hp-ticket-page hp-ticket-page--management">
        <div class="hp-ticket-page__glow" aria-hidden="true"></div>
        <div class="hp-container hp-ticket-shell">
            @include('help-center.tickets.partials.navigation')

            <header class="hp-ticket-hero">
                <div>
                    <span class="hp-ticket-kicker"><i></i> Interner Supportbereich</span>
                    <h1>Ticketverwaltung</h1>
                    <p>Offene Anliegen priorisieren, übernehmen und nachvollziehbar beantworten.</p>
                </div>
                <a class="hp-ticket-button hp-ticket-button--secondary" href="{{ route('help-center.ticket.index') }}">Meine Tickets</a>
            </header>

            <div class="hp-ticket-stats">
                @foreach($statuses as $status => $label)
                    <a href="{{ route('help-center.ticket.manage', array_filter(['status' => $status, 'q' => $search, 'category' => $activeCategory ?: null, 'priority' => $activePriority, 'assignment' => $activeAssignment !== 'all' ? $activeAssignment : null])) }}" class="is-{{ str_replace('_', '-', $status) }} {{ $activeStatus === $status ? 'is-active' : '' }}">
                        <strong>{{ $stats[$status] ?? 0 }}</strong>
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>

            <section class="hp-ticket-panel">
                <form class="hp-ticket-filter hp-ticket-filter--management" method="GET" action="{{ route('help-center.ticket.manage') }}">
                    <label class="hp-ticket-search">
                        <span aria-hidden="true">⌕</span>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Ticketnummer, Titel oder Benutzer">
                    </label>
                    <select name="status" aria-label="Status filtern">
                        <option value="">Alle Status</option>
                        @foreach($statuses as $status => $label)
                            <option value="{{ $status }}" @selected($activeStatus === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="priority" aria-label="Priorität filtern">
                        <option value="">Alle Prioritäten</option>
                        @foreach($priorities as $priority => $label)
                            <option value="{{ $priority }}" @selected($activePriority === $priority)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="category" aria-label="Kategorie filtern">
                        <option value="">Alle Kategorien</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) $activeCategory === (int) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <select name="assignment" aria-label="Zuständigkeit filtern">
                        <option value="all" @selected($activeAssignment === 'all')>Alle Zuständigkeiten</option>
                        <option value="mine" @selected($activeAssignment === 'mine')>Mir zugewiesen</option>
                        <option value="unassigned" @selected($activeAssignment === 'unassigned')>Unzugewiesen</option>
                    </select>
                    <button type="submit">Filtern</button>
                    @if($search !== '' || $activeStatus || $activePriority || $activeCategory || $activeAssignment !== 'all')
                        <a href="{{ route('help-center.ticket.manage') }}">Zurücksetzen</a>
                    @endif
                </form>

                <div class="hp-ticket-manage-list">
                    <div class="hp-ticket-manage-list__head">
                        <span>Ticket</span><span>Benutzer</span><span>Zuständigkeit</span><span>Status</span><span>Aktivität</span>
                    </div>
                    @forelse($tickets as $ticket)
                        <a class="hp-ticket-manage-row is-priority-{{ $ticket->priority }} {{ in_array((int) $ticket->id, $unreadTicketIds ?? [], true) ? 'is-unread' : '' }}" href="{{ route('help-center.ticket.show', $ticket) }}">
                            <span class="hp-ticket-manage-row__ticket">
                                <b>#{{ $ticket->reference() }} @if(in_array((int) $ticket->id, $unreadTicketIds ?? [], true)) <em class="hp-ticket-new-label">Neu</em> @endif</b>
                                <strong>{{ $ticket->title }}</strong>
                                <small>{{ $ticket->category?->name ?? 'Allgemein' }} · {{ $ticket->replies_count }} Antworten · {{ $ticket->priorityLabel() }}</small>
                            </span>
                            <span class="hp-ticket-manage-row__user">
                                <i><img src="{{ setting('avatar_imager') }}{{ $ticket->user?->look }}&direction=2&head_direction=2&gesture=sml&size=m" alt=""></i>
                                <b>{{ $ticket->user?->username ?? 'Gelöschter Benutzer' }}</b>
                            </span>
                            <span class="hp-ticket-manage-row__assignee">{{ $ticket->assignee?->username ?? 'Nicht zugewiesen' }}</span>
                            <span>@include('help-center.tickets.partials.status', ['status' => $ticket->status])</span>
                            <span class="hp-ticket-manage-row__activity">
                                <b>{{ ($ticket->last_activity_at ?? $ticket->updated_at)?->diffForHumans() }}</b>
                                <small>{{ $ticket->latestReply?->user?->username ? 'von ' . $ticket->latestReply->user->username : 'Ticket erstellt' }}</small>
                            </span>
                        </a>
                    @empty
                        <div class="hp-ticket-empty">
                            <span>✓</span>
                            <h2>Keine Tickets in dieser Auswahl</h2>
                            <p>Für die gewählten Filter gibt es derzeit keine passenden Anfragen.</p>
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
