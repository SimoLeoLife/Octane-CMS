@php
    $quest = $card['quest'];
    $assignment = $card['assignment'];
    $isFocus = ($variant ?? 'standard') === 'focus';
@endphp

<article
    class="hp-quest-card hp-origins-accent--{{ $quest->accent }} {{ $isFocus ? 'is-focus' : '' }} is-{{ $card['status'] }}"
>
    <header class="hp-quest-card__head">
        <span class="hp-quest-card__icon">
            @if(trim((string) $quest->icon_url) !== '')
                <img
                    src="{{ $quest->icon_url }}"
                    alt=""
                    loading="lazy"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                >
                <i style="display:none">
                    {{ $quest->icon ?: '◆' }}
                </i>
            @else
                <i>{{ $quest->icon ?: '◆' }}</i>
            @endif
        </span>

        <span class="hp-quest-card__status is-{{ $card['status'] }}">
            {{ $card['status_label'] }}
        </span>
    </header>

    <div class="hp-quest-card__meta">
        <span>{{ $card['period_label'] }}</span>
        <span>{{ $quest->category }}</span>
    </div>

    <h3>{{ $quest->title }}</h3>
    <p>{{ $quest->description }}</p>

    <div class="hp-quest-card__metric">
        <small>{{ $card['metric_label'] }}</small>
        <strong>
            {{ number_format($card['progress'], 0, ',', '.') }}
            /
            {{ number_format($card['target'], 0, ',', '.') }}
        </strong>
    </div>

    <div class="hp-quest-progress">
        <i style="width: {{ $card['percentage'] }}%"></i>
    </div>

    <div class="hp-quest-card__progress-label">
        <span>{{ $card['percentage'] }}% erreicht</span>
        <small>
            Ende:
            {{ $card['period_end']->format('d.m. H:i') }}
        </small>
    </div>

    <div class="hp-quest-card__rewards">
        @forelse($card['reward_items'] as $item)
            <span>
                <i>{{ $item['icon'] }}</i>
                <b>{{ $item['value'] }}</b>
                <small>{{ $item['label'] }}</small>
            </span>
        @empty
            <span class="is-empty">
                Noch keine Belohnung konfiguriert
            </span>
        @endforelse
    </div>

    <footer class="hp-quest-card__footer">
        @guest
            <a href="{{ route('login') }}">
                Anmelden und starten
            </a>
        @else
            @if($card['can_claim'])
                <form
                    action="{{ route('quests.claim', $assignment) }}"
                    method="POST"
                    data-quest-claim-form
                >
                    @csrf
                    <button type="submit">
                        Belohnung abholen
                    </button>
                </form>
            @elseif($card['status'] === 'claimed')
                <span class="is-complete">
                    ✓ Belohnung abgeholt
                </span>
            @elseif($card['status'] === 'unavailable')
                <span class="is-unavailable">
                    Datenquelle nicht verfügbar
                </span>
            @else
                <span>Im Hotel weiterspielen</span>
            @endif
        @endguest
    </footer>
</article>
