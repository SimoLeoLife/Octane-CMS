<x-app-layout>
    @push('title', $event->title . ' – Eventplan')

    <div class="hp-unity-community-bg" aria-hidden="true"></div>

    <div class="hp-event-page hp-event-detail-page">
        <section class="hp-event-detail-hero {{ $event->image_url ? 'has-image' : '' }}" @if($event->image_url) style="--event-image: url('{{ $event->image_url }}')" @endif>
            <div class="hp-event-detail-hero__copy">
                <a class="hp-event-back" href="{{ route('community.events.index', ['month' => $event->starts_at?->format('Y-m')]) }}">← Zurück zum Eventplan</a>
                <span class="hp-event-status hp-event-status--{{ $event->state_key }}">{{ $event->state_label }}</span>
                <h1>{{ $event->title }}</h1>
                <p>{{ $event->short_description ?: 'Ein Community-Event im Habbo Hotel.' }}</p>
                @if($canManageEvents)
                    <div class="hp-event-detail-hero__actions">
                        <a class="hp-unity-button hp-unity-button--manage" href="{{ $manageUrl }}" target="_blank" rel="noopener">Event bearbeiten</a>
                    </div>
                @endif
            </div>
        </section>

        <div class="hp-event-detail-layout">
            <article class="hp-event-detail-content">
                <span>Eventbeschreibung</span>
                <h2>Darum geht es</h2>
                <div class="hp-event-detail-text">
                    {!! nl2br(e($event->description ?: $event->short_description ?: 'Weitere Informationen zu diesem Event folgen in Kürze.')) !!}
                </div>

                @if($event->state_key === 'live')
                    <a class="hp-event-join" href="{{ $event->client_url }}">
                        <span>●</span>
                        <div><small>Das Event läuft gerade</small><strong>Raum jetzt betreten</strong></div>
                        <i>→</i>
                    </a>
                @elseif($event->state_key === 'planned')
                    <div class="hp-event-waiting">
                        <span>◷</span>
                        <div><strong>Noch nicht gestartet</strong><p>Der Raum-Button wird automatisch verfügbar, sobald das Event beginnt.</p></div>
                    </div>
                @endif
            </article>

            <aside class="hp-event-detail-sidebar">
                <section>
                    <span>Termin</span>
                    <dl>
                        <div><dt>Datum</dt><dd>{{ $event->starts_at?->translatedFormat('l, d. F Y') }}</dd></div>
                        <div><dt>Beginn</dt><dd>{{ $event->starts_at?->format('H:i') }} Uhr</dd></div>
                        @if($event->ends_at)
                            <div><dt>Ende</dt><dd>{{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('H:i') . ' Uhr' : $event->ends_at->translatedFormat('d. M, H:i') . ' Uhr' }}</dd></div>
                        @endif
                    </dl>
                </section>

                <section>
                    <span>Treffpunkt & Team</span>
                    <dl>
                        <div><dt>Ort</dt><dd>{{ $event->location_display }}</dd></div>
                        <div><dt>Veranstalter</dt><dd>{{ $event->host_display_name }}</dd></div>
                        @if($event->room_id)<div><dt>Raum-ID</dt><dd>#{{ $event->room_id }}</dd></div>@endif
                    </dl>
                </section>

                <a class="hp-event-sidebar-link" href="{{ route('community.events.index') }}">Alle Events ansehen →</a>
            </aside>
        </div>
    </div>
</x-app-layout>
