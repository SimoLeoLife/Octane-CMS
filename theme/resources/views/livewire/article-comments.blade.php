<div class="hp-comments-root">
    <style>
        .hp-comments-root{display:block}.hp-comments-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:18px}.hp-comments-head h2{margin:0;font-size:24px;letter-spacing:-.04em}.hp-comments-sub{color:rgba(247,251,243,.58);font-size:13px;font-weight:800}.hp-comment-form{display:grid;grid-template-columns:minmax(0,1fr) 112px;gap:12px;align-items:center;margin-bottom:18px}.hp-comment-textarea{grid-column:1;grid-row:1;width:100%;min-height:132px;resize:vertical;border-radius:16px;border:1px solid rgba(255,255,255,.09);background:rgba(0,0,0,.20);color:#f7fbf3;padding:17px 18px;font-weight:750;outline:none}.hp-comment-textarea:focus{border-color:rgba(148,223,53,.38);box-shadow:0 0 0 4px rgba(148,223,53,.07)}.hp-comment-footer{grid-column:1;display:flex;align-items:center;justify-content:space-between;gap:12px;color:rgba(247,251,243,.55);font-size:12px;font-weight:850}.hp-comment-send{grid-column:2;grid-row:1;align-self:center;height:48px;border:0;border-radius:14px;background:linear-gradient(180deg,#8fe238,#6ac51d);color:#071006;font-size:12px;font-weight:950;text-transform:uppercase;cursor:pointer}.hp-comment-error{grid-column:1 / -1;color:#ff7b7b;font-size:13px;font-weight:800}.hp-comments-list{display:grid;gap:12px}.hp-comment-item{display:flex;gap:15px;align-items:flex-start;padding:15px;border-radius:16px;border:1px solid rgba(255,255,255,.075);background:rgba(255,255,255,.04)}.hp-comment-avatar{width:38px;height:44px;flex:0 0 38px;border-radius:13px;display:grid;place-items:center;background:rgba(148,223,53,.09);border:1px solid rgba(148,223,53,.15);overflow:hidden}.hp-comment-avatar img{height:52px;image-rendering:pixelated;object-fit:contain}.hp-comment-body{min-width:0;flex:1}.hp-comment-top{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px}.hp-comment-name{color:#fff;font-weight:950;text-decoration:none;font-size:14px}.hp-comment-time{color:rgba(247,251,243,.5);font-size:12px;font-weight:850}.hp-comment-text{margin:0;color:rgba(247,251,243,.78);line-height:1.55;font-weight:650}.hp-comment-delete{width:26px;height:26px;border:0;border-radius:9px;background:rgba(148,223,53,.85);color:#071006;font-weight:950;cursor:pointer}.hp-comment-empty{display:grid;grid-template-columns:auto 1fr;align-items:center;gap:15px;padding:18px 22px;border-radius:16px;border:1px solid rgba(255,255,255,.08);background:rgba(255,255,255,.04);color:rgba(247,251,243,.70);font-weight:800;line-height:1.25}.hp-comment-empty span:first-child{font-size:24px;filter:drop-shadow(0 8px 18px rgba(0,0,0,.25))}.hp-comment-empty strong{display:block;color:#fff;font-size:18px;letter-spacing:-.03em;margin-bottom:2px}.hp-comment-empty .hp-comment-empty-sub{display:block;color:rgba(247,251,243,.58);font-size:13px;font-weight:800}@media(max-width:640px){.hp-comment-form{grid-template-columns:1fr}.hp-comment-send{grid-column:1;width:100%}.hp-comment-footer{grid-column:1}}
    </style>

    <div class="hp-comments-head"><div><h2>Kommentare ({{ count($article->comments) }})</h2><div class="hp-comments-sub">Deine Meinung zählt</div></div></div>

    @if($article->can_comment)
        @if(auth()->check() && !$article->userHasReachedArticleCommentLimit())
            <form class="hp-comment-form" wire:submit="postComment">
                <textarea class="hp-comment-textarea" wire:model="comment" wire:keydown.ctrl.enter.prevent="postComment" maxlength="255" placeholder="Schreibe einen Kommentar..."></textarea>
                @error('comment') <div class="hp-comment-error">{{ $message }}</div> @enderror
                <button type="submit" class="hp-comment-send" wire:target="postComment" wire:loading.attr="disabled">Senden</button>
                <div class="hp-comment-footer"><span>STRG + Enter sendet deinen Kommentar direkt.</span><span>{{ mb_strlen($comment) }}/255</span></div>
            </form>
        @endif

        <div class="hp-comments-list">
            @forelse($article->comments->sortByDesc('created_at') as $comment)
                <div class="hp-comment-item" wire:key="article-comment-{{ $comment->id }}">
                    <a href="{{ route('profile.show', $comment->user) }}" class="hp-comment-avatar"><img src="{{ setting('avatar_imager') }}{{ $comment->user->look }}&direction=2&head_direction=3&gesture=sml" alt="{{ $comment->user->username }}"></a>
                    <div class="hp-comment-body"><div class="hp-comment-top"><a class="hp-comment-name" href="{{ route('profile.show', $comment->user) }}">{{ $comment->user->username }}</a><span class="hp-comment-time">{{ $comment->created_at->diffInSeconds() < 60 ? 'Gerade eben' : $comment->created_at->diffForHumans() }}</span></div><p class="hp-comment-text">{{ $comment->comment }}</p></div>
                    @if($comment->canBeDeleted())<button class="hp-comment-delete" wire:click="deleteComment({{ $comment->id }})" title="Kommentar löschen">×</button>@endif
                </div>
            @empty
                <div class="hp-comment-empty"><span>💬</span><div><strong>Noch keine Kommentare</strong><span class="hp-comment-empty-sub">Sei der Erste und starte die Diskussion.</span></div></div>
            @endforelse
        </div>
    @endif
</div>
