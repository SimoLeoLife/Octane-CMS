@props([
    'content' => '',
])

@php
    $value = trim((string) $content);
    $containsHtml = $value !== strip_tags($value);

    $rendered = $containsHtml
        ? (string) str($value)->sanitizeHtml()
        : nl2br(e($value));
@endphp

<div {{ $attributes->class(['hp-rich-text']) }}>
    {!! $rendered !!}
</div>
