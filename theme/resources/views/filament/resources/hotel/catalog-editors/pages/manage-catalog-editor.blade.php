<x-filament-panels::page class="!max-w-full">


    <div
        class="hp-hk-catalog-workspace"
        x-data="{
            init() {
                this._key = (e) => {
                    if (e.target.matches('input, textarea, [contenteditable]')) return;
                    const search = this.$el.querySelector('input[type=search]');
                    if (e.key === '/') { e.preventDefault(); search?.focus(); }
                    else if (e.key === 'Escape' && search?.value) {
                        search.value = '';
                        search.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                };
                document.addEventListener('keydown', this._key);
            },
            destroy() { document.removeEventListener('keydown', this._key); },
        }"
    >
        <aside class="hp-hk-catalog-tree">
            <x-filament::input.wrapper>
                <x-filament::input
                    type="search"
                    wire:model.live.debounce.300ms="searchTerm"
                    placeholder="Seiten oder Möbelstücke suchen …"
                />
                @if ($searchTerm !== '')
                    <x-slot name="suffix">
                        <button
                            type="button"
                            wire:click="clearSearch"
                            class="hp-hk-catalog-search-clear"
                            title="Suche leeren"
                        >
                            <x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" />
                        </button>
                    </x-slot>
                @endif
            </x-filament::input.wrapper>

            <nav
                class="hp-hk-catalog-tree__scroll"
                aria-label="Katalogbaum"
                x-data="catalogTree"
                x-init="init()"
                wire:ignore.self
            >
                @include('filament.resources.hotel.catalog-editors.pages.partials.catalog-tree', [
                    'parentId' => -1,
                    'depth'    => 0,
                ])
            </nav>

            @once
                @push('scripts')
                <script>
                    // Tree is server-rendered once; everything after (toggle, drag,
                    // hover-expand) is client-side so Livewire morphs can't kill
                    // an in-flight drag. Only structural changes round-trip.
                    document.addEventListener('alpine:init', () => {
                        Alpine.data('catalogTree', () => ({
                            sortables: [],
                            hoverTimer: null,
                            hoverLi: null,
                            isDragging: false,

                            init() {
                                this._attachMissingSortables();

                                // morph.updated fires per DOM node; on a deep tree that
                                // ran the remount logic thousands of times per cycle.
                                // Coalesce to a single trailing call per tick.
                                this._remountScheduled = false;
                                const scheduleRemount = () => {
                                    if (this._remountScheduled) return;
                                    this._remountScheduled = true;
                                    queueMicrotask(() => {
                                        this._remountScheduled = false;
                                        this._attachMissingSortables();
                                    });
                                };
                                Livewire.hook('morph.updated', ({ el }) => {
                                    if (this.$el.contains(el)) scheduleRemount();
                                });

                                this.$el.addEventListener('click', (e) => {
                                    const btn = e.target.closest('.catalog-tree-toggle');
                                    if (!btn) return;
                                    e.preventDefault();
                                    e.stopPropagation();
                                    const li = btn.closest('li.catalog-tree-item');
                                    if (li) li.classList.toggle('is-open');
                                });
                            },

                            destroy() {
                                this.sortables.forEach((s) => { try { s.destroy(); } catch (e) {} });
                                this.sortables = [];
                                this._cancelHoverExpand();
                            },

                            // Skips lists that already have a Sortable. Touching an
                            // active Sortable during a drag kills the drag mid-flight.
                            _attachMissingSortables() {
                                if (typeof Sortable === 'undefined') return;

                                this.sortables = this.sortables.filter((s) => {
                                    if (s.el?.isConnected) return true;
                                    try { s.destroy(); } catch (e) {}
                                    return false;
                                });

                                this.$el.querySelectorAll('ul.catalog-tree-list').forEach((ul) => {
                                    if (Sortable.get(ul)) return;
                                    this.sortables.push(new Sortable(ul, {
                                        group: 'catalog-pages',
                                        handle: '.catalog-drag-handle',
                                        animation: 150,
                                        ghostClass: 'opacity-40',
                                        chosenClass: 'ring-2',
                                        fallbackOnBody: true,
                                        invertSwap: true,
                                        emptyInsertThreshold: 12,
                                        onStart: () => {
                                            this.isDragging = true;
                                            this.$el.classList.add('is-dragging');
                                        },
                                        onMove: (evt) => this._onMove(evt),
                                        onEnd: (evt) => {
                                            this.isDragging = false;
                                            this.$el.classList.remove('is-dragging');
                                            this._cancelHoverExpand();
                                            this._onDrop(evt);
                                        },
                                    }));
                                });
                            },

                            _onDrop(evt) {
                                const movedId = parseInt(evt.item.dataset.id, 10);
                                const newParent = parseInt(evt.to.dataset.parentId, 10);
                                if (!Number.isFinite(movedId) || !Number.isFinite(newParent)) return;
                                this.$wire.movePage(movedId, newParent, evt.newIndex);
                            },

                            _onMove(evt) {
                                const li = evt.related?.closest?.('li.catalog-tree-item');
                                if (!li) { this._cancelHoverExpand(); return true; }

                                if (li === this.hoverLi) return true;

                                this._cancelHoverExpand();
                                this.hoverLi = li;
                                li.classList.add('is-hover-target');

                                if (li.classList.contains('has-children') && ! li.classList.contains('is-open')) {
                                    this.hoverTimer = setTimeout(() => {
                                        // Client-side toggle keeps the dragged DOM node alive.
                                        li.classList.add('is-open');
                                        this._attachMissingSortables();
                                    }, 450);
                                }

                                return true;
                            },

                            _cancelHoverExpand() {
                                if (this.hoverTimer) clearTimeout(this.hoverTimer);
                                this.hoverTimer = null;
                                if (this.hoverLi) this.hoverLi.classList.remove('is-hover-target');
                                this.hoverLi = null;
                            },
                        }));
                    });
                </script>
                @endpush
            @endonce
        </aside>

        <section class="hp-hk-catalog-stage">
            @if ($this->selectedPage)
                <header class="hp-hk-catalog-stage__head">
                    <nav aria-label="Katalogpfad" class="hp-hk-catalog-breadcrumb">
                        @foreach ($this->breadcrumb as $i => $crumb)
                            @if ($i > 0)
                                <x-filament::icon icon="heroicon-m-chevron-right" class="h-3 w-3" />
                            @endif
                            <button
                                type="button"
                                wire:click="selectPage({{ $crumb->id }})"
                                class="hp-hk-catalog-breadcrumb__link"
                            >
                                {{ $crumb->caption }}
                            </button>
                        @endforeach
                    </nav>
                    <div class="hp-hk-catalog-stage__titlebar">
                        <h2 class="hp-hk-catalog-stage__title">
                            {{ $this->selectedPage->caption }}
                        </h2>
                        <div class="hp-hk-catalog-stage__actions">
                            {{ $this->editPageAction }}
                            {{ $this->resetSpacingAction }}
                            {{ $this->sortAlphabeticallyAction }}
                        </div>
                    </div>
                </header>

                @if ($this->lockedItems->isNotEmpty())
                    <div class="hp-hk-catalog-warning">
                        <p class="hp-hk-catalog-warning__title">
                            {{ $this->lockedItems->count() }} gesperrte Möbelstücke auf dieser Seite
                        </p>
                        <p class="hp-hk-catalog-warning__copy">
                            Möbelstücke mit <code class="hp-hk-inline-code">order_number = -1</code> sind von der Sortierung ausgeschlossen. Entsperre sie, um sie wieder einzubeziehen.
                        </p>
                        <ul class="hp-hk-catalog-warning__items">
                            @foreach ($this->lockedItems as $locked)
                                <li class="hp-hk-catalog-warning__item">
                                    <span class="hp-hk-catalog-warning__code">{{ $locked->catalog_name }}</span>
                                    <button
                                        type="button"
                                        wire:click="unlockItem({{ $locked->id }})"
                                        class="hp-hk-catalog-warning__unlock"
                                        title="Entsperren"
                                    >
                                        <x-filament::icon icon="heroicon-m-lock-open" class="h-3 w-3" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="hp-hk-catalog-stage__table">
                    {{ $this->table }}
                </div>
            @else
                <div class="hp-hk-catalog-empty">
                    <x-filament::icon icon="heroicon-o-rectangle-stack" class="hp-hk-catalog-empty__icon" />
                    <h2 class="hp-hk-catalog-stage__title">Katalogseite auswählen</h2>
                    <p class="hp-hk-catalog-empty__copy">
                        Wähle links eine Katalogseite aus, um deren Möbelstücke anzuzeigen und zu bearbeiten. Seiten und Möbelstücke lassen sich anschließend per Drag-and-drop neu anordnen.
                    </p>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
