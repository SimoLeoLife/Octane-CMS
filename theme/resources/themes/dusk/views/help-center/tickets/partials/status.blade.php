@php
    $ticketStatus = $status ?? $ticket->status ?? 'open';
    $ticketLabel = \App\Models\Help\WebsiteHelpCenterTicket::statuses()[$ticketStatus] ?? 'Offen';
@endphp
<span class="hp-ticket-status is-{{ str_replace('_', '-', $ticketStatus) }}">{{ $ticketLabel }}</span>
