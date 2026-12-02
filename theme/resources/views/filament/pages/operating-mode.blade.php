<x-filament-panels::page>
    <style>
        .hp-mode-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.hp-mode-card{padding:18px;border:1px solid #dce3e8;border-radius:16px;background:#fff;text-align:left;transition:.18s ease}.dark .hp-mode-card{border-color:#26332c;background:#111915}.hp-mode-card:hover{transform:translateY(-2px);border-color:#82c94a}.hp-mode-card.is-active{border-color:#68bd2d;box-shadow:0 0 0 3px rgba(104,189,45,.12);background:#f7fff2}.dark .hp-mode-card.is-active{background:#142011}.hp-mode-card strong,.hp-mode-card span{display:block}.hp-mode-card strong{font-size:15px}.hp-mode-card span{margin-top:6px;color:#73808a;font-size:12px;line-height:1.5}.hp-mode-form{display:grid;grid-template-columns:1.15fr .85fr;gap:18px;margin-top:18px}.hp-mode-panel{padding:20px;border:1px solid #dce3e8;border-radius:18px;background:#fff}.dark .hp-mode-panel{border-color:#26332c;background:#111915}.hp-mode-panel h3{margin:0;font-size:16px}.hp-mode-panel>p{margin:5px 0 18px;color:#73808a;font-size:12px}.hp-mode-field{display:block;margin-bottom:14px}.hp-mode-field>span{display:block;margin-bottom:6px;font-size:12px;font-weight:700}.hp-mode-field input,.hp-mode-field textarea{width:100%;border:1px solid #d7dfe4;border-radius:11px;background:#fff;padding:10px 12px;font-size:13px}.dark .hp-mode-field input,.dark .hp-mode-field textarea{border-color:#2d3932;background:#0b110e;color:#fff}.hp-mode-field textarea{min-height:116px;resize:vertical}.hp-mode-toggle{display:flex;align-items:flex-start;gap:10px;padding:12px 0;border-bottom:1px solid #edf0f2}.dark .hp-mode-toggle{border-color:#253028}.hp-mode-toggle:last-child{border-bottom:0}.hp-mode-toggle input{margin-top:3px;accent-color:#68bd2d}.hp-mode-toggle strong,.hp-mode-toggle span{display:block}.hp-mode-toggle strong{font-size:12px}.hp-mode-toggle span{margin-top:3px;color:#7b8790;font-size:11px;line-height:1.45}.hp-mode-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:18px}.hp-mode-preview{font-size:12px;font-weight:700;color:#4d9e1d}.hp-mode-save{padding:11px 17px;border:0;border-radius:11px;background:#68bd2d;color:#071004;font-size:12px;font-weight:900;cursor:pointer}.hp-mode-errors{margin-top:12px;padding:12px;border:1px solid #efb7b7;border-radius:11px;background:#fff2f2;color:#a12626;font-size:12px}@media(max-width:900px){.hp-mode-grid,.hp-mode-form{grid-template-columns:1fr}}
    </style>

    <form wire:submit.prevent="save">
        <div class="hp-mode-grid">
            <button type="button" wire:click="$set('mode', 'live')" class="hp-mode-card {{ $mode === 'live' ? 'is-active' : '' }}">
                <strong>Live</strong>
                <span>Die reguläre öffentliche Website und der normale Hotelbetrieb sind vollständig erreichbar.</span>
            </button>
            <button type="button" wire:click="$set('mode', 'launch')" class="hp-mode-card {{ $mode === 'launch' ? 'is-active' : '' }}">
                <strong>Eröffnung / Entwicklung</strong>
                <span>Habbo wird erstmals präsentiert. Gäste sehen die Gründungsseite, Beta-Nutzer erhalten Zugang.</span>
            </button>
            <button type="button" wire:click="$set('mode', 'maintenance')" class="hp-mode-card {{ $mode === 'maintenance' ? 'is-active' : '' }}">
                <strong>Wartung</strong>
                <span>Ein bereits bestehendes Hotel ist vorübergehend nicht erreichbar. Nur berechtigte Mitarbeiter gelangen hinein.</span>
            </button>
        </div>

        <div class="hp-mode-form">
            <section class="hp-mode-panel">
                <h3>Gründungsseite</h3>
                <p>Diese Inhalte werden nur im Modus „Eröffnung / Entwicklung“ verwendet.</p>

                <label class="hp-mode-field">
                    <span>Hauptüberschrift</span>
                    <input type="text" wire:model.defer="headline">
                </label>

                <label class="hp-mode-field">
                    <span>Grüne Hervorhebung</span>
                    <input type="text" wire:model.defer="headlineHighlight">
                </label>

                <label class="hp-mode-field">
                    <span>Beschreibung</span>
                    <textarea wire:model.defer="description"></textarea>
                </label>

                <label class="hp-mode-field">
                    <span>Discord-Link</span>
                    <input type="url" wire:model.defer="discordUrl" placeholder="https://discord.gg/hubbo">
                </label>

                <label class="hp-mode-field">
                    <span>Geplante Eröffnung (optional)</span>
                    <input type="date" wire:model.defer="plannedOpening">
                </label>
            </section>

            <section class="hp-mode-panel">
                <h3>Zugänge & sichtbare Bereiche</h3>
                <p>Staff- und Beta-Zugänge bleiben technisch und optisch voneinander getrennt.</p>

                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="betaLoginEnabled">
                    <span><strong>Beta-Login anzeigen</strong><span>Freigeschaltete Beta-Nutzer können sich mit ihrem normalen Account anmelden.</span></span>
                </label>
                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="betaRegistrationEnabled">
                    <span><strong>Beta-Registrierung erlauben</strong><span>Neue Accounts können ausschließlich mit einem freien Beta-Code erstellt werden.</span></span>
                </label>
                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="betaHotelEnabled">
                    <span><strong>Hotel-Client für Beta öffnen</strong><span>Ohne Freigabe gelangen Beta-Nutzer nur in Website und Dashboard.</span></span>
                </label>
                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="staffLoginEnabled">
                    <span><strong>Staff-Zugang anzeigen</strong><span>Zeigt einen getrennten, zurückhaltenden Mitarbeiterzugang.</span></span>
                </label>
                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="showProgress">
                    <span><strong>Entwicklungsroadmap anzeigen</strong><span>Verwendet die öffentlich sichtbaren Wartungs-/Entwicklungsaufgaben.</span></span>
                </label>
                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="showGallery">
                    <span><strong>Galerie anzeigen</strong><span>Zeigt vorhandene Hotelbilder als erste Einblicke.</span></span>
                </label>
                <label class="hp-mode-toggle">
                    <input type="checkbox" wire:model.defer="recruitmentEnabled">
                    <span><strong>Karriereportal öffnen</strong><span>Zeigt offene Bewerbungsstellen in einem eigenständigen Gründungsdesign. Bewerber erhalten keinen Zugriff auf die fertige Website.</span></span>
                </label>
            </section>
        </div>

        @if($errors->any())
            <div class="hp-mode-errors">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="hp-mode-actions">
            <a class="hp-mode-preview" href="{{ route('launch.show', ['preview' => 1]) }}" target="_blank" rel="noopener noreferrer">Gründungsseite in neuem Tab öffnen →</a>
            <button class="hp-mode-save" type="submit">Betriebsmodus speichern</button>
        </div>
    </form>
</x-filament-panels::page>
