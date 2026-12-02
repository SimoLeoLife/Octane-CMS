@props([
    'icon' => '◎',
    'title' => 'Noch nichts vorhanden',
    'text' => null,
])

<div {{ $attributes->merge(['class' => 'hp-ui-empty']) }}>
    <div>
        <div class="hp-ui-empty__icon">{{ $icon }}</div>
        <h3>{{ $title }}</h3>
        @if($text)<p>{{ $text }}</p>@endif
        {{ $slot }}
    </div>
</div>
