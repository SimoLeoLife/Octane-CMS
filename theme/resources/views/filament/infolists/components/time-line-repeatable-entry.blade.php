@php
    $isContained = $isContained();
@endphp
<div
    x-data="{}"
    x-load-css="[@js(\Filament\Support\Facades\FilamentAsset::getStyleHref('activitylog-styles', package: 'rmsramos/activitylog'))]"
></div>

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    <div
        {{
            $attributes
                ->merge(['id' => $getId()], escape: false)
                ->merge($getExtraAttributes(), escape: false)
                ->class([
                    'fi-in-repeatable hp-hk-timeline',
                    'fi-contained' => $isContained,
                ])
        }}
    >
        @if (count($childComponentContainers = $getChildComponentContainers()))
            <ol class="hp-hk-timeline-list">
                <x-filament-schemas::grid
                    :default="$getGridColumns('default')"
                    :sm="$getGridColumns('sm')"
                    :md="$getGridColumns('md')"
                    :lg="$getGridColumns('lg')"
                    :xl="$getGridColumns('xl')"
                    :two-xl="$getGridColumns('2xl')"
                    class="gap-2"
                >
                    @foreach ($childComponentContainers as $container)
                        <li
                            @class([
                                'hp-hk-timeline-item fi-in-repeatable-item block',
                                'is-contained' => $isContained,
                            ])
                        >
                            {{ $container }}
                        </li>
                    @endforeach
                </x-filament-schemas::grid>
            </ol>
        @elseif (($placeholder = $getPlaceholder()) !== null)
            <div class="hp-hk-timeline-placeholder">
                {{ $placeholder }}
            </div>
        @endif
    </div>
</x-dynamic-component>
