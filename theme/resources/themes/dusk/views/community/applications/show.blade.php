<x-app-layout>
    @push('title', 'Bewerben: ' . $card['title'])

    <link rel="stylesheet" href="{{ asset('assets/css/hubbo-applications.css') }}?v={{ config('hubbo-prime.asset_version', '38.7.2') }}">

    <div class="hp-ascend-bg" aria-hidden="true"></div>

    <div class="hp-ascend-shell hp-ascend-shell--form">
        <a class="hp-ascend-back" href="{{ route('applications.index') }}">← Zurück zum Bewerbungsportal</a>

        <section class="hp-ascend-form-layout">
            <div class="hp-ascend-form-card">
                <div class="hp-ascend-form-head">
                    <span class="hp-ascend-position__badge" style="--accent: {{ $card['color'] }}">
                        @if($card['badge'])
                            <img src="{{ asset(sprintf('%s/%s.gif', setting('badges_path'), $card['badge'])) }}" alt="">
                        @else
                            <b>{{ $card['kind'] === 'rank' ? 'S' : 'T' }}</b>
                        @endif
                    </span>
                    <div>
                        <small>{{ $card['kind_label'] }} · {{ $card['state_label'] }}</small>
                        <h1>{{ $card['title'] }}</h1>
                        <p>{{ $card['subtitle'] }}</p>
                    </div>
                </div>

                <div class="hp-ascend-position-detail">
                    <span>Worum geht es?</span>
                    <x-safe-rich-text
                        class="hp-ascend-rich-text"
                        :content="$card['description']"
                    />
                    <div class="hp-ascend-position__meta hp-ascend-position__meta--compact">
                        <span class="hp-ascend-pill hp-ascend-pill--{{ $card['state'] }}">{{ $card['state_label'] }}</span>
                        <span>{{ $card['applications_count'] }} {{ $card['applications_count'] === 1 ? 'Bewerbung' : 'Bewerbungen' }}</span>
                        <span>{{ $card['deadline_label'] }}</span>
                    </div>
                </div>

                @if($existingApplication)
                    <div class="hp-ascend-alert hp-ascend-alert--info hp-ascend-status-panel">
                        <span>Deine Bewerbung läuft bereits</span>
                        <strong>{{ match($existingApplication->status) {
                            'approved' => 'Angenommen',
                            'rejected' => 'Abgelehnt',
                            default => 'In Prüfung',
                        } }}</strong>
                        <p>Du hast für diesen Bereich bereits eine Bewerbung eingereicht. Mehrfachbewerbungen auf dieselbe Stelle sind nicht möglich.</p>
                    </div>
                @elseif($card['state'] !== 'open')
                    <div class="hp-ascend-alert hp-ascend-alert--warning">
                        Diese Bewerbungsrunde ist aktuell nicht geöffnet. {{ $card['period_label'] }}.
                    </div>
                @else
                    <form class="hp-ascend-form" action="{{ route('applications.store', $position) }}" method="POST">
                        @csrf

                        <div class="hp-ascend-field">
                            <label>Dein Name</label>
                            <input type="text" value="{{ auth()->user()->username }}" readonly>
                        </div>

                        <div class="hp-ascend-field">
                            <label for="content">Warum möchtest du in diesen Bereich?</label>
                            <textarea id="content" name="content" minlength="60" maxlength="5000" required placeholder="Schreib ehrlich, warum du ins Team möchtest, was dich motiviert und warum gerade {{ $card['title'] }} zu dir passt.">{{ old('content') }}</textarea>
                            @error('content')<small class="hp-ascend-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="hp-ascend-field-grid">
                            <div class="hp-ascend-field">
                                <label for="experience">Erfahrung</label>
                                <textarea id="experience" name="experience" maxlength="1800" placeholder="Hast du bereits moderiert, Events geleitet, Support gegeben oder Community-Erfahrung gesammelt?">{{ old('experience') }}</textarea>
                                @error('experience')<small class="hp-ascend-error">{{ $message }}</small>@enderror
                            </div>
                            <div class="hp-ascend-field">
                                <label for="availability">Verfügbarkeit</label>
                                <textarea id="availability" name="availability" maxlength="1200" placeholder="Wann bist du ungefähr aktiv? Zum Beispiel abends, am Wochenende oder täglich.">{{ old('availability') }}</textarea>
                                @error('availability')<small class="hp-ascend-error">{{ $message }}</small>@enderror
                            </div>
                        </div>

                        <div class="hp-ascend-field">
                            <label for="strengths">Deine Stärken</label>
                            <textarea id="strengths" name="strengths" maxlength="1200" placeholder="Was bringst du mit? Geduld, Aktivität, Kreativität, Regelkenntnis, Teamfähigkeit …">{{ old('strengths') }}</textarea>
                            @error('strengths')<small class="hp-ascend-error">{{ $message }}</small>@enderror
                        </div>

                        @if (setting('google_recaptcha_enabled'))
                            <div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>
                        @endif

                        @if (setting('cloudflare_turnstile_enabled'))
                            <x-turnstile />
                        @endif

                        <label class="hp-ascend-check">
                            <input type="checkbox" name="agreement" value="1" {{ old('agreement') ? 'checked' : '' }} required>
                            <span>Ich bestätige, dass meine Angaben ehrlich sind und ich die Anforderungen ernst nehme.</span>
                        </label>
                        @error('agreement')<small class="hp-ascend-error">{{ $message }}</small>@enderror

                        <button class="hp-ascend-btn hp-ascend-btn--primary hp-ascend-btn--submit" type="submit">Bewerbung absenden</button>
                    </form>
                @endif
            </div>

            <aside class="hp-ascend-side hp-ascend-side--sticky">
                <div class="hp-ascend-side-card">
                    <span>Position</span>
                    <h3>{{ $card['title'] }}</h3>
                    <div class="hp-ascend-position__meta hp-ascend-position__meta--vertical">
                        <span class="hp-ascend-pill hp-ascend-pill--{{ $card['state'] }}">{{ $card['state_label'] }}</span>
                        <span>{{ $card['applications_count'] }} {{ $card['applications_count'] === 1 ? 'Bewerbung' : 'Bewerbungen' }}</span>
                        <span>{{ $card['period_label'] }}</span>
                    </div>
                </div>

                <div class="hp-ascend-side-card">
                    <span>Hinweis</span>
                    <h3>Qualität vor Länge</h3>
                    <p class="hp-ascend-muted">
                        Eine gute Bewerbung ist ehrlich, konkret und zeigt, warum du wirklich helfen möchtest.
                        Kopierte Standardtexte bringen dich nicht weiter.
                    </p>
                </div>
            </aside>
        </section>
    </div>
</x-app-layout>
