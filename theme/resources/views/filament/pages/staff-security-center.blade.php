<x-filament-panels::page>
    <div class="hp-staff-security">
        <section class="hp-staff-security__hero">
            <div>
                <span class="hp-staff-security__kicker"><i></i> HABBO PRIME SICHERHEIT</span>
                <h2>Staff-Zugänge unter Kontrolle</h2>
                <p>
                    Authenticator-Status, aktive Website-Sitzungen und Wiederherstellungen an einer Stelle.
                    Reset-Aktionen sind ausschließlich für den fest gebundenen Sicherheitsinhaber Damue verfügbar.
                </p>
            </div>
            <aside>
                <span>Sicherheitsinhaber</span>
                <strong>{{ auth()->user()->username }}</strong>
                <small>über Benutzer-ID {{ auth()->id() }} gebunden</small>
            </aside>
        </section>

        <section class="hp-staff-security__stats" aria-label="Staff-Sicherheitsstatus">
            <article class="is-neutral"><span>Staff-Accounts</span><strong>{{ $this->securitySummary['staff'] }}</strong><small>mit Housekeeping-Zugang</small></article>
            <article class="is-success"><span>2FA geschützt</span><strong>{{ $this->securitySummary['protected'] }}</strong><small>Authenticator bestätigt</small></article>
            <article class="{{ $this->securitySummary['unprotected'] > 0 ? 'is-danger' : 'is-success' }}"><span>Einrichtung offen</span><strong>{{ $this->securitySummary['unprotected'] }}</strong><small>Housekeeping bleibt gesperrt</small></article>
            <article class="{{ $this->securitySummary['pending'] > 0 ? 'is-warning' : 'is-neutral' }}"><span>Offene Resets</span><strong>{{ $this->securitySummary['pending'] }}</strong><small>Neueinrichtung ausstehend</small></article>
        </section>

        <section class="hp-staff-security__notice">
            <x-filament::icon icon="heroicon-o-shield-exclamation" />
            <div>
                <strong>Jeder Reset ist eine sicherheitskritische Aktion</strong>
                <p>Damues aktuelles Passwort und Authenticator-Code werden erneut geprüft. Danach werden alte Codes widerrufen, alle Sitzungen beendet und der Vorgang dauerhaft protokolliert.</p>
            </div>
        </section>

        <section class="hp-staff-security__panel">
            <header>
                <div><span>MITARBEITER</span><h2>Housekeeping-Zugänge</h2><p>Suche nach Benutzername oder E-Mail-Adresse.</p></div>
                <label class="hp-staff-security__search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" />
                    <span class="sr-only">Staff durchsuchen</span>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Staff durchsuchen …" autocomplete="off">
                </label>
            </header>

            <div class="hp-staff-security__list">
                @forelse($this->staffAccounts as $staff)
                    @php
                        $protected = app(\App\Services\Security\StaffSecurityService::class)->hasActiveTwoFactor($staff);
                        $isOwner = (bool) $staff->is_security_owner;
                    @endphp
                    <article wire:key="staff-security-{{ $staff->id }}" class="{{ $protected ? 'is-protected' : 'is-unprotected' }}">
                        <img src="{{ \App\Support\Hubbo\HubboAvatar::head($staff->look) }}" alt="Avatar von {{ $staff->username }}">
                        <div class="hp-staff-security__identity">
                            <span><strong>{{ $staff->username }}</strong>@if($isOwner)<b>Inhaber</b>@endif</span>
                            <small>Rang {{ $staff->rank }} · {{ filled($staff->mail) ? $staff->mail : 'Keine E-Mail hinterlegt' }}</small>
                        </div>
                        <div class="hp-staff-security__state">
                            <span class="{{ $protected ? 'is-active' : 'is-missing' }}">{{ $protected ? '2FA aktiv' : 'Einrichtung offen' }}</span>
                            <small>{{ $staff->active_sessions_count }} {{ $staff->active_sessions_count === 1 ? 'aktive Sitzung' : 'aktive Sitzungen' }}</small>
                        </div>
                        @if((int) $staff->id === (int) auth()->id())
                            <span class="hp-staff-security__self">Eigener Schutz</span>
                        @else
                            <button type="button" wire:click="selectStaff({{ $staff->id }})">
                                <x-filament::icon icon="heroicon-o-arrow-path" />
                                2FA zurücksetzen
                            </button>
                        @endif
                    </article>
                @empty
                    <div class="hp-staff-security__empty">
                        <x-filament::icon icon="heroicon-o-user-group" />
                        <strong>Keine passenden Staff-Accounts</strong>
                        <span>Ändere den Suchbegriff und versuche es erneut.</span>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="hp-staff-security__panel hp-staff-security__audit">
            <header><div><span>AUDITPROTOKOLL</span><h2>Letzte Sicherheitsaktionen</h2><p>Reset, Linkaufruf und abgeschlossene Neueinrichtung bleiben nachvollziehbar.</p></div></header>
            <div class="hp-staff-security__audit-list">
                @forelse($this->auditEvents as $event)
                    @php
                        $auditTone = str_contains($event->action, 'failed') || str_contains($event->action, 'denied')
                            ? 'is-danger'
                            : (str_contains($event->action, 'reset') ? 'is-warning' : 'is-success');
                    @endphp
                    <article wire:key="staff-audit-{{ $event->id }}">
                        <i class="{{ $auditTone }}"></i>
                        <div>
                            <strong>{{ match($event->action) {
                                'staff_two_factor_reset' => 'Staff-2FA zurückgesetzt',
                                'staff_two_factor_recovery_opened' => 'Wiederherstellungslink geöffnet',
                                'staff_two_factor_reconfigured' => 'Neue 2FA eingerichtet',
                                'staff_two_factor_enabled' => 'Staff-2FA eingerichtet',
                                'staff_two_factor_reset_denied' => '2FA-Reset abgewiesen',
                                'staff_two_factor_recovery_mail_sent' => 'Wiederherstellungs-E-Mail versendet',
                                'staff_two_factor_recovery_mail_failed' => 'Wiederherstellungs-E-Mail fehlgeschlagen',
                                'staff_login_succeeded' => 'Housekeeping-Anmeldung erfolgreich',
                                'staff_login_failed' => 'Housekeeping-Anmeldung abgewiesen',
                                default => $event->action,
                            } }}</strong>
                            <span>
                                {{ $event->actor?->username ?? 'Server-Konsole' }}
                                @if($event->target) → {{ $event->target->username }} @endif
                            </span>
                            @if(filled($event->reason))<p>{{ $event->reason }}</p>@endif
                        </div>
                        <time datetime="{{ $event->created_at?->toIso8601String() }}">{{ $event->created_at?->timezone(config('app.timezone'))->format('d.m.Y, H:i') }}</time>
                    </article>
                @empty
                    <div class="hp-staff-security__empty is-compact"><strong>Noch keine Sicherheitsaktionen</strong><span>Der erste protokollierte Vorgang erscheint automatisch hier.</span></div>
                @endforelse
            </div>
        </section>

        @if($this->selectedStaff)
            <div class="hp-staff-security__modal" role="dialog" aria-modal="true" aria-labelledby="staff-reset-title" wire:click.self="closeReset">
                <form wire:submit="resetSelectedStaffTwoFactor" class="hp-staff-security__dialog">
                    <header>
                        <span><x-filament::icon icon="heroicon-o-shield-exclamation" /></span>
                        <div><small>SICHERHEITSBESTÄTIGUNG</small><h2 id="staff-reset-title">2FA von {{ $this->selectedStaff->username }} zurücksetzen?</h2></div>
                        <button type="button" wire:click="closeReset" aria-label="Dialog schließen">×</button>
                    </header>

                    <p>Die bisherige Authenticator-Verbindung und alle Wiederherstellungscodes werden sofort ungültig. Außerdem werden sämtliche Website-Sitzungen beendet.</p>

                    @error('selectedStaffId')<div class="hp-staff-security__error">{{ $message }}</div>@enderror
                    @error('security')<div class="hp-staff-security__error">{{ $message }}</div>@enderror

                    <label>
                        <span>Reset-Grund</span>
                        <textarea wire:model="resetReason" rows="3" maxlength="1000" placeholder="Beispiel: Diensthandy verloren; Identität persönlich bestätigt." required></textarea>
                        @error('resetReason')<small class="is-error">{{ $message }}</small>@enderror
                    </label>

                    <label>
                        <span>Damues aktuelles Passwort</span>
                        <input type="password" wire:model="ownerPassword" autocomplete="current-password" required>
                        @error('ownerPassword')<small class="is-error">{{ $message }}</small>@enderror
                    </label>

                    <label>
                        <span>Damues aktueller Authenticator-Code</span>
                        <input type="text" wire:model="ownerTwoFactorCode" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                        @error('ownerTwoFactorCode')<small class="is-error">{{ $message }}</small>@enderror
                    </label>

                    <div class="hp-staff-security__dialog-actions">
                        <button type="button" wire:click="closeReset" class="is-secondary">Abbrechen</button>
                        <button type="submit" class="is-danger" wire:loading.attr="disabled" wire:target="resetSelectedStaffTwoFactor">
                            <span wire:loading.remove wire:target="resetSelectedStaffTwoFactor">Sicher zurücksetzen</span>
                            <span wire:loading wire:target="resetSelectedStaffTwoFactor">Wird geprüft …</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-filament-panels::page>
