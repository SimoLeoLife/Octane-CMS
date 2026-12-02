@props([
    'title' => null,
    'subtitle' => null,
    'eyebrow' => null,
    'icon' => null,
    'variant' => null,
    'flat' => false,
])

<section {{ $attributes->merge(['class' => trim('hp-ui-card ' . ($variant ? 'hp-ui-card--' . $variant : '') . ($flat ? ' hp-ui-card--flat' : ''))]) }}>
    @if($title || $subtitle || $eyebrow || $icon || isset($actions))
        <div class="hp-ui-card__head">
            <div>
                @if($eyebrow)<span class="hp-ui-card__eyebrow">{{ $eyebrow }}</span>@endif
                @if($title)<h2 class="hp-ui-card__title">{{ $title }}</h2>@endif
                @if($subtitle)<p class="hp-ui-card__subtitle">{{ $subtitle }}</p>@endif
            </div>
            @if($icon)
                <div class="hp-ui-card__icon">{{ $icon }}</div>
            @endif
            @isset($actions)
                <div class="hp-ui-actions hp-ui-actions--end">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    {{ $slot }}
</section>
