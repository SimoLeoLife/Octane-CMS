<nav class="hp-ticket-nav" aria-label="Ticketnavigation">
    <a class="{{ request()->routeIs('help-center.index') ? 'is-active' : '' }}" href="{{ route('help-center.index') }}">
        <span>?</span> Hilfezentrum
    </a>
    <a class="{{ request()->routeIs('help-center.ticket.index', 'help-center.ticket.show') && !request()->routeIs('help-center.ticket.manage') ? 'is-active' : '' }}" href="{{ route('help-center.ticket.index') }}">
        <span>⌁</span> Meine Tickets
    </a>
    <a class="{{ request()->routeIs('help-center.ticket.create') ? 'is-active' : '' }}" href="{{ route('help-center.ticket.create') }}">
        <span>＋</span> Ticket erstellen
    </a>
    @if(hasPermission('manage_website_tickets'))
        <a class="{{ request()->routeIs('help-center.ticket.manage') ? 'is-active' : '' }}" href="{{ route('help-center.ticket.manage') }}">
            <span>⚙</span> Ticketverwaltung
        </a>
    @endif
</nav>
