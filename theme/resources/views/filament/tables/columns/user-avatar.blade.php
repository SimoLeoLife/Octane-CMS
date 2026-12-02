<div class="hp-hk-avatar-crop">
    <img
        loading="lazy"
        src="{{ $column->getAvatarUrl() }}"
        alt="Avatar von {{ $column->getRecord()->username ?? 'Bewohner' }}"
    />
</div>
