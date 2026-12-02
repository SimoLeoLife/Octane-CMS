<x-app-layout>
    @push('title', 'Support-Ticket erstellen - ' . setting('hotel_name', 'Habbo Hotel'))

    <section class="hp-ticket-page">
        <div class="hp-ticket-page__glow" aria-hidden="true"></div>
        <div class="hp-container hp-ticket-shell">
            @include('help-center.tickets.partials.navigation')

            <header class="hp-ticket-hero hp-ticket-hero--compact">
                <div>
                    <span class="hp-ticket-kicker"><i></i> Direkter Kontakt zum Team</span>
                    <h1>Ticket erstellen</h1>
                    <p>Beschreibe dein Anliegen möglichst genau. Je vollständiger deine Angaben sind, desto schneller können wir helfen.</p>
                </div>
            </header>

            <div class="hp-ticket-create-grid">
                <section class="hp-ticket-panel hp-ticket-form-panel">
                    <form method="POST" action="{{ route('help-center.ticket.store') }}" class="hp-ticket-form">
                        @csrf

                        <div class="hp-ticket-field">
                            <label for="category_id">Kategorie <b>*</b></label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Bitte auswählen</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<small class="hp-ticket-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="hp-ticket-field">
                            <label for="title">Kurzer Titel <b>*</b></label>
                            <input id="title" name="title" type="text" maxlength="120" value="{{ old('title') }}" placeholder="Zum Beispiel: Taler nach Kauf nicht erhalten" required>
                            <small>8 bis 120 Zeichen – bitte keine persönlichen Daten in den Titel schreiben.</small>
                            @error('title')<small class="hp-ticket-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="hp-ticket-field">
                            <label for="content">Beschreibung <b>*</b></label>
                            <textarea id="content" name="content" rows="10" maxlength="12000" placeholder="Was ist passiert? Wann ist es passiert? Welche Schritte hast du bereits versucht?" required>{{ old('content') }}</textarea>
                            <div class="hp-ticket-field__hint">
                                <small>Mindestens 20 Zeichen. Passwörter oder andere sensible Daten niemals mitsenden.</small>
                                <small data-ticket-counter>0 / 12.000</small>
                            </div>
                            @error('content')<small class="hp-ticket-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="hp-ticket-notice">
                            <strong>Vor dem Absenden</strong>
                            <p>Prüfe deine Angaben. Der ursprüngliche Tickettext kann danach nicht mehr verändert oder gelöscht werden.</p>
                        </div>

                        <div class="hp-ticket-form__actions">
                            <a class="hp-ticket-button hp-ticket-button--secondary" href="{{ route('help-center.ticket.index') }}">Abbrechen</a>
                            <button class="hp-ticket-button hp-ticket-button--primary" type="submit">Ticket verbindlich absenden</button>
                        </div>
                    </form>
                </section>

                <aside class="hp-ticket-sidebar">
                    <section class="hp-ticket-panel hp-ticket-guide">
                        <span class="hp-ticket-guide__icon">✓</span>
                        <h2>So erhalten wir alle wichtigen Angaben</h2>
                        <ol>
                            <li><b>Problem beschreiben</b><span>Was genau funktioniert nicht?</span></li>
                            <li><b>Zeitpunkt nennen</b><span>Wann ist das Problem aufgetreten?</span></li>
                            <li><b>Belege sichern</b><span>Screenshots kannst du nach Aufforderung bereitstellen.</span></li>
                            <li><b>Geduldig bleiben</b><span>Mehrere Tickets zum selben Fall verzögern die Bearbeitung.</span></li>
                        </ol>
                    </section>

                    @if($recentTickets->isNotEmpty())
                        <section class="hp-ticket-panel hp-ticket-recent">
                            <h2>Deine letzten Tickets</h2>
                            @foreach($recentTickets as $ticket)
                                <a href="{{ route('help-center.ticket.show', $ticket) }}">
                                    <span><strong>{{ \Illuminate\Support\Str::limit($ticket->title, 38) }}</strong><small>#{{ $ticket->reference() }} · {{ $ticket->category?->name }}</small></span>
                                    @include('help-center.tickets.partials.status', ['status' => $ticket->status])
                                </a>
                            @endforeach
                        </section>
                    @endif
                </aside>
            </div>
        </div>
    </section>

    @push('scripts')
        <script src="{{ asset('assets/js/horizon-tickets.js') }}?v={{ config('hubbo-prime.asset_version', '38.5.5') }}"></script>
    @endpush
</x-app-layout>
