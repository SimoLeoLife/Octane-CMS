@props([
    'name',
    'title' => null,
])

<div class="hp-ui-modal-backdrop" data-hp-modal="{{ $name }}">
    <div {{ $attributes->merge(['class' => 'hp-ui-modal']) }}>
        <div class="hp-ui-modal__head">
            @if($title)<h2>{{ $title }}</h2>@endif
            <button type="button" class="hp-ui-modal__close" data-hp-modal-close>×</button>
        </div>
        {{ $slot }}
    </div>
</div>
