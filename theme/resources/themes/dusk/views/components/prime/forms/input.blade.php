@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'icon' => null,
    'help' => null,
    'required' => false,
])
@php
    $id = $attributes->get('id') ?? $name;
@endphp

<div class="hp-ui-field">
    @if($label)
        <label class="hp-ui-label" for="{{ $id }}">
            <span>{{ $label }}</span>
            @if($required)<small>Pflichtfeld</small>@endif
        </label>
    @endif
    <div class="hp-ui-input-wrap">
        @if($icon)<span class="hp-ui-input-icon">{{ $icon }}</span>@endif
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            {{ $attributes->except('id')->merge(['class' => 'hp-ui-input']) }}
        >
    </div>
    @error($name)<small class="hp-ui-field-error">{{ $message }}</small>@enderror
    @if($help)<small class="hp-ui-help">{{ $help }}</small>@endif
</div>
