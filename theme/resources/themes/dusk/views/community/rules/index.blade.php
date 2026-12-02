<x-app-layout>
    @push('title', 'Regelwerk')

    @php
        $updatedLabel = $lastUpdated ? \Illuminate\Support\Carbon::parse($lastUpdated)->format('d.m.Y') : 'heute';
        $supportUrl = auth()->check()
            ? (\Illuminate\Support\Facades\Route::has('help-center.ticket.create') ? route('help-center.ticket.create') : route('help-center.index'))
            : (\Illuminate\Support\Facades\Route::has('help-center.ticket.login') ? route('help-center.ticket.login') : route('help-center.index'));

        $cleanRuleText = static function ($value) {
            $text = (string) $value;
            return str_ireplace(
                ['Habbo Retros', 'Habbo Retro', 'Habbo Hotel', 'Habbo', 'credits', 'credit', 'Credits', 'Credit'],
                ['fremde Hotels/Retroprojekte', 'fremde Hotels/Retroprojekte', 'Habbo Hotel', 'Habbo', 'Taler', 'Taler', 'Taler', 'Taler'],
                $text
            );
        };

        $categoryTitle = static function ($name) use ($cleanRuleText) {
            $name = trim($cleanRuleText($name));
            return match (mb_strtolower($name)) {
                'general rules' => 'Allgemeine Regeln',
                'account rules' => 'Account & Sicherheit',
                'hotel' => 'Hotel & Räume',
                default => $name,
            };
        };

        $categoryDescription = static function ($category) use ($cleanRuleText) {
            $name = mb_strtolower((string) $category->name);
            $description = trim($cleanRuleText($category->description ?? ''));

            if (str_contains($name, 'general rules')) {
                return 'Grundregeln für faires Verhalten, Sicherheit und respektvollen Umgang.';
            }

            if (str_contains($name, 'account rules')) {
                return 'Regeln rund um Accounts, Datenschutz, Sperren und faire Nutzung.';
            }

            if ($name === 'hotel') {
                return 'Regeln für Hotelbetrieb, Räume, Support, Meldungen und technische Fairness.';
            }

            return $description ?: 'Regeln und Hinweise für diesen Bereich.';
        };
    @endphp

    <div class="hp-rulebook-bg" aria-hidden="true"></div>

    <section class="hp-rulebook" data-rulebook>
        <div class="hp-rulebook-hero">
            <div class="hp-rulebook-hero__content">
                <span class="hp-rulebook-kicker">v38.8 Alliance</span>
                <h1>Das Habbo Regelwerk</h1>
                <p>Klare Regeln, faire Entscheidungen und ein sicherer Ort für die gesamte Community.</p>

                <div class="hp-rulebook-hero__actions">
                    <a href="#rules-list" class="hp-rulebook-btn hp-rulebook-btn--primary">Regeln ansehen</a>
                    <a href="{{ $supportUrl }}" class="hp-rulebook-btn hp-rulebook-btn--ghost">Verstoß melden</a>
                </div>
            </div>

            <div class="hp-rulebook-hero__panel" aria-label="Regelwerk-Status">
                <div>
                    <strong>{{ $categories->count() }}</strong>
                    <span>Kategorien</span>
                </div>
                <div>
                    <strong>{{ $rulesCount }}</strong>
                    <span>aktive Regeln</span>
                </div>
                <div>
                    <strong>{{ $updatedLabel }}</strong>
                    <span>letzte Prüfung</span>
                </div>
            </div>
        </div>

        <div class="hp-rulebook-toolbar">
            <label class="hp-rulebook-search">
                <span>Regeln durchsuchen</span>
                <input type="search" placeholder="z. B. Beleidigung, Betrug, Account, Taler, Räume, Support, Sperre" data-rule-search>
            </label>

            <div class="hp-rulebook-jump" aria-label="Kategorien">
                @forelse($categories as $category)
                    <a href="#category-{{ $category->id }}">{{ $categoryTitle($category->name) }}</a>
                @empty
                    <span>Keine Kategorien vorhanden</span>
                @endforelse
            </div>
        </div>

        <div class="hp-rulebook-layout" id="rules-list">
            <aside class="hp-rulebook-sidebar" aria-label="Regelwerk-Übersicht">
                <strong>Habbo Regelwerk</strong>
                <p>Alle wichtigen Regeln für ein faires, sicheres und respektvolles Miteinander im Hotel.</p>

                <div class="hp-rulebook-principles">
                    <span>Fair bleiben</span>
                    <span>Niemanden gefährden</span>
                    <span>Team-Anweisungen beachten</span>
                    <span>Keine Vorteile erschleichen</span>
                </div>
            </aside>

            <div class="hp-rulebook-categories">
                @forelse($categories as $category)
                    @php
                        $categoryIcon = $category->icon ?: '§';
                        $displayCategoryName = $categoryTitle($category->name);
                        $displayCategoryDescription = $categoryDescription($category);
                    @endphp

                    <article class="hp-rulebook-category" id="category-{{ $category->id }}" data-rule-category>
                        <header>
                            <div class="hp-rulebook-category__icon">{{ $categoryIcon }}</div>
                            <div>
                                <span>Kategorie</span>
                                <h2>{{ $displayCategoryName }}</h2>
                                <p>{{ $displayCategoryDescription }}</p>
                            </div>
                        </header>

                        <div class="hp-rulebook-rules">
                            @forelse($category->rules as $rule)
                                @php
                                    $severity = $rule->severity ?: 'normal';
                                    $severityLabel = match($severity) {
                                        'critical' => 'Streng',
                                        'important' => 'Wichtig',
                                        'warning' => 'Hinweis',
                                        default => 'Regel',
                                    };
                                    $ruleText = $cleanRuleText($rule->rule);
                                    $summary = $cleanRuleText($rule->short_summary ?? '');
                                    $keywords = $cleanRuleText($rule->search_keywords ?? '');
                                    $searchText = strtolower(trim($displayCategoryName . ' ' . $displayCategoryDescription . ' ' . $rule->paragraph . ' ' . $ruleText . ' ' . $summary . ' ' . $keywords));
                                @endphp

                                <section class="hp-rulebook-rule hp-rulebook-rule--{{ $severity }}" data-rule-item data-rule-text="{{ $searchText }}">
                                    <div class="hp-rulebook-rule__number">{{ $rule->paragraph }}</div>
                                    <div class="hp-rulebook-rule__content">
                                        <div class="hp-rulebook-rule__meta">
                                            <span>{{ $severityLabel }}</span>
                                        </div>
                                        <p>{{ $ruleText }}</p>
                                    </div>
                                </section>
                            @empty
                                <div class="hp-rulebook-empty">
                                    In dieser Kategorie sind noch keine aktiven Regeln hinterlegt.
                                </div>
                            @endforelse
                        </div>
                    </article>
                @empty
                    <div class="hp-rulebook-empty hp-rulebook-empty--large">
                        <strong>Regelwerk noch nicht befüllt</strong>
                        <p>Lege im Housekeeping Regelkategorien und Regeln an, damit sie hier erscheinen.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            (() => {
                const root = document.querySelector('[data-rulebook]');
                if (!root) return;

                const search = root.querySelector('[data-rule-search]');
                const items = Array.from(root.querySelectorAll('[data-rule-item]'));
                const categories = Array.from(root.querySelectorAll('[data-rule-category]'));

                if (!search) return;

                search.addEventListener('input', () => {
                    const term = search.value.trim().toLowerCase();

                    items.forEach((item) => {
                        const visible = !term || (item.dataset.ruleText || '').includes(term);
                        item.hidden = !visible;
                    });

                    categories.forEach((category) => {
                        const visibleItems = category.querySelectorAll('[data-rule-item]:not([hidden])').length;
                        category.hidden = !!term && visibleItems === 0;
                    });
                });
            })();
        </script>
    @endpush
</x-app-layout>
