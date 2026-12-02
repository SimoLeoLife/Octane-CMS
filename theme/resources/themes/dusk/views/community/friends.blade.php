<x-app-layout>
    @push('title')Freunde & Anfragen · Nexus @endpush

    @php
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
        $avatar = static function ($profile) use ($avatarImager): string {
            if ($avatarImager === '' || trim((string) ($profile->look ?? '')) === '') {
                return asset('/assets/images/profile/avatar_placeholder.png');
            }

            return $avatarImager . '/' . $profile->look . '&direction=2&head_direction=2&gesture=std&size=l';
        };
    @endphp

    <section class="hp-nexus-page" data-nexus-root>
        <div class="hp-nexus-bg" aria-hidden="true"></div>

        <div class="hp-container hp-nexus-shell">
            <header class="hp-nexus-hero">
                <div class="hp-nexus-hero__copy">
                    <span class="hp-nexus-kicker"><i></i> NEXUS · FREUNDE & COMMUNITY</span>
                    <h1>Deine Kontakte.<br><em>Alles an einem Ort.</em></h1>
                    <p>Sieh, wer online ist, bearbeite Anfragen und entdecke neue Bewohner für deine Community.</p>
                    <div class="hp-nexus-hero__actions">
                        <a class="hp-nexus-button hp-nexus-button--primary" href="{{ route('profile.show', $user->username) }}">Mein Profil</a>
                        <a class="hp-nexus-button" href="{{ route('settings.privacy') }}">Privatsphäre</a>
                    </div>
                </div>

                <div class="hp-nexus-hero__visual">
                    <span class="hp-nexus-avatar"><img src="{{ $avatar($user) }}" alt="Avatar von {{ $user->username }}"></span>
                    <div class="hp-nexus-orbit hp-nexus-orbit--one"></div>
                    <div class="hp-nexus-orbit hp-nexus-orbit--two"></div>
                </div>

                <div class="hp-nexus-stats">
                    <article><span>Freunde</span><strong>{{ number_format($stats['friends'], 0, ',', '.') }}</strong></article>
                    <article><span>Online</span><strong>{{ number_format($stats['online'], 0, ',', '.') }}</strong></article>
                    <article class="{{ $stats['favorites'] > 0 ? 'is-highlighted' : '' }}"><span>Favoriten</span><strong>{{ number_format($stats['favorites'], 0, ',', '.') }}</strong></article>
                    <article><span>Freundeskreise</span><strong>{{ number_format($stats['circles'], 0, ',', '.') }}</strong></article>
                    <article class="{{ $stats['incoming'] > 0 ? 'is-highlighted' : '' }}"><span>Neue Anfragen</span><strong>{{ number_format($stats['incoming'], 0, ',', '.') }}</strong></article>
                    <article><span>Gesendet</span><strong>{{ number_format($stats['outgoing'], 0, ',', '.') }}</strong></article>
                </div>
            </header>

            <nav class="hp-nexus-tabs" role="tablist" aria-label="Freundebereich">
                <button class="is-active" type="button" data-nexus-tab="friends" id="hp-nexus-tab-friends" role="tab" aria-controls="hp-nexus-panel-friends" aria-selected="true" tabindex="0">Freunde <b>{{ number_format($stats['friends'], 0, ',', '.') }}</b></button>
                <button type="button" data-nexus-tab="insights" id="hp-nexus-tab-insights" role="tab" aria-controls="hp-nexus-panel-insights" aria-selected="false" tabindex="-1">Einblicke <b>{{ number_format($friendInsights['recent_count'], 0, ',', '.') }}</b></button>
                <button type="button" data-nexus-tab="milestones" id="hp-nexus-tab-milestones" role="tab" aria-controls="hp-nexus-panel-milestones" aria-selected="false" tabindex="-1">Meilensteine <b>{{ number_format($friendMilestones['soon_count'], 0, ',', '.') }}</b></button>
                <button type="button" data-nexus-tab="requests" id="hp-nexus-tab-requests" role="tab" aria-controls="hp-nexus-panel-requests" aria-selected="false" tabindex="-1">Anfragen <b>{{ number_format($stats['incoming'] + $stats['outgoing'], 0, ',', '.') }}</b></button>
                <button type="button" data-nexus-tab="discover" id="hp-nexus-tab-discover" role="tab" aria-controls="hp-nexus-panel-discover" aria-selected="false" tabindex="-1">Entdecken</button>
                <button type="button" data-nexus-tab="organize" id="hp-nexus-tab-organize" role="tab" aria-controls="hp-nexus-panel-organize" aria-selected="false" tabindex="-1">Organisieren <b>{{ number_format($stats['circles'], 0, ',', '.') }}</b></button>
                @if($ignoreAvailable)
                    <button type="button" data-nexus-tab="muted" id="hp-nexus-tab-muted" role="tab" aria-controls="hp-nexus-panel-muted" aria-selected="false" tabindex="-1">Stumm <b>{{ number_format($stats['ignored'], 0, ',', '.') }}</b></button>
                @endif
            </nav>

            <div class="hp-nexus-panel is-active" data-nexus-panel="friends" id="hp-nexus-panel-friends" role="tabpanel" aria-labelledby="hp-nexus-tab-friends" tabindex="0">
                <section class="hp-nexus-card hp-nexus-card--wide">
                    <div class="hp-nexus-card__head">
                        <div><small>DEIN NETZWERK</small><h2>Freundesliste</h2><p>Favoriten und Online-Kontakte werden automatisch priorisiert.</p></div>
                        <div class="hp-nexus-friend-controls">
                            <label class="hp-nexus-search">
                                <span aria-hidden="true">⌕</span>
                                <input type="search" placeholder="Freunde durchsuchen …" data-friend-search autocomplete="off">
                            </label>
                            <label class="hp-nexus-sort">
                                <span>Sortierung</span>
                                <select data-friend-sort>
                                    <option value="recommended">Empfohlen</option>
                                    <option value="name">Name A–Z</option>
                                    <option value="active">Zuletzt aktiv</option>
                                    <option value="notes">Mit privaten Notizen</option>
                                    <option value="milestone">Nächster Meilenstein</option>
                                    <option value="newest">Neueste Freunde</option>
                                    <option value="longest">Längste Freundschaft</option>
                                </select>
                            </label>
                        </div>
                    </div>

                    <div class="hp-nexus-filters" role="group" aria-label="Freunde filtern">
                        <button class="is-active" type="button" data-friend-filter="all">Alle</button>
                        <button type="button" data-friend-filter="favorite">Favoriten <b>{{ number_format($stats['favorites'], 0, ',', '.') }}</b></button>
                        @foreach($circles as $circle)
                            <button type="button" data-friend-filter="circle:{{ $circle->id }}">
                                <i style="--circle-color: {{ $circle->color }};"></i>
                                {{ $circle->name }}
                            </button>
                        @endforeach
                        <button type="button" data-friend-filter="online">Online</button>
                        <button type="button" data-friend-filter="recent">Kürzlich aktiv <b>{{ number_format($friendInsights['recent_count'], 0, ',', '.') }}</b></button>
                        <button type="button" data-friend-filter="notes">Mit Notiz <b>{{ number_format($friendInsights['note_count'], 0, ',', '.') }}</b></button>
                        <button type="button" data-friend-filter="unorganized">Nicht organisiert <b>{{ number_format($friendInsights['unorganized_count'], 0, ',', '.') }}</b></button>
                        <button type="button" data-friend-filter="milestone">Meilenstein bald <b>{{ number_format($friendMilestones['soon_count'], 0, ',', '.') }}</b></button>
                        <button type="button" data-friend-filter="offline">Offline</button>
                        @if($ignoreAvailable)
                            <button type="button" data-friend-filter="ignored">Stumm <b>{{ number_format($stats['ignored'], 0, ',', '.') }}</b></button>
                        @endif
                    </div>

                    <div class="hp-nexus-friend-grid" data-friend-grid>
                        @forelse($friends as $friend)
                            <article
                                class="hp-nexus-friend"
                                data-friend-card
                                data-friend-name="{{ mb_strtolower($friend->username) }}"
                                data-friend-status="{{ $friend->public_online === true ? 'online' : 'offline' }}"
                                data-friend-favorite="{{ $friend->is_favorite ? '1' : '0' }}"
                                data-friend-ignored="{{ $friend->is_ignored ? '1' : '0' }}"
                                data-friend-recent="{{ $friend->is_recently_active ? '1' : '0' }}"
                                data-friend-note="{{ $friend->has_private_note ? '1' : '0' }}"
                                data-friend-organized="{{ $friend->is_organized ? '1' : '0' }}"
                                data-friend-presence="{{ (int) $friend->presence_timestamp }}"
                                data-friend-milestone="{{ $friend->milestone_soon ? '1' : '0' }}"
                                data-friend-milestone-days="{{ (int) $friend->days_until_milestone }}"
                                data-friend-since="{{ (int) $friend->friends_since }}"
                                data-friend-circles=",{{ $friend->circle_ids->implode(',') }},"
                            >
                                <a class="hp-nexus-friend__avatar" href="{{ route('profile.show', $friend->username) }}">
                                    <img src="{{ $avatar($friend) }}" alt="{{ $friend->username }}" loading="lazy">
                                    <i class="{{ $friend->public_online === true ? 'is-online' : '' }}"></i>
                                </a>
                                <div class="hp-nexus-friend__identity">
                                    <a href="{{ route('profile.show', $friend->username) }}">{{ $friend->username }}</a>
                                    <p>{{ $friend->motto ?: 'Kein Motto hinterlegt.' }}</p>
                                    <small
                                        class="hp-nexus-presence hp-nexus-presence--{{ $friend->presence_group }}"
                                        @if($friend->public_last_seen)
                                            title="Zuletzt aktiv am {{ $friend->public_last_seen->format('d.m.Y') }} um {{ $friend->public_last_seen->format('H:i') }} Uhr"
                                        @endif
                                    >
                                        {{ $friend->presence_label }}
                                        @if($friend->public_last_seen)
                                            @if(in_array($friend->presence_group, ['today', 'week'], true))
                                                · {{ $friend->public_last_seen->diffForHumans() }}
                                            @else
                                                · {{ $friend->public_last_seen->format('d.m.Y') }}
                                            @endif
                                        @endif
                                    </small>
                                    @if($friend->friendship_started_at)
                                        <span class="hp-nexus-friend__since">
                                            {{ $friend->friendship_duration_label }}
                                            · seit {{ $friend->friendship_started_at->format('d.m.Y') }}
                                        </span>
                                    @endif
                                    @if($friend->milestone_soon && $friend->next_milestone_at)
                                        <span class="hp-nexus-milestone-badge">
                                            <i aria-hidden="true">◆</i>
                                            {{ $friend->next_milestone_label }}
                                            @if($friend->days_until_milestone === 0)
                                                heute
                                            @elseif($friend->days_until_milestone === 1)
                                                morgen
                                            @else
                                                in {{ $friend->days_until_milestone }} Tagen
                                            @endif
                                        </span>
                                    @endif
                                    @if($friend->circle_names->isNotEmpty())
                                        <span class="hp-nexus-circle-tags">
                                            @foreach($circles->whereIn('id', $friend->circle_ids->all()) as $friendCircle)
                                                <b style="--circle-color: {{ $friendCircle->color }};">{{ $friendCircle->name }}</b>
                                            @endforeach
                                        </span>
                                    @endif
                                    @if($friend->private_note !== '')
                                        <span class="hp-nexus-private-note">🔒 {{ $friend->private_note }}</span>
                                    @endif
                                    @if($friend->is_ignored)
                                        <span class="hp-nexus-muted-badge">Stummgeschaltet</span>
                                    @endif
                                </div>
                                <div class="hp-nexus-friend__actions">
                                    <form
                                        action="{{ $friend->is_favorite ? route('community.friends.favorite.destroy', $friend) : route('community.friends.favorite.store', $friend) }}"
                                        method="POST"
                                    >
                                        @csrf
                                        @if($friend->is_favorite) @method('DELETE') @else @method('PUT') @endif
                                        <button
                                            class="hp-nexus-favorite-toggle {{ $friend->is_favorite ? 'is-active' : '' }}"
                                            type="submit"
                                            title="{{ $friend->is_favorite ? 'Aus Favoriten entfernen' : 'Als Favorit markieren' }}"
                                        >
                                            <i aria-hidden="true">{{ $friend->is_favorite ? '★' : '☆' }}</i>
                                            {{ $friend->is_favorite ? 'Favorit' : 'Merken' }}
                                        </button>
                                    </form>
                                    @if($ignoreAvailable)
                                        <form
                                            action="{{ $friend->is_ignored ? route('community.friends.ignored.destroy', $friend) : route('community.friends.ignored.store', $friend) }}"
                                            method="POST"
                                            data-ignore-toggle
                                            data-name="{{ $friend->username }}"
                                            data-mode="{{ $friend->is_ignored ? 'unmute' : 'mute' }}"
                                        >
                                            @csrf
                                            @if($friend->is_ignored) @method('DELETE') @else @method('PUT') @endif
                                            <button class="hp-nexus-mute-toggle {{ $friend->is_ignored ? 'is-active' : '' }}" type="submit">
                                                {{ $friend->is_ignored ? 'Ton an' : 'Stumm' }}
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('profile.show', $friend->username) }}">Profil</a>
                                    <form action="{{ route('community.friends.destroy', $friend) }}" method="POST" data-friend-remove data-name="{{ $friend->username }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Entfernen</button>
                                    </form>
                                </div>
                            </article>
                        @empty
                            <div class="hp-nexus-empty" style="grid-column:1/-1"><i>♢</i><strong>Noch keine Freunde</strong><p>Im Bereich „Entdecken“ findest du aktive Bewohner und neue Kontakte.</p></div>
                        @endforelse
                    </div>

                    <div class="hp-nexus-empty hp-nexus-empty--search" data-friend-search-empty hidden>
                        <i>⌕</i><strong>Keine passenden Freunde gefunden</strong><p>Ändere den Suchbegriff oder den ausgewählten Status.</p>
                    </div>
                </section>
            </div>

            <div class="hp-nexus-panel" data-nexus-panel="insights" hidden id="hp-nexus-panel-insights" role="tabpanel" aria-labelledby="hp-nexus-tab-insights" tabindex="0">
                <div class="hp-nexus-insights-layout">
                    <section class="hp-nexus-card hp-nexus-card--wide hp-nexus-insight-overview">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>KONTAKT-EINBLICKE</small>
                                <h2>Dein Netzwerk im Überblick</h2>
                                <p>Alle Werte werden ausschließlich aus deinen bestehenden Nexus-Daten und freigegebenen Aktivitätsinformationen berechnet.</p>
                            </div>
                            <b>{{ number_format($stats['friends'], 0, ',', '.') }}</b>
                        </div>

                        <div class="hp-nexus-insight-stats">
                            <article>
                                <i class="is-online">●</i>
                                <span>Online jetzt</span>
                                <strong>{{ number_format($stats['online'], 0, ',', '.') }}</strong>
                                <small>direkt erreichbar</small>
                            </article>
                            <article>
                                <i>↻</i>
                                <span>Kürzlich aktiv</span>
                                <strong>{{ number_format($friendInsights['recent_count'], 0, ',', '.') }}</strong>
                                <small>innerhalb von sieben Tagen</small>
                            </article>
                            <article>
                                <i>✎</i>
                                <span>Mit privater Notiz</span>
                                <strong>{{ number_format($friendInsights['note_count'], 0, ',', '.') }}</strong>
                                <small>persönlich ergänzt</small>
                            </article>
                            <article class="{{ $friendInsights['unorganized_count'] > 0 ? 'is-warning' : '' }}">
                                <i>◇</i>
                                <span>Nicht organisiert</span>
                                <strong>{{ number_format($friendInsights['unorganized_count'], 0, ',', '.') }}</strong>
                                <small>ohne Kreis und Notiz</small>
                            </article>
                        </div>
                    </section>

                    <section class="hp-nexus-card hp-nexus-insight-activity">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>PRÄSENZ</small>
                                <h2>Letzte Aktivität</h2>
                                <p>Nur freigegebene Online- und Zuletzt-aktiv-Angaben werden angezeigt.</p>
                            </div>
                        </div>

                        <div class="hp-nexus-presence-list">
                            @forelse($friendInsights['activity'] as $friend)
                                <a class="hp-nexus-presence-entry" href="{{ route('profile.show', $friend->username) }}">
                                    <span>
                                        <img src="{{ $avatar($friend) }}" alt="{{ $friend->username }}" loading="lazy">
                                        <i class="{{ $friend->public_online === true ? 'is-online' : '' }}"></i>
                                    </span>
                                    <div>
                                        <strong>{{ $friend->username }}</strong>
                                        <small class="hp-nexus-presence--{{ $friend->presence_group }}">
                                            {{ $friend->presence_label }}
                                            @if($friend->public_last_seen)
                                                @if(in_array($friend->presence_group, ['today', 'week'], true))
                                                    · {{ $friend->public_last_seen->diffForHumans() }}
                                                @else
                                                    · {{ $friend->public_last_seen->format('d.m.Y') }}
                                                @endif
                                            @endif
                                        </small>
                                    </div>
                                    <b>{{ $friend->circle_count }} {{ $friend->circle_count === 1 ? 'Kreis' : 'Kreise' }}</b>
                                </a>
                            @empty
                                <div class="hp-nexus-empty">
                                    <i>◌</i>
                                    <strong>Noch keine Aktivitätsdaten</strong>
                                    <p>Sichtbare Präsenzinformationen erscheinen hier automatisch.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <section class="hp-nexus-card hp-nexus-insight-organization">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>KONTAKTPFLEGE</small>
                                <h2>Organisation</h2>
                                <p>Freundeskreise und Notizen helfen dir, wichtige Kontakte schneller wiederzufinden.</p>
                            </div>
                            <b>{{ $friendInsights['organization_progress'] }}%</b>
                        </div>

                        <div class="hp-nexus-organization-progress" style="--organization-progress: {{ $friendInsights['organization_progress'] }}%;">
                            <span><i></i></span>
                            <small>{{ $friendInsights['organization_progress'] }}% deiner Freunde sind organisiert.</small>
                        </div>

                        <div class="hp-nexus-unorganized-list">
                            @forelse($friendInsights['unorganized'] as $friend)
                                <article>
                                    <a href="{{ route('profile.show', $friend->username) }}">
                                        <img src="{{ $avatar($friend) }}" alt="{{ $friend->username }}" loading="lazy">
                                    </a>
                                    <div>
                                        <strong>{{ $friend->username }}</strong>
                                        <small>Noch ohne Kreis oder private Notiz</small>
                                    </div>
                                </article>
                            @empty
                                <div class="hp-nexus-insight-complete">
                                    <i>✓</i>
                                    <div>
                                        <strong>Alles organisiert</strong>
                                        <small>Jeder Freund besitzt bereits eine Notiz oder Kreiszuordnung.</small>
                                    </div>
                                </div>
                            @endforelse
                        </div>

                        @if($friendInsights['unorganized_count'] > 0)
                            <button class="hp-nexus-insight-jump" type="button" data-nexus-jump="organize">
                                Kontakte jetzt organisieren
                            </button>
                        @endif
                    </section>
                </div>
            </div>

            <div class="hp-nexus-panel" data-nexus-panel="milestones" hidden id="hp-nexus-panel-milestones" role="tabpanel" aria-labelledby="hp-nexus-tab-milestones" tabindex="0">
                <div class="hp-nexus-milestone-layout">
                    <section class="hp-nexus-card hp-nexus-card--wide hp-nexus-milestone-overview">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>FREUNDSCHAFTS-MEILENSTEINE</small>
                                <h2>Gemeinsame Zeit im Überblick</h2>
                                <p>Die Übersicht verwendet ausschließlich das bestehende Freundschaftsdatum aus dem Hotel. Nachrichten und Chatverläufe werden nicht ausgelesen.</p>
                            </div>
                            <b>{{ number_format($friendMilestones['known_count'], 0, ',', '.') }}</b>
                        </div>

                        <div class="hp-nexus-milestone-stats">
                            <article>
                                <i>◎</i>
                                <span>Bekannte Startdaten</span>
                                <strong>{{ number_format($friendMilestones['known_count'], 0, ',', '.') }}</strong>
                                <small>aus bestehenden Freundschaften</small>
                            </article>
                            <article>
                                <i>◆</i>
                                <span>Baldiger Meilenstein</span>
                                <strong>{{ number_format($friendMilestones['soon_count'], 0, ',', '.') }}</strong>
                                <small>innerhalb der nächsten 30 Tage</small>
                            </article>
                            <article>
                                <i>★</i>
                                <span>Mindestens ein Jahr</span>
                                <strong>{{ number_format($friendMilestones['year_plus_count'], 0, ',', '.') }}</strong>
                                <small>langjährige Verbindungen</small>
                            </article>
                            <article>
                                <i>↔</i>
                                <span>Durchschnittliche Dauer</span>
                                <strong>{{ $friendMilestones['average_label'] }}</strong>
                                <small>über alle bekannten Startdaten</small>
                            </article>
                        </div>

                        @if($friendMilestones['longest'] || $friendMilestones['newest'])
                            <div class="hp-nexus-milestone-highlights">
                                @if($friendMilestones['longest'])
                                    @php($longestFriend = $friendMilestones['longest'])
                                    <article>
                                        <span>Älteste Freundschaft</span>
                                        <div>
                                            <a href="{{ route('profile.show', $longestFriend->username) }}">
                                                <img src="{{ $avatar($longestFriend) }}" alt="{{ $longestFriend->username }}" loading="lazy">
                                            </a>
                                            <div>
                                                <strong>{{ $longestFriend->username }}</strong>
                                                <small>{{ $longestFriend->friendship_duration_label }}</small>
                                                <p>Begonnen am {{ $longestFriend->friendship_started_at->format('d.m.Y') }}</p>
                                            </div>
                                        </div>
                                    </article>
                                @endif

                                @if($friendMilestones['newest'])
                                    @php($newestFriend = $friendMilestones['newest'])
                                    <article>
                                        <span>Neueste Freundschaft</span>
                                        <div>
                                            <a href="{{ route('profile.show', $newestFriend->username) }}">
                                                <img src="{{ $avatar($newestFriend) }}" alt="{{ $newestFriend->username }}" loading="lazy">
                                            </a>
                                            <div>
                                                <strong>{{ $newestFriend->username }}</strong>
                                                <small>{{ $newestFriend->friendship_duration_label }}</small>
                                                <p>Begonnen am {{ $newestFriend->friendship_started_at->format('d.m.Y') }}</p>
                                            </div>
                                        </div>
                                    </article>
                                @endif
                            </div>
                        @endif
                    </section>

                    <section class="hp-nexus-card hp-nexus-milestone-upcoming">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>ALS NÄCHSTES</small>
                                <h2>Kommende Meilensteine</h2>
                                <p>Die zeitlich nächsten Freundschaftsmarken werden automatisch priorisiert.</p>
                            </div>
                            <b>{{ number_format($friendMilestones['upcoming']->count(), 0, ',', '.') }}</b>
                        </div>

                        <div class="hp-nexus-milestone-list">
                            @forelse($friendMilestones['upcoming'] as $friend)
                                <article>
                                    <a href="{{ route('profile.show', $friend->username) }}">
                                        <img src="{{ $avatar($friend) }}" alt="{{ $friend->username }}" loading="lazy">
                                    </a>
                                    <div>
                                        <strong>{{ $friend->username }}</strong>
                                        <span>{{ $friend->next_milestone_label }}</span>
                                        <small>{{ $friend->next_milestone_at->format('d.m.Y') }}</small>
                                    </div>
                                    <b class="{{ $friend->milestone_soon ? 'is-soon' : '' }}">
                                        @if($friend->days_until_milestone === 0)
                                            Heute
                                        @elseif($friend->days_until_milestone === 1)
                                            Morgen
                                        @else
                                            {{ $friend->days_until_milestone }} Tage
                                        @endif
                                    </b>
                                </article>
                            @empty
                                <div class="hp-nexus-empty">
                                    <i>◇</i>
                                    <strong>Keine Startdaten verfügbar</strong>
                                    <p>Meilensteine erscheinen, sobald das Hotel ein gültiges Freundschaftsdatum liefert.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <section class="hp-nexus-card hp-nexus-milestone-journeys">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>PRIVATE ÜBERSICHT</small>
                                <h2>Deine Freundschaftsverläufe</h2>
                                <p>Startdatum und der aktuelle Nexus-Organisationsstand werden ausschließlich für dich zusammengeführt.</p>
                            </div>
                        </div>

                        <div class="hp-nexus-journey-list">
                            @forelse($friendMilestones['journeys'] as $friend)
                                <article>
                                    <span class="hp-nexus-journey-line" aria-hidden="true">
                                        <i></i>
                                    </span>

                                    <a class="hp-nexus-journey-avatar" href="{{ route('profile.show', $friend->username) }}">
                                        <img src="{{ $avatar($friend) }}" alt="{{ $friend->username }}" loading="lazy">
                                    </a>

                                    <div class="hp-nexus-journey-copy">
                                        <strong>{{ $friend->username }}</strong>
                                        <p>{{ $friend->friendship_duration_label }}</p>
                                        <small>Freundschaft seit {{ $friend->friendship_started_at->format('d.m.Y') }}</small>

                                        <div>
                                            @if($friend->is_favorite)
                                                <span class="is-favorite">Favorit</span>
                                            @endif
                                            @if($friend->circle_count > 0)
                                                <span>{{ $friend->circle_count }} {{ $friend->circle_count === 1 ? 'Kreis' : 'Kreise' }}</span>
                                            @endif
                                            @if($friend->has_private_note)
                                                <span>Private Notiz</span>
                                            @endif
                                            @if(! $friend->is_organized)
                                                <span class="is-open">Noch nicht organisiert</span>
                                            @endif
                                        </div>
                                    </div>

                                    <a class="hp-nexus-journey-profile" href="{{ route('profile.show', $friend->username) }}">
                                        Profil
                                    </a>
                                </article>
                            @empty
                                <div class="hp-nexus-empty">
                                    <i>◎</i>
                                    <strong>Noch keine Verläufe</strong>
                                    <p>Die Übersicht benötigt mindestens eine Freundschaft mit gültigem Startdatum.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                </div>
            </div>

            <div class="hp-nexus-panel" data-nexus-panel="requests" hidden id="hp-nexus-panel-requests" role="tabpanel" aria-labelledby="hp-nexus-tab-requests" tabindex="0">
                <div class="hp-nexus-request-center">
                    <section class="hp-nexus-card hp-nexus-request-overview">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>VERBINDUNGSZENTRALE</small>
                                <h2>Anfragen im Überblick</h2>
                                <p>Prüfe neue Kontakte einzeln oder bearbeite ausgewählte Anfragen gemeinsam.</p>
                            </div>
                            <b>{{ number_format($stats['incoming'] + $stats['outgoing'], 0, ',', '.') }}</b>
                        </div>

                        <div class="hp-nexus-request-stats">
                            <article>
                                <span>Eingehend</span>
                                <strong>{{ number_format($stats['incoming'], 0, ',', '.') }}</strong>
                                <small>warten auf deine Entscheidung</small>
                            </article>
                            <article>
                                <span>Mit gemeinsamen Freunden</span>
                                <strong>{{ number_format($requestInsights['incoming_mutual'], 0, ',', '.') }}</strong>
                                <small>nachvollziehbare Verbindung</small>
                            </article>
                            <article>
                                <span>Gerade online</span>
                                <strong>{{ number_format($requestInsights['incoming_online'], 0, ',', '.') }}</strong>
                                <small>sichtbare Absender online</small>
                            </article>
                            <article>
                                <span>Gesendet</span>
                                <strong>{{ number_format($stats['outgoing'], 0, ',', '.') }}</strong>
                                <small>warten auf eine Antwort</small>
                            </article>
                        </div>
                    </section>

                    <div class="hp-nexus-request-layout">
                        <section
                            class="hp-nexus-card hp-nexus-request-section"
                            data-request-scope-root="incoming"
                        >
                            <div class="hp-nexus-card__head">
                                <div>
                                    <small>EINGEHEND</small>
                                    <h2>Neue Anfragen</h2>
                                    <p>Gemeinsame Freunde und sichtbare Präsenz werden zuerst angezeigt.</p>
                                </div>
                                <b>{{ number_format($stats['incoming'], 0, ',', '.') }}</b>
                            </div>

                            @if($incomingRequests->isNotEmpty())
                                <div class="hp-nexus-request-controls">
                                    <label class="hp-nexus-request-search">
                                        <span>⌕</span>
                                        <input
                                            type="search"
                                            placeholder="Anfragen durchsuchen …"
                                            autocomplete="off"
                                            data-request-search
                                        >
                                    </label>

                                    <label class="hp-nexus-request-select-all">
                                        <input type="checkbox" data-request-select-all>
                                        <span>Alle sichtbaren</span>
                                    </label>
                                </div>

                                <div class="hp-nexus-request-filters">
                                    <button class="is-active" type="button" data-request-filter="all">
                                        Alle <b>{{ number_format($stats['incoming'], 0, ',', '.') }}</b>
                                    </button>
                                    <button type="button" data-request-filter="mutual">
                                        Gemeinsame Freunde
                                        <b>{{ number_format($requestInsights['incoming_mutual'], 0, ',', '.') }}</b>
                                    </button>
                                    <button type="button" data-request-filter="online">
                                        Online
                                        <b>{{ number_format($requestInsights['incoming_online'], 0, ',', '.') }}</b>
                                    </button>
                                    <button type="button" data-request-filter="without-mutual">
                                        Ohne gemeinsame Freunde
                                        <b>{{ number_format($requestInsights['incoming_without_mutual'], 0, ',', '.') }}</b>
                                    </button>
                                </div>

                                <form
                                    id="hp-nexus-incoming-batch"
                                    class="hp-nexus-request-batch"
                                    action="{{ route('community.friends.requests.incoming.batch') }}"
                                    method="POST"
                                    data-request-batch
                                    data-scope="incoming"
                                    hidden
                                >
                                    @csrf
                                    <strong><span data-request-selected-count>0</span> ausgewählt</strong>
                                    <div>
                                        <button
                                            class="is-accept"
                                            type="submit"
                                            name="action"
                                            value="accept"
                                        >
                                            Auswahl annehmen
                                        </button>
                                        <button
                                            type="submit"
                                            name="action"
                                            value="decline"
                                        >
                                            Auswahl ablehnen
                                        </button>
                                    </div>
                                </form>
                            @endif

                            <div class="hp-nexus-request-list" data-request-list>
                                @forelse($incomingRequests as $entry)
                                    @php($profile = $entry['user'])
                                    <article
                                        class="hp-nexus-request"
                                        data-request-card
                                        data-request-name="{{ mb_strtolower($profile->username) }}"
                                        data-request-mutual="{{ $entry['has_mutual_friends'] ? '1' : '0' }}"
                                        data-request-online="{{ $entry['public_online'] === true ? '1' : '0' }}"
                                    >
                                        <label class="hp-nexus-request-select" title="Anfrage auswählen">
                                            <input
                                                form="hp-nexus-incoming-batch"
                                                type="checkbox"
                                                name="request_ids[]"
                                                value="{{ $entry['request']->id }}"
                                                data-request-checkbox
                                            >
                                            <span></span>
                                        </label>

                                        <a class="hp-nexus-request__avatar" href="{{ route('profile.show', $profile->username) }}">
                                            <img src="{{ $avatar($profile) }}" alt="{{ $profile->username }}" loading="lazy">
                                            <i class="{{ $entry['public_online'] === true ? 'is-online' : '' }}"></i>
                                        </a>

                                        <div class="hp-nexus-request__identity">
                                            <a href="{{ route('profile.show', $profile->username) }}">{{ $profile->username }}</a>
                                            <p>{{ $profile->motto ?: 'Möchte sich mit dir vernetzen.' }}</p>

                                            <div class="hp-nexus-request__signals">
                                                @if(($entry['mutual_friends'] ?? 0) > 0)
                                                    <span class="is-mutual">{{ $entry['connection_signal'] }}</span>
                                                @elseif($entry['mutual_friends'] !== null)
                                                    <span>Keine gemeinsamen Freunde</span>
                                                @endif

                                                @if($entry['public_online'] === true)
                                                    <span class="is-online">Gerade online</span>
                                                @elseif($entry['public_online'] === null)
                                                    <span class="is-private">Status privat</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="hp-nexus-request__actions">
                                            <form action="{{ route('community.friends.accept', $entry['request']) }}" method="POST">
                                                @csrf
                                                <button class="is-accept" type="submit">Annehmen</button>
                                            </form>
                                            <form
                                                action="{{ route('community.friends.decline', $entry['request']) }}"
                                                method="POST"
                                                data-request-confirm="Anfrage von {{ $profile->username }} ablehnen?"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit">Ablehnen</button>
                                            </form>
                                        </div>
                                    </article>
                                @empty
                                    <div class="hp-nexus-empty">
                                        <i>✓</i>
                                        <strong>Alles erledigt</strong>
                                        <p>Du hast derzeit keine offenen Freundschaftsanfragen.</p>
                                    </div>
                                @endforelse

                                @if($incomingRequests->isNotEmpty())
                                    <div class="hp-nexus-empty hp-nexus-empty--search" data-request-empty hidden>
                                        <i>⌕</i>
                                        <strong>Keine passenden Anfragen</strong>
                                        <p>Suche und gewählter Filter ergeben derzeit keinen Treffer.</p>
                                    </div>
                                @endif
                            </div>
                        </section>

                        <section
                            class="hp-nexus-card hp-nexus-request-section"
                            data-request-scope-root="outgoing"
                        >
                            <div class="hp-nexus-card__head">
                                <div>
                                    <small>AUSGEHEND</small>
                                    <h2>Gesendete Anfragen</h2>
                                    <p>Die neuesten offenen Kontaktanfragen werden zuerst angezeigt.</p>
                                </div>
                                <b>{{ number_format($stats['outgoing'], 0, ',', '.') }}</b>
                            </div>

                            @if($outgoingRequests->isNotEmpty())
                                <div class="hp-nexus-request-controls">
                                    <label class="hp-nexus-request-search">
                                        <span>⌕</span>
                                        <input
                                            type="search"
                                            placeholder="Gesendete durchsuchen …"
                                            autocomplete="off"
                                            data-request-search
                                        >
                                    </label>

                                    <label class="hp-nexus-request-select-all">
                                        <input type="checkbox" data-request-select-all>
                                        <span>Alle sichtbaren</span>
                                    </label>
                                </div>

                                <form
                                    id="hp-nexus-outgoing-batch"
                                    class="hp-nexus-request-batch"
                                    action="{{ route('community.friends.requests.outgoing.batch') }}"
                                    method="POST"
                                    data-request-batch
                                    data-scope="outgoing"
                                    hidden
                                >
                                    @csrf
                                    <strong><span data-request-selected-count>0</span> ausgewählt</strong>
                                    <button type="submit">Auswahl zurückziehen</button>
                                </form>
                            @endif

                            <div class="hp-nexus-request-list" data-request-list>
                                @forelse($outgoingRequests as $entry)
                                    @php($profile = $entry['user'])
                                    <article
                                        class="hp-nexus-request"
                                        data-request-card
                                        data-request-name="{{ mb_strtolower($profile->username) }}"
                                        data-request-mutual="{{ $entry['has_mutual_friends'] ? '1' : '0' }}"
                                        data-request-online="{{ $entry['public_online'] === true ? '1' : '0' }}"
                                    >
                                        <label class="hp-nexus-request-select" title="Anfrage auswählen">
                                            <input
                                                form="hp-nexus-outgoing-batch"
                                                type="checkbox"
                                                name="request_ids[]"
                                                value="{{ $entry['request']->id }}"
                                                data-request-checkbox
                                            >
                                            <span></span>
                                        </label>

                                        <a class="hp-nexus-request__avatar" href="{{ route('profile.show', $profile->username) }}">
                                            <img src="{{ $avatar($profile) }}" alt="{{ $profile->username }}" loading="lazy">
                                            <i class="{{ $entry['public_online'] === true ? 'is-online' : '' }}"></i>
                                        </a>

                                        <div class="hp-nexus-request__identity">
                                            <a href="{{ route('profile.show', $profile->username) }}">{{ $profile->username }}</a>
                                            <p>Wartet auf eine Antwort.</p>

                                            <div class="hp-nexus-request__signals">
                                                @if(($entry['mutual_friends'] ?? 0) > 0)
                                                    <span class="is-mutual">{{ $entry['connection_signal'] }}</span>
                                                @endif

                                                @if($entry['public_online'] === true)
                                                    <span class="is-online">Gerade online</span>
                                                @elseif($entry['public_online'] === null)
                                                    <span class="is-private">Status privat</span>
                                                @endif
                                            </div>
                                        </div>

                                        <form
                                            class="hp-nexus-request__single"
                                            action="{{ route('community.friends.cancel', $entry['request']) }}"
                                            method="POST"
                                            data-request-confirm="Anfrage an {{ $profile->username }} zurückziehen?"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">Zurückziehen</button>
                                        </form>
                                    </article>
                                @empty
                                    <div class="hp-nexus-empty">
                                        <i>↗</i>
                                        <strong>Keine offenen Anfragen</strong>
                                        <p>Du wartest derzeit auf keine Rückmeldungen.</p>
                                    </div>
                                @endforelse

                                @if($outgoingRequests->isNotEmpty())
                                    <div class="hp-nexus-empty hp-nexus-empty--search" data-request-empty hidden>
                                        <i>⌕</i>
                                        <strong>Keine passenden Anfragen</strong>
                                        <p>Für diesen Bewohnernamen gibt es keine offene gesendete Anfrage.</p>
                                    </div>
                                @endif
                            </div>
                        </section>
                    </div>
                </div>
            </div>

            <div class="hp-nexus-panel" data-nexus-panel="organize" hidden id="hp-nexus-panel-organize" role="tabpanel" aria-labelledby="hp-nexus-tab-organize" tabindex="0">
                <div class="hp-nexus-organize-layout">
                    <section class="hp-nexus-card">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>PRIVATE STRUKTUR</small>
                                <h2>Freundeskreise</h2>
                                <p>Lege bis zu acht private Kreise an. Andere Bewohner können sie nicht sehen.</p>
                            </div>
                            <b>{{ number_format($stats['circles'], 0, ',', '.') }}/8</b>
                        </div>

                        <form class="hp-nexus-circle-create" action="{{ route('community.friends.circles.store') }}" method="POST">
                            @csrf
                            <label>
                                <span>Name</span>
                                <input name="name" maxlength="24" minlength="2" required placeholder="z. B. Event-Team">
                            </label>
                            <label>
                                <span>Farbe</span>
                                <select name="color" required>
                                    <option value="#8edb32">Prime-Grün</option>
                                    <option value="#42d6c5">Türkis</option>
                                    <option value="#4aa7ff">Blau</option>
                                    <option value="#9d7cff">Violett</option>
                                    <option value="#ff7da8">Rosa</option>
                                    <option value="#f0b941">Gold</option>
                                </select>
                            </label>
                            <button type="submit" @disabled($stats['circles'] >= 8)>Kreis anlegen</button>
                        </form>

                        <div class="hp-nexus-circle-list">
                            @forelse($circles as $circle)
                                <article class="hp-nexus-circle-card" style="--circle-color: {{ $circle->color }};">
                                    <form
                                        id="hp-circle-update-{{ $circle->id }}"
                                        action="{{ route('community.friends.circles.update', $circle) }}"
                                        method="POST"
                                    >
                                        @csrf
                                        @method('PATCH')
                                    </form>

                                    <form
                                        id="hp-circle-delete-{{ $circle->id }}"
                                        action="{{ route('community.friends.circles.destroy', $circle) }}"
                                        method="POST"
                                        data-circle-delete
                                        data-name="{{ $circle->name }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                    </form>

                                    <div class="hp-nexus-circle-card__fields">
                                        <i aria-hidden="true"></i>

                                        <label>
                                            <span>Name</span>
                                            <input
                                                form="hp-circle-update-{{ $circle->id }}"
                                                name="name"
                                                value="{{ $circle->name }}"
                                                maxlength="24"
                                                minlength="2"
                                                required
                                            >
                                        </label>

                                        <label>
                                            <span>Farbe</span>
                                            <select
                                                form="hp-circle-update-{{ $circle->id }}"
                                                name="color"
                                                required
                                            >
                                                @foreach([
                                                    '#8edb32' => 'Prime-Grün',
                                                    '#42d6c5' => 'Türkis',
                                                    '#4aa7ff' => 'Blau',
                                                    '#9d7cff' => 'Violett',
                                                    '#ff7da8' => 'Rosa',
                                                    '#f0b941' => 'Gold',
                                                ] as $circleColor => $circleColorName)
                                                    <option value="{{ $circleColor }}" @selected($circle->color === $circleColor)>{{ $circleColorName }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>

                                    <div class="hp-nexus-circle-card__actions">
                                        <button
                                            type="submit"
                                            form="hp-circle-update-{{ $circle->id }}"
                                        >
                                            Speichern
                                        </button>
                                        <button
                                            class="is-delete"
                                            type="submit"
                                            form="hp-circle-delete-{{ $circle->id }}"
                                        >
                                            Löschen
                                        </button>
                                    </div>
                                </article>
                            @empty
                                <div class="hp-nexus-empty hp-nexus-empty--compact">
                                    <i>◎</i>
                                    <strong>Noch keine Kreise</strong>
                                    <p>Erstelle deinen ersten privaten Freundeskreis.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <section class="hp-nexus-card hp-nexus-card--organize-friends">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>PRIVATE NOTIZEN</small>
                                <h2>Freunde organisieren</h2>
                                <p>Notizen und Zuordnungen sind ausschließlich in deinem Konto sichtbar.</p>
                            </div>
                            <b>{{ number_format($stats['friends'], 0, ',', '.') }}</b>
                        </div>

                        <div class="hp-nexus-organize-friends">
                            @forelse($friends as $friend)
                                <form
                                    class="hp-nexus-organize-friend"
                                    action="{{ route('community.friends.organization.update', $friend) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <div class="hp-nexus-organize-friend__identity">
                                        <a href="{{ route('profile.show', $friend->username) }}">
                                            <img src="{{ $avatar($friend) }}" alt="{{ $friend->username }}" loading="lazy">
                                        </a>
                                        <div>
                                            <strong>{{ $friend->username }}</strong>
                                            <small>{{ $friend->is_favorite ? 'Favorit' : 'Freund' }}</small>
                                        </div>
                                    </div>

                                    <label class="hp-nexus-note-field">
                                        <span>Private Notiz</span>
                                        <textarea
                                            name="private_note"
                                            maxlength="240"
                                            rows="3"
                                            data-private-note
                                            placeholder="Nur für dich sichtbar …"
                                        >{{ $friend->private_note }}</textarea>
                                        <small><b data-private-note-count>0</b>/240 Zeichen</small>
                                    </label>

                                    <fieldset class="hp-nexus-circle-picker">
                                        <legend>Freundeskreise</legend>
                                        @forelse($circles as $circle)
                                            <label style="--circle-color: {{ $circle->color }};">
                                                <input
                                                    type="checkbox"
                                                    name="circle_ids[]"
                                                    value="{{ $circle->id }}"
                                                    @checked($friend->circle_ids->contains((int) $circle->id))
                                                >
                                                <span><i></i>{{ $circle->name }}</span>
                                            </label>
                                        @empty
                                            <p>Lege zuerst einen Freundeskreis an.</p>
                                        @endforelse
                                    </fieldset>

                                    <button class="hp-nexus-organization-save" type="submit">Organisation speichern</button>
                                </form>
                            @empty
                                <div class="hp-nexus-empty">
                                    <i>♢</i>
                                    <strong>Noch keine Freunde</strong>
                                    <p>Freundeskreise und private Notizen werden verfügbar, sobald du Freunde hast.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                </div>
            </div>

            @if($ignoreAvailable)
                <div class="hp-nexus-panel" data-nexus-panel="muted" hidden id="hp-nexus-panel-muted" role="tabpanel" aria-labelledby="hp-nexus-tab-muted" tabindex="0">
                    <section class="hp-nexus-card hp-nexus-card--wide">
                        <div class="hp-nexus-card__head">
                            <div>
                                <small>SICHERHEIT & RUHE</small>
                                <h2>Stummgeschaltete Bewohner</h2>
                                <p>Diese Liste verwendet direkt die Ignore-Funktion des Hotel-Clients. Freundschaften bleiben bestehen.</p>
                            </div>
                            <b>{{ number_format($stats['ignored'], 0, ',', '.') }}</b>
                        </div>

                        <div class="hp-nexus-safety-note">
                            <i aria-hidden="true">◌</i>
                            <div>
                                <strong>Was bedeutet „stummgeschaltet“?</strong>
                                <p>Nachrichten des Bewohners werden im Hotel ausgeblendet. Das entfernt weder Freundschaften noch private Nexus-Notizen oder Freundeskreise.</p>
                            </div>
                        </div>

                        <div class="hp-nexus-muted-grid">
                            @forelse($ignoredUsers as $profile)
                                <article class="hp-nexus-muted-user">
                                    @if($profile->can_view_profile)
                                        <a class="hp-nexus-muted-user__avatar" href="{{ route('profile.show', $profile->username) }}">
                                            <img src="{{ $avatar($profile) }}" alt="{{ $profile->username }}" loading="lazy">
                                        </a>
                                    @else
                                        <span class="hp-nexus-muted-user__avatar">
                                            <img src="{{ $avatar($profile) }}" alt="{{ $profile->username }}" loading="lazy">
                                        </span>
                                    @endif

                                    <div class="hp-nexus-muted-user__identity">
                                        @if($profile->can_view_profile)
                                            <a href="{{ route('profile.show', $profile->username) }}">{{ $profile->username }}</a>
                                        @else
                                            <strong>{{ $profile->username }}</strong>
                                        @endif
                                        <p>
                                            @if($profile->is_banned)
                                                Account derzeit nicht verfügbar
                                            @elseif($profile->is_friend)
                                                Weiterhin mit dir befreundet
                                            @else
                                                Im Hotel stummgeschaltet
                                            @endif
                                        </p>
                                        <span>Stummgeschaltet</span>
                                    </div>

                                    <form
                                        action="{{ route('community.friends.ignored.destroy', $profile) }}"
                                        method="POST"
                                        data-ignore-toggle
                                        data-name="{{ $profile->username }}"
                                        data-mode="unmute"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Stummschaltung aufheben</button>
                                    </form>
                                </article>
                            @empty
                                <div class="hp-nexus-empty" style="grid-column:1/-1">
                                    <i>✓</i>
                                    <strong>Niemand ist stummgeschaltet</strong>
                                    <p>Deine native Ignore-Liste im Hotel ist derzeit leer.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                </div>
            @endif

            <div class="hp-nexus-panel" data-nexus-panel="discover" hidden id="hp-nexus-panel-discover" role="tabpanel" aria-labelledby="hp-nexus-tab-discover" tabindex="0">
                <section class="hp-nexus-card hp-nexus-card--wide">
                    <div class="hp-nexus-card__head hp-nexus-card__head--discover">
                        <div>
                            <small>COMMUNITY ENTDECKEN</small>
                            <h2>{{ $searchQuery !== '' ? 'Suchergebnisse' : 'Passende Kontakte' }}</h2>
                            <p>Empfehlungen basieren ausschließlich auf sichtbaren Profil-, Aktivitäts- und Freundschaftsinformationen.</p>
                        </div>

                        <form class="hp-nexus-discover-search" action="{{ route('community.friends.index') }}" method="GET">
                            <input type="hidden" name="tab" value="discover">
                            <input type="hidden" name="discover_mode" value="{{ $discoverMode }}">
                            <input name="q" value="{{ $searchQuery }}" maxlength="32" placeholder="Bewohnername …" autocomplete="off">
                            <button type="submit">Suchen</button>
                            @if($searchQuery !== '')
                                <a href="{{ route('community.friends.index', ['tab' => 'discover', 'discover_mode' => $discoverMode]) }}">
                                    Zurücksetzen
                                </a>
                            @endif
                        </form>
                    </div>

                    <div class="hp-nexus-discovery-summary">
                        <article>
                            <strong>{{ number_format($discoverySummary['total'], 0, ',', '.') }}</strong>
                            <span>Sichtbare Profile</span>
                        </article>
                        <article>
                            <strong>{{ number_format($discoverySummary['mutual'], 0, ',', '.') }}</strong>
                            <span>Mit gemeinsamen Freunden</span>
                        </article>
                        <article>
                            <strong>{{ number_format($discoverySummary['online'], 0, ',', '.') }}</strong>
                            <span>Gerade online</span>
                        </article>
                        <article>
                            <strong>{{ number_format($discoverySummary['new'], 0, ',', '.') }}</strong>
                            <span>Neu dabei</span>
                        </article>
                    </div>

                    <nav class="hp-nexus-discovery-modes" aria-label="Empfehlungen filtern">
                        @foreach([
                            'recommended' => ['Empfohlen', $discoverySummary['total']],
                            'mutual' => ['Gemeinsame Freunde', $discoverySummary['mutual']],
                            'online' => ['Online', $discoverySummary['online']],
                            'recent' => ['Kürzlich aktiv', $discoverySummary['recent']],
                            'new' => ['Neu dabei', $discoverySummary['new']],
                        ] as $mode => [$label, $count])
                            <a
                                class="{{ $discoverMode === $mode ? 'is-active' : '' }}"
                                href="{{ route('community.friends.index', array_filter([
                                    'tab' => 'discover',
                                    'discover_mode' => $mode,
                                    'q' => $searchQuery !== '' ? $searchQuery : null,
                                ])) }}"
                            >
                                {{ $label }}
                                <b>{{ number_format($count, 0, ',', '.') }}</b>
                            </a>
                        @endforeach
                    </nav>

                    <div class="hp-nexus-discovery-grid">
                        @forelse($discovery as $profile)
                            <article class="hp-nexus-discovery">
                                <div class="hp-nexus-discovery__topline">
                                    <span>Warum vorgeschlagen</span>
                                    <strong>{{ $profile->recommendation_primary }}</strong>
                                </div>

                                <a class="hp-nexus-discovery__avatar" href="{{ route('profile.show', $profile->username) }}">
                                    <img src="{{ $avatar($profile) }}" alt="{{ $profile->username }}" loading="lazy">
                                    <i class="{{ $profile->public_online === true ? 'is-online' : '' }}"></i>
                                </a>

                                <div class="hp-nexus-discovery__identity">
                                    <a href="{{ route('profile.show', $profile->username) }}">{{ $profile->username }}</a>
                                    <p>{{ $profile->motto ?: 'Neuer Kontakt aus der Habbo-Community.' }}</p>

                                    <div class="hp-nexus-discovery__reasons">
                                        @foreach($profile->recommendation_reasons as $reason)
                                            <span class="is-{{ $reason['type'] }}">{{ $reason['label'] }}</span>
                                        @endforeach
                                    </div>

                                    @if($profile->public_last_seen_label)
                                        <small
                                            title="Zuletzt aktiv am {{ $profile->public_last_seen->format('d.m.Y') }} um {{ $profile->public_last_seen->format('H:i') }} Uhr"
                                        >
                                            {{ $profile->public_last_seen_label }}
                                        </small>
                                    @elseif($profile->public_joined_at && $profile->is_new_member)
                                        <small>Beigetreten {{ $profile->public_joined_at->diffForHumans() }}</small>
                                    @endif
                                </div>

                                <div class="hp-nexus-discovery__actions">
                                    <form action="{{ route('profile.friend-request', $profile) }}" method="POST">
                                        @csrf
                                        <button type="submit">Anfrage senden</button>
                                    </form>
                                    @if($ignoreAvailable)
                                        <form
                                            action="{{ route('community.friends.ignored.store', $profile) }}"
                                            method="POST"
                                            data-ignore-toggle
                                            data-name="{{ $profile->username }}"
                                            data-mode="mute"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <button class="is-secondary" type="submit">Stummschalten</button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="hp-nexus-empty" style="grid-column:1/-1">
                                <i>⌕</i>
                                <strong>Keine passenden Bewohner gefunden</strong>
                                <p>
                                    @if($searchQuery !== '')
                                        Für diesen Namen und den gewählten Filter gibt es kein sichtbares passendes Profil.
                                    @elseif($discoverMode === 'mutual')
                                        Derzeit gibt es keine sichtbaren Vorschläge mit gemeinsamen Freunden.
                                    @elseif($discoverMode === 'online')
                                        Derzeit sind keine weiteren sichtbaren Bewohner online.
                                    @elseif($discoverMode === 'recent')
                                        Derzeit sind keine weiteren sichtbar kürzlich aktiven Bewohner verfügbar.
                                    @elseif($discoverMode === 'new')
                                        Derzeit gibt es keine sichtbaren neuen Community-Mitglieder.
                                    @else
                                        Aktuell stehen keine weiteren sichtbaren Empfehlungen bereit.
                                    @endif
                                </p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </section>

    @push('scripts')
        <script src="{{ asset('assets/js/hubbo-friends.js') }}?v={{ config('hubbo-prime.asset_version', '39.1.9') }}" defer></script>
    @endpush
</x-app-layout>
