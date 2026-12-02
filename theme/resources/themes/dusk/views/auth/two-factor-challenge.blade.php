<x-app-layout>
    @push('title', 'Sicherheitsbestätigung – ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $useRecoveryCode = old('challenge_mode') === 'recovery';
        $challengedUsername = $challengedUser?->username ?? 'Bewohner';
        $challengedAvatar = $challengedUser
            ? setting('avatar_imager') . '/' . $challengedUser->look . '&direction=2&head_direction=2&gesture=sml&size=m'
            : asset('assets/images/dusk/ghost.png');
    @endphp

    <section class="hp-two-factor" aria-labelledby="hp-two-factor-title">
        <div class="hp-two-factor__backdrop" aria-hidden="true">
            <span class="hp-two-factor__glow hp-two-factor__glow--left"></span>
            <span class="hp-two-factor__glow hp-two-factor__glow--right"></span>
            <span class="hp-two-factor__grid"></span>
        </div>

        <div class="hp-container hp-two-factor__layout">
            <aside class="hp-two-factor__intro">
                <span class="hp-two-factor__kicker"><i></i> Geschützte Anmeldung</span>
                <h1>Fast geschafft.<br><strong>Ein Schritt fehlt.</strong></h1>
                <p>Dein Passwort wurde bestätigt. Gib jetzt den aktuellen Code aus deiner Authenticator-App ein, damit wir wissen, dass wirklich du dich anmeldest.</p>

                <div class="hp-two-factor__steps" aria-label="Anmeldestatus">
                    <div class="is-complete">
                        <span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7"/></svg></span>
                        <div><strong>Passwort bestätigt</strong><small>Der erste Sicherheitsschritt ist abgeschlossen.</small></div>
                    </div>
                    <div class="is-current">
                        <span aria-hidden="true">2</span>
                        <div><strong>Zweiten Faktor prüfen</strong><small>Authenticator- oder Wiederherstellungscode eingeben.</small></div>
                    </div>
                    <div>
                        <span aria-hidden="true">3</span>
                        <div><strong>Sicher angemeldet</strong><small>Danach wirst du automatisch weitergeleitet.</small></div>
                    </div>
                </div>

                <div class="hp-two-factor__privacy">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h2v11H5V10h2Zm2 0h6V7a3 3 0 0 0-6 0v3Zm3 3a2 2 0 0 0-1 3.7V18h2v-1.3A2 2 0 0 0 12 13Z"/></svg>
                    <span><strong>Dein Code bleibt vertraulich</strong><small>Habbo fragt niemals per Nachricht, Discord oder E-Mail danach.</small></span>
                </div>
            </aside>

            <div class="hp-two-factor__card">
                <span class="hp-two-factor__card-glow" aria-hidden="true"></span>

                <header class="hp-two-factor__card-head">
                    <span class="hp-two-factor__shield" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2 20 5v6c0 5.2-3.2 9.2-8 11-4.8-1.8-8-5.8-8-11V5l8-3Zm0 5a3 3 0 0 0-3 3v1H8v6h8v-6h-1v-1a3 3 0 0 0-3-3Zm0 2a1 1 0 0 1 1 1v1h-2v-1a1 1 0 0 1 1-1Z"/></svg>
                    </span>
                    <div><small>Sicherheitsprüfung</small><h2 id="hp-two-factor-title">Anmeldung bestätigen</h2></div>
                </header>

                <div class="hp-two-factor__resident">
                    <span><img src="{{ $challengedAvatar }}" alt="Avatar von {{ $challengedUsername }}"></span>
                    <div><small>Du meldest dich an als</small><strong>{{ $challengedUsername }}</strong></div>
                    <b>2FA aktiv</b>
                </div>

                @if (session('error') || $errors->any())
                    <div class="hp-two-factor__error" role="alert">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3Zm-1 6h2v6h-2V9Zm0 8h2v2h-2v-2Z"/></svg>
                        <span><strong>Bestätigung fehlgeschlagen</strong><small>{{ session('error') ?: $errors->first() }}</small></span>
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.login') }}" class="hp-two-factor__form" data-hp-two-factor-form>
                    @csrf

                    <input class="hp-two-factor__mode-input" type="radio" name="challenge_mode" value="code" id="hp-two-factor-mode-code" {{ $useRecoveryCode ? '' : 'checked' }}>
                    <input class="hp-two-factor__mode-input" type="radio" name="challenge_mode" value="recovery" id="hp-two-factor-mode-recovery" {{ $useRecoveryCode ? 'checked' : '' }}>

                    <div class="hp-two-factor__mode-tabs" role="tablist" aria-label="Bestätigungsmethode">
                        <label for="hp-two-factor-mode-code" role="tab">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm3 15h4v-2h-4v2Z"/></svg>
                            Authenticator
                        </label>
                        <label for="hp-two-factor-mode-recovery" role="tab">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4a6 6 0 1 0 5.7 8H22v-2h-7.2A6 6 0 0 0 14 4Zm0 2a4 4 0 1 1 0 8 4 4 0 0 1 0-8Zm-8 9-4 4 3 3 4-4-3-3Z"/></svg>
                            Wiederherstellung
                        </label>
                    </div>

                    <div class="hp-two-factor__panels">
                        <div class="hp-two-factor__panel hp-two-factor__panel--code" role="tabpanel">
                            <label for="code">Sechsstelliger Code</label>
                            <div class="hp-two-factor__code-control">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4V5Zm3 4v2h2V9H7Zm4 0v2h2V9h-2Zm4 0v2h2V9h-2Zm-8 4v2h2v-2H7Zm4 0v2h2v-2h-2Zm4 0v2h2v-2h-2Z"/></svg>
                                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000 000" aria-describedby="hp-two-factor-code-help" data-hp-two-factor-code {{ $useRecoveryCode ? '' : 'autofocus' }}>
                            </div>
                            <p id="hp-two-factor-code-help">Der Code besteht aus sechs Ziffern und erneuert sich etwa alle 30 Sekunden.</p>
                        </div>

                        <div class="hp-two-factor__panel hp-two-factor__panel--recovery" role="tabpanel">
                            <label for="recovery_code">Wiederherstellungscode</label>
                            <div class="hp-two-factor__recovery-control">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3a6 6 0 0 0-5.7 8H2v4h3v3h3v3h4l3.3-3.3A6 6 0 1 0 15 3Zm0 2a4 4 0 1 1 0 8 4 4 0 0 1 0-8Z"/></svg>
                                <input id="recovery_code" name="recovery_code" type="text" autocomplete="one-time-code" spellcheck="false" placeholder="Deinen gespeicherten Code eingeben" data-hp-two-factor-recovery {{ $useRecoveryCode ? 'autofocus' : '' }}>
                            </div>
                            <p>Jeder Wiederherstellungscode kann nur einmal verwendet werden.</p>
                        </div>
                    </div>

                    <button type="submit" class="hp-two-factor__submit" data-hp-two-factor-submit>
                        <span data-hp-two-factor-submit-label>Sicher anmelden</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13.5 5 7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.7l-4.6-4.6L13.5 5Z"/></svg>
                    </button>

                    <div class="hp-two-factor__form-footer">
                        <a href="{{ url('/') }}">Anmeldung abbrechen</a>
                        <span><i></i> Verschlüsselte Verbindung</span>
                    </div>
                </form>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            (() => {
                const form = document.querySelector('[data-hp-two-factor-form]');
                if (!form) return;

                const code = form.querySelector('[data-hp-two-factor-code]');
                const recovery = form.querySelector('[data-hp-two-factor-recovery]');
                const modeInputs = form.querySelectorAll('.hp-two-factor__mode-input');
                const submit = form.querySelector('[data-hp-two-factor-submit]');
                const submitLabel = form.querySelector('[data-hp-two-factor-submit-label]');

                code?.addEventListener('input', () => {
                    const digits = code.value.replace(/\D/g, '').slice(0, 6);
                    code.value = digits.length > 3 ? `${digits.slice(0, 3)} ${digits.slice(3)}` : digits;
                });

                modeInputs.forEach((input) => input.addEventListener('change', () => {
                    if (!input.checked) return;
                    window.setTimeout(() => (input.value === 'recovery' ? recovery : code)?.focus(), 30);
                }));

                form.addEventListener('submit', () => {
                    if (code) code.value = code.value.replace(/\D/g, '');
                    submit.disabled = true;
                    submit.classList.add('is-loading');
                    submitLabel.textContent = 'Wird sicher geprüft …';
                });

                window.addEventListener('pageshow', () => {
                    submit.disabled = false;
                    submit.classList.remove('is-loading');
                    submitLabel.textContent = 'Sicher anmelden';
                });
            })();
        </script>
    @endpush
</x-app-layout>
