@props([
    'href' => null,
    'variant' => 'primary',
    'size' => null,
    'full' => false,
    'type' => 'button',
])
@php
    $class = 'hp-ui-button hp-ui-button--' . $variant;
    if ($size) $class .= ' hp-ui-button--' . $size;
    if ($full) $class .= ' hp-ui-button--full';
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
