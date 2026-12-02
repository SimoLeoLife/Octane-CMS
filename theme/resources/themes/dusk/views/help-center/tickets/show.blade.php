<x-app-layout>
    @push('title', '#' . $ticket->reference() . ' · ' . $ticket->title)

    @php
        $ownerRank = $ticket->user?->permission?->rank_name ?? 'Bewohner';
        $lastActivity = $ticket->last_activity_at ?? $ticket->updated_at;
    @endphp

    <section class="hp-ticket-page">
        <div class="hp-ticket-page__glow" aria-hidden="true"></div>
        <div class="hp-container hp-ticket-shell">
            @include('help-center.tickets.partials.navigation')

            <header class="hp-ticket-detail-head">
                <div class="hp-ticket-detail-head__main">
                    <a class="hp-ticket-back" href="{{ $isStaffView ? route('help-center.ticket.manage') : route('help-center.ticket.index') }}">← Zurück zur Übersicht</a>
                    <span class="hp-ticket-kicker"><i></i> #{{ $ticket->reference() }}</span>
                    <h1>{{ $ticket->title }}</h1>
                    <div class="hp-ticket-detail-head__meta">
                        @include('help-center.tickets.partials.status', ['status' => $ticket->status])
                        <span>{{ $ticket->category?->name ?? 'Allgemeine Anfrage' }}</span>
                        <span>Erstellt {{ $ticket->created_at?->format('d.m.Y · H:i') }} Uhr</span>
                        <span>Aktualisiert {{ $lastActivity?->diffForHumans() }}</span>
                    </div>
                </div>

                <div class="hp-ticket-detail-head__actions">
                    @if($ticket->isOpen())
                        <form method="POST" action="{{ route('help-center.ticket.close', $ticket) }}" data-confirm="Möchtest du dieses Ticket wirklich schließen?">
                            @csrf
                            @method('PATCH')
                            <button class="hp-ticket-button hp-ticket-button--secondary" type="submit">Ticket schließen</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('help-center.ticket.reopen', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <button class="hp-ticket-button hp-ticket-button--primary" type="submit">Ticket wieder öffnen</button>
                        </form>
                    @endif
                </div>
            </header>

            <div class="hp-ticket-detail-grid">
                <section class="hp-ticket-conversation">
                    <article class="hp-ticket-message hp-ticket-message--owner">
                        <header>
                            <span class="hp-ticket-message__avatar"><img src="{{ setting('avatar_imager') }}{{ $ticket->user?->look }}&direction=2&head_direction=2&gesture=sml&size=m" alt=""></span>
                            <span><strong>{{ $ticket->user?->username ?? 'Gelöschter Benutzer' }}</strong><small>{{ $ownerRank }} · Ticket erstellt</small></span>
                            <time datetime="{{ $ticket->created_at?->toIso8601String() }}">{{ $ticket->created_at?->format('d.m.Y · H:i') }} Uhr</time>
                        </header>
                        <div class="hp-ticket-message__body">{!! $ticket->content !!}</div>
                    </article>

                    @foreach($ticket->replies as $reply)
                        @php
                            $isSupportReply = (int) $reply->user_id !== (int) $ticket->user_id;
                            $replyRank = $reply->user?->permission?->rank_name ?? ($isSupportReply ? 'Support-Team' : 'Bewohner');
                        @endphp
                        <article class="hp-ticket-message {{ $isSupportReply ? 'hp-ticket-message--support' : 'hp-ticket-message--owner' }}">
                            <header>
                                <span class="hp-ticket-message__avatar"><img src="{{ setting('avatar_imager') }}{{ $reply->user?->look }}&direction=2&head_direction=2&gesture=sml&size=m" alt=""></span>
                                <span><strong>{{ $reply->user?->username ?? 'Gelöschter Benutzer' }}</strong><small>{{ $replyRank }}{{ $isSupportReply ? ' · Offizielle Antwort' : '' }}</small></span>
                                <time datetime="{{ $reply->created_at?->toIso8601String() }}">{{ $reply->created_at?->format('d.m.Y · H:i') }} Uhr</time>
                            </header>
                            <div class="hp-ticket-message__body">{!! $reply->content !!}</div>
                        </article>
                    @endforeach

                    @if($ticket->isOpen())
                        <section class="hp-ticket-reply hp-ticket-panel">
                            <div class="hp-ticket-reply__head">
                                <span>↗</span>
                                <div><h2>{{ $isStaffView ? 'Support-Antwort schreiben' : 'Auf das Ticket antworten' }}</h2><p>{{ $isStaffView ? 'Deine Antwort wird als offizielle Teamnachricht markiert.' : 'Ergänze fehlende Informationen oder antworte auf eine Rückfrage.' }}</p></div>
                            </div>
                            <form method="POST" action="{{ route('help-center.ticket.reply.store', $ticket) }}" class="hp-ticket-form">
                                @csrf
                                <div class="hp-ticket-field">
                                    <textarea name="content" rows="7" maxlength="12000" placeholder="Nachricht schreiben …" required>{{ old('content') }}</textarea>
                                    <div class="hp-ticket-field__hint"><small>Bitte sachlich bleiben und keine Passwörter senden.</small><small data-ticket-counter>0 / 12.000</small></div>
                                    @error('content')<small class="hp-ticket-error">{{ $message }}</small>@enderror
                                </div>
                                <div class="hp-ticket-form__actions hp-ticket-form__actions--right">
                                    <button class="hp-ticket-button hp-ticket-button--primary" type="submit">Antwort senden</button>
                                </div>
                            </form>
                        </section>
                    @else
                        <div class="hp-ticket-closed-note">
                            <span>✓</span>
                            <div><strong>Dieses Ticket ist geschlossen.</strong><p>Öffne es erneut, falls du zu diesem Anliegen noch Unterstützung benötigst.</p></div>
                        </div>
                    @endif
                </section>

                <aside class="hp-ticket-sidebar">
                    <section class="hp-ticket-panel hp-ticket-info-card">
                        <h2>Ticketdetails</h2>
                        <dl>
                            <div><dt>Ticketnummer</dt><dd>#{{ $ticket->reference() }}</dd></div>
                            <div><dt>Status</dt><dd>@include('help-center.tickets.partials.status', ['status' => $ticket->status])</dd></div>
                            <div><dt>Kategorie</dt><dd>{{ $ticket->category?->name ?? 'Allgemein' }}</dd></div>
                            <div><dt>Erstellt von</dt><dd>{{ $ticket->user?->username ?? 'Unbekannt' }}</dd></div>
                            <div><dt>Zuständig</dt><dd>{{ $ticket->assignee?->username ?? 'Support-Team' }}</dd></div>
                            @if($isStaffView)<div><dt>Priorität</dt><dd><span class="hp-ticket-priority is-{{ $ticket->priority }}">{{ $ticket->priorityLabel() }}</span></dd></div>@endif
                        </dl>
                    </section>

                    @if($isStaffView)
                        <section class="hp-ticket-panel hp-ticket-management-card">
                            <span class="hp-ticket-management-card__label">Interne Verwaltung</span>
                            <h2>Status & Zuständigkeit</h2>
                            <form method="POST" action="{{ route('help-center.ticket.management.update', $ticket) }}" class="hp-ticket-form">
                                @csrf
                                @method('PATCH')
                                <div class="hp-ticket-field">
                                    <label for="status">Status</label>
                                    <select id="status" name="status">
                                        @foreach($statuses as $status => $label)
                                            <option value="{{ $status }}" @selected($ticket->status === $status)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="hp-ticket-field">
                                    <label for="priority">Priorität</label>
                                    <select id="priority" name="priority">
                                        @foreach($priorities as $priority => $label)
                                            <option value="{{ $priority }}" @selected($ticket->priority === $priority)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="hp-ticket-field">
                                    <label for="assigned_to">Zuständig</label>
                                    <select id="assigned_to" name="assigned_to">
                                        <option value="">Nicht zugewiesen</option>
                                        @foreach($staffMembers as $staff)
                                            <option value="{{ $staff->id }}" @selected((int) $ticket->assigned_to === (int) $staff->id)>{{ $staff->username }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button class="hp-ticket-button hp-ticket-button--primary hp-ticket-button--full" type="submit">Änderungen speichern</button>
                            </form>

                            @if(hasHousekeepingPermission('manage_moderation_cases'))
                                <form method="POST" action="{{ route('help-center.ticket.moderation-case.store', $ticket) }}" class="hp-ticket-form">
                                    @csrf
                                    <button class="hp-ticket-button hp-ticket-button--secondary hp-ticket-button--full" type="submit">
                                        Moderationsfall anlegen oder öffnen
                                    </button>
                                </form>
                            @endif
                        </section>
                    @endif

                    <section class="hp-ticket-panel hp-ticket-safety-card">
                        <span>!</span>
                        <div><h2>Sicher bleiben</h2><p>Das Team fragt niemals nach deinem Passwort. Teile sensible Kontodaten weder hier noch im Hotel.</p></div>
                    </section>
                </aside>
            </div>
        </div>
    </section>

    @push('scripts')
        <script src="{{ asset('assets/js/horizon-tickets.js') }}?v={{ config('hubbo-prime.asset_version', '38.5.5') }}"></script>
    @endpush
</x-app-layout>
