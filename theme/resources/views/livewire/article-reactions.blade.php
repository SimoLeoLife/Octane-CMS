<div class="hp-reactions-root" wire:keydown.escape.window="closeModal">
    @php
        $emojiFor = function ($name) {
            $emojiMap = ['like' => '👍', 'love' => '❤️', 'heart' => '❤️', 'fire' => '🔥', 'laugh' => '😂', 'wow' => '😮', 'sad' => '😢', 'angry' => '😡', 'smile' => '😊', 'happy' => '😄', 'cool' => '😎', 'party' => '🎉', 'star' => '⭐', 'thumbsup' => '👍', 'thumbsdown' => '👎', 'rainbow' => '🌈', 'crown' => '👑', 'gift' => '🎁', 'idea' => '💡', 'clap' => '👏', 'eyes' => '👀'];
            $key = strtolower((string) $name);
            return $emojiMap[$key] ?? ['👍','❤️','🔥','😂','😮','🎉','⭐'][abs(crc32($key)) % 7];
        };
    @endphp
    <style>
        .hp-reactions-root{display:block;position:relative;z-index:80;overflow:visible}
        .hp-reactions-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
        .hp-reaction-chip{height:34px;min-width:54px;padding:0 12px;border:1px solid rgba(255,255,255,.075);border-radius:12px;background:rgba(255,255,255,.04);color:#f7fbf3;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-weight:950;cursor:pointer;transition:.2s ease}
        .hp-reaction-chip:hover{transform:translateY(-2px);border-color:rgba(148,223,53,.22);background:rgba(148,223,53,.065)}
        .hp-reaction-chip.is-active{background:rgba(148,223,53,.09);border-color:rgba(148,223,53,.22)}
        .hp-reaction-emoji{font-size:20px;line-height:1}
        .hp-reaction-picker{position:relative;display:inline-flex;align-items:center;flex:0 0 auto;z-index:120}
        .hp-reaction-add{height:34px;padding:0 15px;border:1px solid rgba(148,223,53,.16);border-radius:12px;background:rgba(148,223,53,.07);color:#94df35;font-size:12px;font-weight:950;text-transform:uppercase;cursor:pointer;transition:.18s ease}
        .hp-reaction-add:hover{transform:translateY(-2px);background:rgba(148,223,53,.11);border-color:rgba(148,223,53,.26)}
        .hp-reaction-empty{display:flex;align-items:center;gap:12px;min-height:54px;padding:15px 18px;border-radius:15px;border:1px solid rgba(255,255,255,.08);background:rgba(255,255,255,.04);color:rgba(247,251,243,.74);font-weight:850;line-height:1.25;flex:1 1 360px;max-width:720px}
        .hp-reaction-empty strong{color:#fff;margin-right:6px}
        .hp-reaction-popover{position:absolute;left:calc(50% + 26px);right:auto;top:calc(100% + 12px);z-index:9999;width:336px;max-width:calc(100vw - 32px);border-radius:18px;border:1px solid rgba(148,223,53,.16);background:linear-gradient(180deg,rgba(12,25,15,.98),rgba(5,12,7,.98));box-shadow:0 26px 76px rgba(0,0,0,.48),0 0 0 1px rgba(255,255,255,.035) inset;padding:16px;animation:hpReactionIn .16s ease-out both;transform:translateX(-50%)}
        @keyframes hpReactionIn{from{opacity:0;transform:translateX(-50%) translateY(-6px) scale(.98)}to{opacity:1;transform:translateX(-50%) translateY(0) scale(1)}}
        .hp-reaction-popover:before{content:"";position:absolute;left:calc(50% - 26px);margin-left:-7px;top:-7px;width:14px;height:14px;transform:rotate(45deg);background:rgba(12,25,15,.98);border-left:1px solid rgba(148,223,53,.16);border-top:1px solid rgba(148,223,53,.16)}
        .hp-reaction-popover-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
        .hp-reaction-popover h3{margin:0;font-size:16px;letter-spacing:-.035em;color:#fff}
        .hp-reaction-close{width:28px;height:28px;border:1px solid rgba(255,255,255,.10);border-radius:10px;background:rgba(255,255,255,.06);color:#f7fbf3;font-weight:950;cursor:pointer;transition:.18s ease}
        .hp-reaction-close:hover{background:rgba(255,255,255,.10);transform:rotate(5deg)}
        .hp-reaction-grid{display:grid;grid-template-columns:repeat(6,40px);gap:8px}
        .hp-reaction-choice{height:40px;width:40px;border:1px solid rgba(255,255,255,.08);border-radius:12px;background:rgba(255,255,255,.045);display:grid;place-items:center;cursor:pointer;transition:.18s ease;font-size:22px;line-height:1}
        .hp-reaction-choice:hover{transform:translateY(-2px) scale(1.08);background:rgba(148,223,53,.10);border-color:rgba(148,223,53,.22);box-shadow:0 10px 22px rgba(0,0,0,.22)}
        .hp-reaction-popover-empty{padding:12px;border-radius:12px;background:rgba(255,255,255,.045);color:rgba(247,251,243,.68);font-weight:800;font-size:13px}
        @keyframes hpReactionInMobile{from{opacity:0;transform:translateY(-6px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}@media(max-width:640px){.hp-reaction-popover{left:0;right:auto;width:min(320px,calc(100vw - 48px));transform:none;animation:hpReactionInMobile .16s ease-out both}.hp-reaction-popover:before{left:26px;right:auto;margin-left:0}.hp-reaction-grid{grid-template-columns:repeat(6,38px)}.hp-reaction-choice{width:38px;height:38px;font-size:20px}}
    </style>

    <div class="hp-reactions-bar">
        @forelse($articleReactions as $reaction)
            <button type="button" wire:key="reaction-{{ $reaction['name'] }}" wire:click="toggleReaction('{{ $reaction['name'] }}')" @class(['hp-reaction-chip', 'is-active' => $myReactions->contains($reaction['name'])])><span class="hp-reaction-emoji">{{ $emojiFor($reaction['name']) }}</span><span>{{ $reaction['count'] }}</span></button>
        @empty
            <div class="hp-reaction-empty"><span>✨</span><div><strong>Noch keine Reaktionen</strong><span>Sei der Erste, der auf diese News reagiert.</span></div></div>
        @endforelse
        @if($isAuthenticated)
            <span class="hp-reaction-picker">
                <button type="button" class="hp-reaction-add" wire:click="openModal">+ Reagieren</button>
                @if($showModal)
                    <div class="hp-reaction-popover">
                        <div class="hp-reaction-popover-head"><h3>Reaktion auswählen</h3><button type="button" class="hp-reaction-close" wire:click="closeModal">×</button></div>
                        <div class="hp-reaction-grid">
                            @forelse($availableReactions as $reaction)
                                <button type="button" class="hp-reaction-choice" wire:click="toggleReaction('{{ $reaction }}')" wire:key="available-reaction-{{ $reaction }}" title="{{ $reaction }}">{{ $emojiFor($reaction) }}</button>
                            @empty
                                <div class="hp-reaction-popover-empty">Keine Reaktionen verfügbar.</div>
                            @endforelse
                        </div>
                    </div>
                @endif
            </span>
        @endif
    </div>
</div>
