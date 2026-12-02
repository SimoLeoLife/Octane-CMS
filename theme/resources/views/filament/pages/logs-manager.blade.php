<x-filament-panels::page>
    <section class="hp-hk-log-console">
        <header class="hp-hk-log-toolbar">
            <div class="hp-hk-log-toolbar__search">
                <span class="hp-hk-resource-card__eyebrow">Systemdiagnose</span>
                <h2>Laravel-Protokolle</h2>
                <p>Durchsuche Einträge, öffne technische Details und lade die ausgewählte Protokolldatei herunter.</p>
                <div>{{ $this->search }}</div>
            </div>

            <div class="hp-hk-log-toolbar__actions">
                @if(config('filament-log-manager.allow_download'))
                    <x-filament::button
                        wire:click="download"
                        :disabled="is_null($this->logFile)"
                        type="button"
                        color="gray"
                        icon="heroicon-o-arrow-down-tray"
                    >
                        Herunterladen
                    </x-filament::button>
                @endif

                @if(config('filament-log-manager.allow_delete'))
                    <x-filament::button
                        x-on:click="window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'filament-log-manager-delete-log-file-modal' } }));"
                        :disabled="is_null($this->logFile)"
                        type="button"
                        color="danger"
                        icon="heroicon-o-trash"
                    >
                        Protokoll löschen
                    </x-filament::button>
                @endif
            </div>
        </header>

        <div x-data="{ openEntry: null }" class="hp-hk-log-list">
            @forelse($this->getLogs() as $key => $log)
                @php
                    $levelSource = strtolower((string) ($log['level'] ?? $log['level_class'] ?? 'info'));
                    $tone = str_contains($levelSource, 'emergency')
                        || str_contains($levelSource, 'alert')
                        || str_contains($levelSource, 'critical')
                        || str_contains($levelSource, 'error')
                        || str_contains($levelSource, 'red')
                            ? 'danger'
                            : (str_contains($levelSource, 'warning')
                                || str_contains($levelSource, 'yellow')
                                || str_contains($levelSource, 'orange')
                                    ? 'warning'
                                    : (str_contains($levelSource, 'debug')
                                        || str_contains($levelSource, 'gray')
                                            ? 'neutral'
                                            : 'info'));
                    $entryKey = is_numeric($key) ? (int) $key : (string) $key;
                @endphp

                <article class="hp-hk-log-entry is-{{ $tone }}">
                    <button
                        type="button"
                        class="hp-hk-log-entry__trigger"
                        x-on:click="openEntry = openEntry === @js($entryKey) ? null : @js($entryKey)"
                        x-bind:aria-expanded="openEntry === @js($entryKey) ? 'true' : 'false'"
                    >
                        <span class="hp-hk-log-entry__state" aria-hidden="true"></span>
                        <span class="hp-hk-log-entry__copy">
                            <small>{{ strtoupper((string) ($log['level'] ?? $tone)) }}</small>
                            <strong>{{ Str::limit(trim((string) $log['text']), 150) }}</strong>
                            <em>{{ $log['date'] }}</em>
                        </span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="hp-hk-log-entry__chevron" />
                    </button>

                    <div
                        class="hp-hk-log-entry__details"
                        x-cloak
                        x-show="openEntry === @js($entryKey)"
                        x-transition.opacity.duration.150ms
                    >
                        <p>{{ $log['text'] }}</p>

                        @if(! empty($log['stack']))
                            <div class="hp-hk-log-stack">
                                <header>
                                    <strong>Stacktrace</strong>
                                    <span>Technische Fehlerkette</span>
                                </header>
                                <pre><code>{{ trim($log['stack']) }}</code></pre>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="hp-hk-log-empty">
                    <x-filament::icon icon="heroicon-o-document-check" />
                    <strong>Keine Protokolleinträge gefunden</strong>
                    <span>Für die gewählte Datei und Suche liegen derzeit keine Einträge vor.</span>
                </div>
            @endforelse
        </div>
    </section>

    <x-filament::modal id="filament-log-manager-delete-log-file-modal">
        <x-slot name="heading">
            Protokolldatei löschen
        </x-slot>
        <x-slot name="description">
            Die ausgewählte Protokolldatei wird dauerhaft entfernt. Dieser Vorgang kann nicht rückgängig gemacht werden.
        </x-slot>
        <x-slot name="footerActions">
            <x-filament::button
                type="button"
                x-on:click="isOpen = false"
                color="gray"
            >
                Abbrechen
            </x-filament::button>
            <x-filament::button
                wire:click="delete"
                x-on:click="isOpen = false"
                type="button"
                color="danger"
            >
                Endgültig löschen
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>
