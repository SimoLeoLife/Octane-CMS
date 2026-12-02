@props([
    'variant' => 'success',
    'icon' => '●',
    'title' => null,
])

<div {{ $attributes->merge(['class' => 'hp-ui-alert hp-ui-alert--' . $variant]) }}>
    <div class="hp-ui-alert__icon">{{ $icon }}</div>
    <div>
        @if($title)<strong>{{ $title }}</strong>@endif
        <span>{{ $slot }}</span>
    </div>
</div>
