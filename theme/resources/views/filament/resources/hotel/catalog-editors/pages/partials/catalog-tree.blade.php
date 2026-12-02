@php
    /** @var \Illuminate\Support\Collection $children */
    $children = $this->pagesByParent->get($parentId, collect());
    $iconService = app(\App\Services\Catalog\FurniIconService::class);
@endphp

@if ($children->isNotEmpty())
    <ul
        @class([
            'catalog-tree-list hp-hk-catalog-tree-list',
            'is-nested' => $depth > 0,
        ])
        data-parent-id="{{ $parentId }}"
    >
        @foreach ($children as $page)
            @php
                $hasChildren = $this->pagesByParent->has($page->id);
                $isOpen = $this->isInitiallyOpen($page->id);
                $isActive = $this->selectedPageId === $page->id;
            @endphp

            <li
                data-id="{{ $page->id }}"
                data-page-id="{{ $page->id }}"
                @class([
                    'catalog-tree-item',
                    'has-children' => $hasChildren,
                    'is-open' => $hasChildren && $isOpen,
                ])
            >
                <div
                    @class([
                        'hp-hk-catalog-tree-row',
                        'is-active' => $isActive,
                    ])
                    data-tree-row
                >
                    <span
                        class="catalog-drag-handle hp-hk-catalog-drag-handle"
                        title="Ziehen, um die Seite zu verschieben"
                    >
                        <x-filament::icon icon="heroicon-m-bars-3" />
                    </span>

                    @if ($hasChildren)
                        <button
                            type="button"
                            class="catalog-tree-toggle hp-hk-catalog-tree-toggle"
                            aria-label="Unterseiten ein- oder ausklappen"
                        >
                            <x-filament::icon
                                icon="heroicon-m-chevron-right"
                                class="catalog-tree-chevron"
                            />
                        </button>
                    @else
                        <span class="hp-hk-catalog-tree-spacer"></span>
                    @endif

                    <img
                        src="{{ $iconService->pageIcon($page->icon_image) }}"
                        alt="Katalogsymbol: {{ $page->caption }}"
                        loading="lazy"
                        class="hp-hk-catalog-tree-icon hp-pixelated"
                        onerror="this.onerror=null;this.src='{{ asset('assets/images/housekeeping/catalog-page-fallback.svg') }}'"
                    />

                    <button
                        type="button"
                        wire:click="selectPage({{ $page->id }})"
                        class="hp-hk-catalog-tree-label"
                        title="{{ $page->caption }}"
                    >
                        {{ $page->caption }}
                    </button>
                </div>

                @if ($hasChildren)
                    @include('filament.resources.hotel.catalog-editors.pages.partials.catalog-tree', [
                        'parentId' => $page->id,
                        'depth' => $depth + 1,
                    ])
                @endif
            </li>
        @endforeach
    </ul>
@endif
