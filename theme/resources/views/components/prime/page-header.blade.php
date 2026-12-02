@props([
    'title',
    'subtitle' => null,
    'kicker' => null,
])

<header {{ $attributes->merge(['class' => 'hp-page-header']) }}>
    <div>
        @if($kicker)<span class="hp-page-header__kicker">{{ $kicker }}</span>@endif
        <h1 class="hp-page-header__title">{{ $title }}</h1>
        @if($subtitle)<p class="hp-page-header__text">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)
        <div class="hp-page-header__actions">{{ $actions }}</div>
    @endisset
</header>
