@props([
    'icon' => '●',
    'value' => '0',
    'label' => null,
])

<div {{ $attributes->merge(['class' => 'hp-ui-stat']) }}>
    <div class="hp-ui-stat__icon">{{ $icon }}</div>
    <div>
        <strong>{{ $value }}</strong>
        @if($label)<span>{{ $label }}</span>@endif
    </div>
</div>
