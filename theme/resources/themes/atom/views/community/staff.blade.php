<x-app-layout>
    @push('title', __('Team'))

    @php
        $teamGroups = $employees->filter(fn ($group) => $group->users->count() > 0)->values();
        $allMembers = $teamGroups->flatMap(fn ($group) => $group->users->map(function ($user) use ($group) {
            $user->hp_group_name = $group->rank_name;
            $user->hp_group_color = $group->staff_color ?: '#8edb32';
            $user->hp_group_badge = $group->badge;
            $user->hp_group_description = $group->job_description;
            return $user;
        }))->values();
        $onlineCount = $allMembers->where('online', true)->count();
        $groupCount = max($teamGroups->count(), 1);
        $hotelName = setting('hotel_name', 'Habbo');
        $avatarImager = setting('avatar_imager');
    @endphp

    <div class="col-span-12">
        <section class="hp-team-page hp-team-page--premium" data-team-page>
            <div class="hp-team-hero hp-team-hero--premium">
                <div class="hp-team-hero__copy">
                    <span class="hp-team-kicker"><i></i> Unser Team</span>
                    <h1>Die Menschen hinter <b>{{ $hotelName }} Prime</b></h1>
                    <p>Unser Team arbeitet jeden Tag daran, dir das beste Habbo-Erlebnis zu bieten. Lerne die kreativen Köpfe, helfenden Hände und engagierten Mitglieder kennen.</p>

                    <div class="hp-team-stats" aria-label="Team Statistiken">
                        <div><span>👥</span><strong>{{ $allMembers->count() }}</strong><small>Teammitglieder</small></div>
                        <div><span>⚙️</span><strong>{{ $groupCount }}</strong><small>Abteilungen</small></div>
                        <div><span>💜</span><strong>4.250+</strong><small>Spieler unterstützt</small></div>
                        <div><span>⭐</span><strong>24/7</strong><small>Für euch da</small></div>
                    </div>
                </div>
                <div class="hp-team-hero__art" aria-hidden="true"></div>
            </div>

            <div class="hp-team-tabs" role="tablist" aria-label="Team Kategorien">
                <button type="button" class="is-active" data-team-filter="all"><i>👥</i> Alle Teammitglieder <span>{{ $allMembers->count() }}</span></button>
                @foreach ($teamGroups as $group)
                    @php
                        $groupSlug = Str::slug($group->rank_name);
                        $groupOnlineCount = $group->users->where('online', true)->count();
                    @endphp
                    <button type="button" data-team-filter="{{ $groupSlug }}" style="--team-color: {{ $group->staff_color ?: '#8edb32' }}">
                        @php $tabIcon = str_contains(Str::lower($group->rank_name), 'management') ? '👑' : (str_contains(Str::lower($group->rank_name), 'admin') ? '🛡️' : (str_contains(Str::lower($group->rank_name), 'moder') ? '🧙' : (str_contains(Str::lower($group->rank_name), 'guide') ? '📖' : (str_contains(Str::lower($group->rank_name), 'support') ? '🎧' : (str_contains(Str::lower($group->rank_name), 'event') ? '📅' : '🏅'))))); @endphp<i>{{ $tabIcon }}</i> {{ $group->rank_name }} <span>{{ $group->users->count() }}</span>
                        @if($groupOnlineCount > 0)
                            <small>{{ $groupOnlineCount }} online</small>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="hp-team-toolbar">
                <label class="hp-team-search">
                    <span>Suche</span>
                    <input type="search" data-team-search placeholder="Nach Mitarbeitern suchen...">
                    <i>⌕</i>
                </label>

                <div class="hp-team-toolbar__actions">
                    <label class="hp-team-select">
                        <span>Rang filtern</span>
                        <select data-team-select>
                            <option value="all">Alle Teams</option>
                            @foreach ($teamGroups as $group)
                                <option value="{{ Str::slug($group->rank_name) }}">{{ $group->rank_name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <button type="button" class="hp-team-online-toggle" data-team-online aria-pressed="false">
                        <span></span> Online zuerst
                    </button>
                </div>
            </div>

            <div class="hp-team-groups">
                @forelse ($teamGroups as $group)
                    @php
                        $slug = Str::slug($group->rank_name);
                        $accent = $group->staff_color ?: '#8edb32';
                        $groupOnline = $group->users->where('online', true)->count();
                    @endphp

                    <section class="hp-team-group" data-team-group="{{ $slug }}" style="--team-color: {{ $accent }}">
                        <header class="hp-team-group__head">
                            <div>
                                @php
                                    $rankKey = Str::lower($group->rank_name);
                                    $rankIcon = str_contains($rankKey, 'management') ? '👑' : (str_contains($rankKey, 'admin') ? '🛡️' : (str_contains($rankKey, 'moder') ? '🧙' : (str_contains($rankKey, 'guide') ? '📖' : (str_contains($rankKey, 'support') ? '🎧' : (str_contains($rankKey, 'event') ? '📅' : '🏅')))));
                                @endphp
                                <span>{{ $rankIcon }}</span>
                                <h2>{{ $group->rank_name }}</h2>
                                <small>{{ $group->users->count() }}</small>
                            </div>
                            <button type="button" aria-label="Vorherige Teammitglieder">‹</button>
                            <button type="button" aria-label="Nächste Teammitglieder">›</button>
                        </header>

                        <div class="hp-team-grid">
                            @foreach ($group->users->sortByDesc('online') as $staff)
                                <article class="hp-team-card hp-team-card--premium hp-team-card--mockup" data-team-card data-team="{{ $slug }}" data-online="{{ $staff->online ? '1' : '0' }}" data-name="{{ Str::lower($staff->username . ' ' . $staff->motto . ' ' . $group->rank_name) }}">
                                    <div class="hp-team-card__avatar-wrap">
                                        <div class="hp-team-card__avatar">
                                            <img src="{{ $avatarImager }}{{ $staff->look }}&direction=2&head_direction=3&gesture=sml&action=wav&size=l" alt="{{ $staff->username }}">
                                        </div>
                                        <div class="hp-team-card__socials" aria-label="Kontaktmöglichkeiten">
                                            <a href="#" title="Discord" aria-label="Discord" class="hp-team-social hp-team-social--discord">∞</a>
                                            <a href="{{ route('profile.show', $staff->username) }}" title="Nachricht" aria-label="Nachricht" class="hp-team-social hp-team-social--mail">✉</a>
                                        </div>
                                    </div>

                                    <div class="hp-team-card__body">
                                        <div class="hp-team-card__title">
                                            <h3>{{ $staff->username }} <span>{{ $rankIcon }}</span></h3>
                                            <strong>{{ $group->rank_name }}</strong>
                                        </div>

                                        <p>„{{ Str::limit($staff->motto ?: 'Für ein besseres Habbo-Erlebnis.', 82) }}“</p>

                                        <div class="hp-team-card__meta">
                                            <span class="{{ $staff->online ? 'is-online' : 'is-offline' }}"><i></i>{{ $staff->online ? 'Online' : 'Offline' }}</span>
                                            <span>📅 Seit {{ optional($staff->created_at)->format('d.m.Y') ?: '01.01.2024' }}</span>
                                        </div>

                                        <a class="hp-team-card__profile" href="{{ route('profile.show', $staff->username) }}">Profil ansehen</a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="hp-team-empty">
                        <strong>Noch keine Teammitglieder gefunden</strong>
                        <p>Sobald Teammitglieder eingetragen sind, erscheinen sie hier automatisch.</p>
                    </div>
                @endforelse
            </div>

            <div class="hp-team-empty hp-team-empty--search" data-team-empty hidden>
                <strong>Keine passenden Teammitglieder gefunden</strong>
                <p>Ändere deine Suche oder wähle eine andere Abteilung.</p>
            </div>
        </section>
    </div>

    @push('javascript')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const page = document.querySelector('[data-team-page]');
                if (!page) return;

                const groups = Array.from(page.querySelectorAll('[data-team-group]'));
                const tabs = Array.from(page.querySelectorAll('[data-team-filter]'));
                const search = page.querySelector('[data-team-search]');
                const select = page.querySelector('[data-team-select]');
                const onlineToggle = page.querySelector('[data-team-online]');
                const empty = page.querySelector('[data-team-empty]');
                let activeTeam = 'all';
                let onlineFirst = false;

                const apply = () => {
                    const term = (search?.value || '').trim().toLowerCase();
                    let totalVisible = 0;

                    groups.forEach(group => {
                        let visibleInGroup = 0;
                        const groupCards = Array.from(group.querySelectorAll('[data-team-card]'));

                        groupCards.forEach(card => {
                            const matchesTeam = activeTeam === 'all' || card.dataset.team === activeTeam;
                            const matchesSearch = !term || (card.dataset.name || '').includes(term);
                            const visible = matchesTeam && matchesSearch;
                            card.hidden = !visible;
                            if (visible) {
                                visibleInGroup++;
                                totalVisible++;
                            }
                        });

                        group.hidden = visibleInGroup === 0;

                        if (onlineFirst) {
                            const grid = group.querySelector('.hp-team-grid');
                            groupCards
                                .sort((a, b) => Number(b.dataset.online) - Number(a.dataset.online))
                                .forEach(card => grid.appendChild(card));
                        }
                    });

                    if (empty) empty.hidden = totalVisible !== 0;
                };

                tabs.forEach(tab => tab.addEventListener('click', () => {
                    activeTeam = tab.dataset.teamFilter;
                    tabs.forEach(item => item.classList.toggle('is-active', item === tab));
                    if (select) select.value = activeTeam;
                    apply();
                }));

                select?.addEventListener('change', () => {
                    activeTeam = select.value;
                    tabs.forEach(item => item.classList.toggle('is-active', item.dataset.teamFilter === activeTeam));
                    apply();
                });

                search?.addEventListener('input', apply);
                onlineToggle?.addEventListener('click', () => {
                    onlineFirst = !onlineFirst;
                    onlineToggle.setAttribute('aria-pressed', onlineFirst ? 'true' : 'false');
                    onlineToggle.classList.toggle('is-active', onlineFirst);
                    apply();
                });
            });
        </script>
    @endpush
</x-app-layout>
