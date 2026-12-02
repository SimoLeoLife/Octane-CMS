@php
    $notificationCount = (int) ($ticketNotification['count'] ?? 0);
    $notificationUrl = $ticketNotification['url'] ?? route('help-center.ticket.index');
@endphp

<a class="hp-ticket-alert {{ $notificationCount > 0 ? 'is-visible' : '' }}"
   href="{{ $notificationUrl }}"
   data-ticket-notification-banner
   @if($notificationCount === 0) hidden @endif>
    <span class="hp-ticket-alert__icon" aria-hidden="true">!</span>
    <span class="hp-ticket-alert__copy">
        <strong data-ticket-notification-title>{{ $ticketNotification['title'] ?? '' }}</strong>
        <small data-ticket-notification-message>{{ $ticketNotification['message'] ?? '' }}</small>
    </span>
    <span class="hp-ticket-alert__count" data-ticket-notification-count>{{ $notificationCount }}</span>
    <span class="hp-ticket-alert__arrow" aria-hidden="true">→</span>
</a>
