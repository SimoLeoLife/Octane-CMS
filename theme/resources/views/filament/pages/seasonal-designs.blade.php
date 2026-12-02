<x-filament-panels::page>
    @php
        $themes = (array) config('hubbo-prime.seasonal_designs.themes', []);
        $control = app(\App\Services\User\SeasonalDesignService::class)->controlState();
        $statusClass = match ($control['status']) {
            'manual_active', 'scheduled_active' => 'is-active',
            'scheduled_upcoming' => 'is-scheduled',
            'invalid_schedule', 'invalid_theme' => 'is-warning',
            default => '',
        };
        $statusPill = match ($control['status']) {
            'manual_active', 'scheduled_active' => 'Jetzt aktiv',
            'scheduled_upcoming' => 'Eingeplant',
            'scheduled_ended' => 'Beendet',
            'invalid_schedule', 'invalid_theme' => 'Bitte prüfen',
            default => 'Deaktiviert',
        };
    @endphp

    <style>
        .hp-season-admin{display:grid;gap:18px}.hp-season-admin__status,.hp-season-admin__panel{border:1px solid #dce3e8;border-radius:18px;background:#fff}.hp-season-admin__status{display:flex;align-items:center;justify-content:space-between;gap:24px;padding:18px 20px}.hp-season-admin__status-copy span,.hp-season-admin__status-copy strong,.hp-season-admin__status-copy small{display:block}.hp-season-admin__status-copy>span{font-size:11px;font-weight:900;text-transform:uppercase;letter-spacing:.08em;color:#7a8790}.hp-season-admin__status-copy strong{margin-top:4px;font-size:18px;color:#172027}.hp-season-admin__status-copy small{margin-top:4px;color:#687681;line-height:1.5}.hp-season-admin__status-actions{display:flex;align-items:center;gap:10px;flex:0 0 auto}.hp-season-admin__pill{padding:8px 12px;border-radius:999px;background:#eef2f4;color:#6e7980;font-size:11px;font-weight:900;text-transform:uppercase;white-space:nowrap}.hp-season-admin__pill.is-active{background:#e8f8dc;color:#3b7e17}.hp-season-admin__pill.is-scheduled{background:#e9f4ff;color:#236ba5}.hp-season-admin__pill.is-warning{background:#fff0dd;color:#a85a07}.hp-season-admin__quick{padding:9px 12px;border:1px solid #d7e0e5;border-radius:10px;background:#fff;color:#33414a;font-size:11px;font-weight:900;cursor:pointer}.hp-season-admin__quick:hover{border-color:#8bcf5c;color:#347b13}.hp-season-admin__panel{padding:20px}.hp-season-admin__panel h2{margin:0;color:#172027;font-size:17px}.hp-season-admin__panel>p{margin:5px 0 18px;color:#71808a;font-size:12px;line-height:1.55}.hp-season-admin__themes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.hp-season-admin button.hp-season-admin__theme{position:relative;min-height:246px;padding:0;border:1px solid #344039;border-radius:18px;overflow:hidden;background:#0b130f;text-align:left;cursor:pointer;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}.hp-season-admin button.hp-season-admin__theme:hover{transform:translateY(-2px);border-color:#78917f}.hp-season-admin button.hp-season-admin__theme.is-active{border-color:#69b832;box-shadow:0 0 0 3px rgba(105,184,50,.16)}.hp-season-admin__image{display:block;height:154px;background-position:center;background-size:cover}.hp-season-admin__theme-meta{display:grid!important;grid-template-columns:112px minmax(0,1fr);align-items:center;gap:16px;min-height:90px;padding:14px 16px!important;background:linear-gradient(180deg,#101b15,#0a120e);color:#fff!important}.hp-season-admin__theme-logo{display:grid;place-items:center;min-height:58px;border-radius:12px;background:rgba(255,255,255,.045)}.hp-season-admin__theme-logo img{width:98px;height:58px;object-fit:contain;image-rendering:auto}.hp-season-admin__theme-copy{display:block;min-width:0}.hp-season-admin button.hp-season-admin__theme .hp-season-admin__theme-name{display:block;color:#fff!important;font-size:15px!important;font-weight:900!important;line-height:1.2}.hp-season-admin button.hp-season-admin__theme .hp-season-admin__theme-description{display:block;margin-top:5px;color:#c2cec5!important;font-size:11px!important;font-weight:500!important;line-height:1.45}.hp-season-admin__check{position:absolute;right:12px;top:12px;display:grid;place-items:center;width:30px;height:30px;border-radius:999px;background:#fff;color:#152017;font-style:normal;font-weight:900;box-shadow:0 8px 20px rgba(0,0,0,.25);opacity:0}.hp-season-admin__theme.is-active .hp-season-admin__check{opacity:1}.hp-season-admin__modes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.hp-season-admin__mode{display:flex;align-items:flex-start;gap:13px;padding:15px;border:1px solid #dce3e8;border-radius:15px;background:#fff;text-align:left;cursor:pointer}.hp-season-admin__mode:hover{border-color:#aebbc2}.hp-season-admin__mode.is-active{border-color:#69b832;background:#f5fbef;box-shadow:0 0 0 2px rgba(105,184,50,.11)}.hp-season-admin__mode>i{display:grid;place-items:center;width:38px;height:38px;flex:0 0 auto;border-radius:12px;background:#edf2f4;color:#53636d;font-style:normal;font-size:17px}.hp-season-admin__mode.is-active>i{background:#e4f6d7;color:#468d1f}.hp-season-admin__mode strong,.hp-season-admin__mode small{display:block}.hp-season-admin__mode strong{color:#1e2a31;font-size:13px}.hp-season-admin__mode small{margin-top:4px;color:#74818a;font-size:11px;line-height:1.45}.hp-season-admin__control{margin-top:14px;padding:15px;border:1px solid #dce3e8;border-radius:15px;background:#fafcfc}.hp-season-admin__form{display:grid;grid-template-columns:1fr 1fr;gap:14px}.hp-season-admin__field{display:block}.hp-season-admin__field--wide{grid-column:1/-1}.hp-season-admin__field>span{display:block;margin-bottom:7px;color:#26333a;font-size:12px;font-weight:800}.hp-season-admin__field input,.hp-season-admin__field textarea{width:100%;border:1px solid #d7dfe4;border-radius:12px;background:#fff;padding:11px 13px;color:#172027;font-size:13px}.hp-season-admin__field textarea{min-height:110px;resize:vertical}.hp-season-admin__timezone{display:flex;align-items:center;gap:8px;grid-column:1/-1;margin:0;color:#72808a;font-size:11px}.hp-season-admin__timezone i{display:grid;place-items:center;width:24px;height:24px;border-radius:8px;background:#edf3f5;color:#4b5b64;font-style:normal}.hp-season-admin__toggle{display:flex;align-items:flex-start;justify-content:space-between;gap:18px}.hp-season-admin__toggle span,.hp-season-admin__toggle strong,.hp-season-admin__toggle small{display:block}.hp-season-admin__toggle strong{color:#253139;font-size:13px}.hp-season-admin__toggle small{margin-top:4px;color:#74818a;font-size:11px;line-height:1.5}.hp-season-admin__toggle input{width:20px;height:20px;accent-color:#68bd2d}.hp-season-admin__override-note{margin:12px 0 0;color:#7a8790;font-size:10px;line-height:1.45}.hp-season-admin__errors{padding:12px 14px;border:1px solid #efb9b9;border-radius:12px;background:#fff0f0;color:#9f2424;font-size:12px;font-weight:800}.hp-season-admin__actions{display:flex;align-items:center;justify-content:space-between;gap:14px}.hp-season-admin__actions small{color:#7c8991;font-size:10px}.hp-season-admin__save{padding:11px 17px;border:0;border-radius:11px;background:#68bd2d;color:#071004;font-size:12px;font-weight:900;cursor:pointer}.hp-season-admin button:disabled{cursor:wait;opacity:.65}.dark .hp-season-admin__status,.dark .hp-season-admin__panel{border-color:#26332c;background:#111915}.dark .hp-season-admin__status-copy strong,.dark .hp-season-admin__panel h2{color:#f4f8f5}.dark .hp-season-admin__quick{border-color:#334139;background:#152019;color:#d5dfd7}.dark .hp-season-admin__mode,.dark .hp-season-admin__control{border-color:#2d3932;background:#0d1511}.dark .hp-season-admin__mode.is-active{border-color:#69b832;background:#172513}.dark .hp-season-admin__mode strong,.dark .hp-season-admin__toggle strong,.dark .hp-season-admin__field>span{color:#eef4ef}.dark .hp-season-admin__mode>i,.dark .hp-season-admin__timezone i{background:#202b25;color:#cbd7ce}.dark .hp-season-admin__field input,.dark .hp-season-admin__field textarea{border-color:#2d3932;background:#0b110e;color:#fff;color-scheme:dark}.dark .hp-season-admin__pill{background:#202a24;color:#aeb9b1}.dark .hp-season-admin__pill.is-active{background:#1c3514;color:#aee77e}.dark .hp-season-admin__pill.is-scheduled{background:#142d3c;color:#9bd6ff}.dark .hp-season-admin__pill.is-warning{background:#3b2814;color:#ffc277}.dark .hp-season-admin__errors{border-color:#713737;background:#341818;color:#ffcaca}@media(max-width:980px){.hp-season-admin__themes{grid-template-columns:1fr}}@media(max-width:820px){.hp-season-admin__modes,.hp-season-admin__form{grid-template-columns:1fr}.hp-season-admin__field--wide,.hp-season-admin__timezone{grid-column:auto}.hp-season-admin__status,.hp-season-admin__actions{align-items:flex-start;flex-direction:column}.hp-season-admin__status-actions{width:100%;flex-wrap:wrap}}@media(max-width:560px){.hp-season-admin__theme-meta{grid-template-columns:86px minmax(0,1fr)}.hp-season-admin__theme-logo img{width:78px}.hp-season-admin__status-actions,.hp-season-admin__quick{width:100%}.hp-season-admin__pill{text-align:center}.hp-season-admin__quick{justify-content:center}}
    </style>
    <style>
        .hp-season-admin__theme-logo.is-emblem { width: 76px; min-height: 76px; border: 1px solid rgba(234,191,99,.22); border-radius: 18px; background: radial-gradient(circle at 50% 38%, rgba(31,200,195,.16), transparent 60%), #07151a; }
        .hp-season-admin__theme-logo.is-emblem img { width: 68px; height: 68px; object-fit: contain; }
        @media (max-width:560px) { .hp-season-admin__theme-logo.is-emblem { width:64px; min-height:64px; } .hp-season-admin__theme-logo.is-emblem img { width:58px; height:58px; } }
    </style>

    <form class="hp-season-admin" wire:submit.prevent="save">
        <section class="hp-season-admin__status">
            <div class="hp-season-admin__status-copy">
                <span>Aktueller Website-Status · {{ $control['timezone'] }}</span>
                <strong>{{ $control['status_label'] }}</strong>
                <small>{{ $control['status_description'] }}</small>
            </div>
            <div class="hp-season-admin__status-actions">
                <b class="hp-season-admin__pill {{ $statusClass }}">{{ $statusPill }}</b>
                @if($control['active'])
                    <button type="button" class="hp-season-admin__quick" wire:click="deactivateNow" wire:loading.attr="disabled">Jetzt deaktivieren</button>
                @else
                    <button type="button" class="hp-season-admin__quick" wire:click="activateNow" wire:loading.attr="disabled">Jetzt manuell aktivieren</button>
                @endif
            </div>
        </section>

        <section class="hp-season-admin__panel">
            <h2>Design auswählen</h2>
            <p>Ein Designwechsel erzeugt ein neues Angebot. Teilnehmer der Saisonautomatik wechseln beim Start direkt mit.</p>
            <div class="hp-season-admin__themes">
                @foreach($themes as $themeKey => $themeData)
                    <button type="button" wire:click="selectTheme('{{ $themeKey }}')" aria-pressed="{{ $theme === $themeKey ? 'true' : 'false' }}" class="hp-season-admin__theme {{ $theme === $themeKey ? 'is-active' : '' }}">
                        <span class="hp-season-admin__image" style="background-image:linear-gradient(180deg,transparent,rgba(0,0,0,.38)),url('{{ asset($themeData['background']) }}')"></span>
                        <span class="hp-season-admin__theme-meta">
                            <span class="hp-season-admin__theme-logo {{ isset($themeData['admin_logo']) ? 'is-emblem' : '' }}"><img src="{{ asset($themeData['admin_logo'] ?? $themeData['logo']) }}" alt="{{ $themeData['label'] }}-Logo"></span>
                            <span class="hp-season-admin__theme-copy"><strong class="hp-season-admin__theme-name">{{ $themeData['label'] }}</strong><small class="hp-season-admin__theme-description">{{ $themeData['description'] }}</small></span>
                        </span>
                        <i class="hp-season-admin__check">✓</i>
                    </button>
                @endforeach
            </div>
        </section>

        <section class="hp-season-admin__panel">
            <h2>Veröffentlichung steuern</h2>
            <p>Wähle eine direkte manuelle Schaltung oder einen automatischen Zeitraum. Der manuelle Schnellschalter oben übersteuert einen Zeitplan bewusst.</p>
            <div class="hp-season-admin__modes">
                <button type="button" wire:click="selectActivationMode('manual')" aria-pressed="{{ $activationMode === 'manual' ? 'true' : 'false' }}" class="hp-season-admin__mode {{ $activationMode === 'manual' ? 'is-active' : '' }}">
                    <i>●</i><span><strong>Manuell</strong><small>Du bestimmst selbst, ob das ausgewählte Design jetzt aktiv oder deaktiviert ist.</small></span>
                </button>
                <button type="button" wire:click="selectActivationMode('scheduled')" aria-pressed="{{ $activationMode === 'scheduled' ? 'true' : 'false' }}" class="hp-season-admin__mode {{ $activationMode === 'scheduled' ? 'is-active' : '' }}">
                    <i>◷</i><span><strong>Zeitgesteuert</strong><small>Das Design startet und endet automatisch minutengenau im festgelegten Zeitraum.</small></span>
                </button>
            </div>

            <div class="hp-season-admin__control">
                @if($activationMode === 'manual')
                    <label class="hp-season-admin__toggle">
                        <span><strong>Saisondesign jetzt veröffentlichen</strong><small>Ausgeschaltet verwenden alle Teilnehmer sofort wieder ihr unverändertes persönliches Default-Design.</small></span>
                        <input type="checkbox" wire:model.defer="enabled">
                    </label>
                @else
                    <div class="hp-season-admin__form">
                        <label class="hp-season-admin__field"><span>Automatischer Start</span><input type="datetime-local" wire:model.defer="startsAt"></label>
                        <label class="hp-season-admin__field"><span>Automatisches Ende</span><input type="datetime-local" wire:model.defer="endsAt"></label>
                        <p class="hp-season-admin__timezone"><i>◷</i>Alle Eingaben gelten in {{ $control['timezone'] }}. Sommer- und Winterzeit werden automatisch berücksichtigt.</p>
                    </div>
                @endif
            </div>
            <p class="hp-season-admin__override-note">Manuelle Aktivierung oder Deaktivierung wechselt in den manuellen Modus. Die eingetragenen Zeiten bleiben erhalten und können später wieder verwendet werden.</p>
        </section>

        <section class="hp-season-admin__panel">
            <h2>Angebot auf dem Dashboard</h2>
            <p>Die Nachricht erscheint erst während einer aktiven Saison und nur Nutzern, die das aktuelle Angebot noch nicht angenommen oder abgelehnt haben.</p>
            <div class="hp-season-admin__form">
                <label class="hp-season-admin__field hp-season-admin__field--wide"><span>Überschrift</span><input type="text" wire:model.defer="headline" maxlength="100"></label>
                <label class="hp-season-admin__field hp-season-admin__field--wide"><span>Beschreibung</span><textarea wire:model.defer="message" maxlength="320"></textarea></label>
            </div>
        </section>

        @if($errors->any())
            <div class="hp-season-admin__errors">{{ $errors->first() }}</div>
        @endif

        <div class="hp-season-admin__actions">
            <small>Veröffentlichungskennung: {{ $campaign }}</small>
            <button class="hp-season-admin__save" type="submit" wire:loading.attr="disabled">Saisondesign speichern</button>
        </div>
    </form>
</x-filament-panels::page>
