<x-filament-panels::page>
    <div
        class="hp-hk-dashboard"
        wire:poll.60s
    >
        <section class="hp-hk-hero">
            <div class="hp-hk-hero__copy">
                <span class="hp-hk-kicker">
                    <i></i>
                    HABBO PRIME HOUSEKEEPING
                </span>

                <h1>
                    Alles Wichtige.
                    <em>Eine Zentrale.</em>
                </h1>

                <p>
                    Willkommen zurück, {{ $operator['username'] }}.
                    Prüfe offene Aufgaben, arbeite direkt in wichtigen
                    Bereichen weiter und behalte Website, Community und
                    Belohnungssysteme im Blick.
                </p>

                <div class="hp-hk-hero__actions">
                    <button
                        type="button"
                        wire:click="$refresh"
                        class="hp-hk-button is-primary"
                    >
                        Übersicht aktualisieren
                    </button>

                    @if(filled($websiteUrl))
                        <a
                            class="hp-hk-button"
                            href="{{ $websiteUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Website öffnen ↗
                        </a>
                    @endif
                </div>
            </div>

            <aside class="hp-hk-release">
                <span class="hp-hk-release__label">
                    AKTUELLER PROJEKTSTAND
                </span>
                <strong>{{ $release['version'] }}</strong>
                <h2>{{ $release['codename'] }}</h2>
                <div>
                    <span class="is-{{ $release['status'] }}">
                        {{ $release['status_label'] }}
                    </span>
                    <small>Stand {{ $updatedAt }}</small>
                </div>

                <footer>
                    <span>
                        <i class="{{ $operator['online'] ? 'is-online' : '' }}"></i>
                        {{ $operator['username'] }}
                    </span>
                    <small>{{ $operator['role'] }}</small>
                </footer>
            </aside>
        </section>

        <section class="hp-hk-stats" aria-label="Wichtige Kennzahlen">
            @foreach($stats as $stat)
                <article class="is-{{ $stat['tone'] }}">
                    <span class="hp-hk-stat__symbol">
                        <x-filament::icon :icon="$stat['icon']" />
                    </span>
                    <div>
                        <small>{{ $stat['label'] }}</small>
                        <strong>{{ $stat['value'] }}</strong>
                        <p>{{ $stat['description'] }}</p>
                    </div>
                </article>
            @endforeach
        </section>

        <div class="hp-hk-command-grid">
            <div class="hp-hk-command-column">
                <section class="hp-hk-panel hp-hk-attention">
                    <header class="hp-hk-panel__head">
                        <span>
                            <small>PRIORITÄTEN</small>
                            <h2>Aufmerksamkeit erforderlich</h2>
                            <p>
                                Nur Vorgänge mit echtem Handlungsbedarf
                                werden hier zusammengefasst.
                            </p>
                        </span>
                        <b>
                            {{ collect($alerts)->where('count', '>', 0)->sum('count') }}
                            offen
                        </b>
                    </header>

                    <div class="hp-hk-attention__list">
                        @foreach($alerts as $alert)
                            <article class="is-{{ $alert['tone'] }}">
                                <span class="hp-hk-attention__dot"></span>
                                <div>
                                    <strong>{{ $alert['title'] }}</strong>
                                    <p>{{ $alert['description'] }}</p>
                                </div>

                                @if($alert['count'] > 0)
                                    <b>
                                        {{ number_format($alert['count'], 0, ',', '.') }}
                                    </b>
                                @else
                                    <b>✓</b>
                                @endif

                                @if(filled($alert['url']))
                                    <a href="{{ $alert['url'] }}">
                                        Öffnen
                                    </a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="hp-hk-panel hp-hk-tasks">
                    <header class="hp-hk-panel__head">
                        <span>
                            <small>TEAM-AUFGABEN</small>
                            <h2>Gemeinsam weiterarbeiten</h2>
                            <p>
                                Zuständigkeiten, Fristen und Fortschritt für
                                das gesamte Housekeeping-Team.
                            </p>
                        </span>

                        <div class="hp-hk-task-head-actions">
                            <b>
                                {{ $taskSummary['open'] }} offen
                                @if($taskSummary['mine'] > 0)
                                    · {{ $taskSummary['mine'] }} für mich
                                @endif
                            </b>

                            @if(filled($taskCreateUrl))
                                <a href="{{ $taskCreateUrl }}">Aufgabe erstellen</a>
                            @endif
                        </div>
                    </header>

                    <div class="hp-hk-task-list">
                        @forelse($tasks as $task)
                            <article
                                @class([
                                    'is-' . $task['priority'],
                                    'is-overdue' => $task['is_overdue'],
                                    'is-mine' => $task['is_mine'],
                                ])
                            >
                                <span class="hp-hk-task-state"></span>
                                <div>
                                    <span class="hp-hk-task-meta">
                                        <b>{{ $task['priority_label'] }}</b>
                                        <em>{{ $task['status_label'] }}</em>
                                        @if($task['is_mine'])
                                            <strong>Meine Aufgabe</strong>
                                        @endif
                                    </span>
                                    <h3>{{ $task['title'] }}</h3>
                                    <p>{{ $task['description'] }}</p>
                                    <small>
                                        Zuständig: {{ $task['assignee'] }}
                                        · Fällig: {{ $task['due'] }}
                                    </small>
                                </div>

                                @if(filled($task['url']))
                                    <a href="{{ $task['url'] }}" aria-label="Aufgabe öffnen">→</a>
                                @endif
                            </article>
                        @empty
                            <div class="hp-hk-task-empty">
                                <strong>Keine offenen Team-Aufgaben</strong>
                                <span>Neue Aufgaben können direkt vom Dashboard aus angelegt werden.</span>
                                @if(filled($taskCreateUrl))
                                    <a href="{{ $taskCreateUrl }}">Erste Aufgabe erstellen</a>
                                @endif
                            </div>
                        @endforelse
                    </div>

                    @if(filled($tasksUrl))
                        <footer class="hp-hk-task-footer">
                            <a href="{{ $tasksUrl }}">Alle Team-Aufgaben anzeigen →</a>
                        </footer>
                    @endif
                </section>

                <section class="hp-hk-panel hp-hk-activity">
                    <header class="hp-hk-panel__head">
                        <span>
                            <small>LETZTE AKTIVITÄTEN</small>
                            <h2>Kürzlich im Housekeeping</h2>
                            <p>
                                Die neuesten Änderungen aus Inhalten,
                                Bewerbungen, Events und Origins.
                            </p>
                        </span>
                        <b>
                            {{ count($recentActivity) }}
                            {{ count($recentActivity) === 1 ? 'Eintrag' : 'Einträge' }}
                        </b>
                    </header>

                    <div class="hp-hk-activity__list">
                        @forelse($recentActivity as $activity)
                            <article class="is-{{ $activity['tone'] }}">
                                <i>{{ $activity['symbol'] }}</i>
                                <span>
                                    <small>{{ $activity['type'] }}</small>
                                    <strong>{{ $activity['title'] }}</strong>
                                    <em>{{ $activity['time'] }}</em>
                                </span>

                                @if(filled($activity['url']))
                                    <a href="{{ $activity['url'] }}">
                                        Öffnen
                                    </a>
                                @endif
                            </article>
                        @empty
                            <div class="hp-hk-activity__empty">
                                Noch keine aktuellen Aktivitäten verfügbar.
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="hp-hk-command-column">
                <section class="hp-hk-panel hp-hk-actions">
                    <header class="hp-hk-panel__head">
                        <span>
                            <small>SCHNELLZUGRIFF</small>
                            <h2>Direkt weiterarbeiten</h2>
                            <p>
                                Die wichtigsten Aufgaben ohne Umweg
                                über die Seitennavigation öffnen.
                            </p>
                        </span>
                    </header>

                    <div class="hp-hk-actions__grid">
                        @foreach($quickActions as $action)
                            <a href="{{ $action['url'] }}">
                                <i>{{ $action['symbol'] }}</i>
                                <span>
                                    <strong>{{ $action['label'] }}</strong>
                                    <small>{{ $action['description'] }}</small>
                                </span>
                                <b>›</b>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section
                    class="hp-hk-panel hp-hk-systems"
                    id="system-status"
                >
                    <header class="hp-hk-panel__head">
                        <span>
                            <small>SYSTEMSTATUS</small>
                            <h2>Technische Konfiguration</h2>
                            <p>
                                Datenbank wird live geprüft. Externe Dienste
                                zeigen ausschließlich ihren
                                Konfigurationsstand.
                            </p>
                        </span>
                    </header>

                    <div class="hp-hk-systems__grid">
                        @foreach($systems as $system)
                            <article class="is-{{ $system['tone'] }}">
                                <span class="hp-hk-system__state"></span>
                                <div>
                                    <strong>{{ $system['label'] }}</strong>
                                    <small>{{ $system['description'] }}</small>
                                </div>
                                <b>{{ $system['status'] }}</b>
                            </article>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
