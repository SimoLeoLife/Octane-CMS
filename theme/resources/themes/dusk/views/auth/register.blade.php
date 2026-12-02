<x-app-layout>
    @push('title', 'Bewohner erstellen - ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $hotelName = setting('hotel_name', 'Habbo Hotel');
        $avatarPresets = collect(config('hubbo-prime.registration.avatar_presets', []));
        $interestOptions = collect(config('hubbo-prime.registration.interests', []));
        $starterPaths = collect(config('hubbo-prime.registration.starter_paths', []));
        $selectedAvatar = old('avatar_preset', $avatarPresets->keys()->first());
        $selectedInterests = collect(old('interests', ['rooms', 'friends']))->filter()->values()->all();
        $selectedPath = old('starter_path', 'social');
        $selectedPrivacy = old('privacy_preset', 'public');
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
        $fallbackAvatar = asset('/assets/images/dusk/ghost.png');
        $selectedPreset = (array) $avatarPresets->get($selectedAvatar, $avatarPresets->first() ?? []);
        $selectedLook = (string) ($selectedPreset['look'] ?? '');
        $selectedAvatarUrl = $avatarImager !== '' && $selectedLook !== ''
            ? $avatarImager . '/' . $selectedLook . '&direction=2&head_direction=2&action=wav&size=l'
            : $fallbackAvatar;

        $initialStep = 1;
        if ($errors->hasAny(['avatar_preset', 'motto'])) $initialStep = 2;
        if ($errors->hasAny(['interests', 'interests.*'])) $initialStep = 3;
        if ($errors->has('starter_path')) $initialStep = 4;
        if ($errors->hasAny(['privacy_preset', 'notification_events', 'notification_news', 'notification_friends', 'terms', 'g-recaptcha-response', 'cf-turnstile-response'])) $initialStep = 5;
    @endphp

    <section class="hp-onboard-page" data-initial-step="{{ $initialStep }}">
        <div class="hp-onboard-wash" aria-hidden="true"></div>

        <div class="hp-onboard-shell">
            <header class="hp-onboard-intro">
                <div>
                    <span class="hp-onboard-kicker"><i></i>Dein Start bei {{ $hotelName }}</span>
                    <h1>Erstelle nicht nur einen Account.<br><strong>Erstelle deinen Habbo.</strong></h1>
                    <p>In fünf kurzen Schritten entstehen dein Bewohnerkonto, dein erster Avatar und deine persönlichen Prime-Einstellungen.</p>
                </div>
                <div class="hp-onboard-intro__meta">
                    <span>Kostenlos</span>
                    <span>ca. 2 Minuten</span>
                    <span>Direkt startbereit</span>
                </div>
            </header>

            @if($errors->any())
                <div class="hp-onboard-alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 8v5m0 3h.01M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <div><strong>Einige Angaben brauchen noch deine Aufmerksamkeit.</strong><span>{{ $errors->first() }}</span></div>
                </div>
            @endif

            <div class="hp-onboard-progress" aria-label="Registrierungsfortschritt">
                @foreach([
                    1 => ['Account', 'Zugangsdaten'],
                    2 => ['Avatar', 'Look & Motto'],
                    3 => ['Interessen', 'Was dich begeistert'],
                    4 => ['Startfokus', 'Dein Einstieg'],
                    5 => ['Einstellungen', 'Privatsphäre & Abschluss'],
                ] as $step => [$label, $description])
                    <button type="button" class="hp-onboard-progress__item" data-step-jump="{{ $step }}" aria-label="Schritt {{ $step }}: {{ $label }}">
                        <span>{{ str_pad((string) $step, 2, '0', STR_PAD_LEFT) }}</span>
                        <div><strong>{{ $label }}</strong><small>{{ $description }}</small></div>
                    </button>
                @endforeach
                <span class="hp-onboard-progress__line" aria-hidden="true"><i></i></span>
            </div>

            <form action="{{ route('register') }}" method="POST" class="hp-onboard-form" id="prime-resident-onboarding" autocomplete="on" novalidate>
                @csrf
                <input type="hidden" name="referral_code" value="{{ $referral_code ?? '' }}">
                <input type="hidden" name="locale" value="{{ app()->getLocale() }}">

                <div class="hp-onboard-workspace">
                    <div class="hp-onboard-stage">
                        <fieldset class="hp-onboard-step {{ $initialStep === 1 ? 'is-active' : '' }}" data-step="1">
                            <legend class="sr-only">Deine Zugangsdaten</legend>
                            <div class="hp-onboard-step__head">
                                <span>Schritt 1 von 5</span>
                                <h2>Dein Bewohnerkonto</h2>
                                <p>Sichere deinen Namen und lege die Zugangsdaten fest, mit denen du dich künftig bei {{ $hotelName }} anmeldest.</p>
                            </div>

                            <div class="hp-onboard-account-grid">
                                <div class="hp-onboard-control hp-onboard-control--wide">
                                    <label for="register-username">Bewohnername</label>
                                    <div class="hp-onboard-field @error('username') is-invalid @enderror">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                        <input id="register-username" type="text" name="username" value="{{ old('username') }}" placeholder="Dein Name im Hotel" autocomplete="username" minlength="3" maxlength="25" required>
                                        <span class="hp-onboard-field__state" id="username-state" aria-live="polite"></span>
                                    </div>
                                    <small class="hp-onboard-help">3–25 Zeichen. Buchstaben, Zahlen, Punkt, Minus und Unterstrich.</small>
                                    @error('username') <small class="hp-onboard-error">{{ $message }}</small> @enderror
                                </div>

                                <div class="hp-onboard-control hp-onboard-control--wide">
                                    <label for="register-mail">E-Mail-Adresse</label>
                                    <div class="hp-onboard-field @error('mail') is-invalid @enderror">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m4 6 8 6 8-6M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <input id="register-mail" type="email" name="mail" value="{{ old('mail') }}" placeholder="deine@email.de" autocomplete="email" required>
                                    </div>
                                    <small class="hp-onboard-help">Wird für Sicherheit, Wiederherstellung und wichtige Kontohinweise verwendet.</small>
                                    @error('mail') <small class="hp-onboard-error">{{ $message }}</small> @enderror
                                </div>

                                <div class="hp-onboard-control">
                                    <label for="register-password">Passwort</label>
                                    <div class="hp-onboard-field @error('password') is-invalid @enderror">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 10V8a5 5 0 0 1 10 0v2m-11 0h12a2 2 0 0 1 2 2v7H4v-7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                        <input id="register-password" type="password" name="password" placeholder="Sicheres Passwort" autocomplete="new-password" required>
                                        <button type="button" class="hp-onboard-reveal" data-password-toggle="register-password" aria-label="Passwort anzeigen"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.7"/></svg></button>
                                    </div>
                                    <small class="hp-onboard-help">Mindestens 8 Zeichen mit Groß- und Kleinbuchstaben sowie einer Zahl.</small>
                                    @error('password') <small class="hp-onboard-error">{{ $message }}</small> @enderror
                                </div>

                                <div class="hp-onboard-control">
                                    <label for="register-password-confirmation">Passwort bestätigen</label>
                                    <div class="hp-onboard-field">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 10V8a5 5 0 0 1 10 0v2m-11 0h12a2 2 0 0 1 2 2v7H4v-7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                        <input id="register-password-confirmation" type="password" name="password_confirmation" placeholder="Noch einmal eingeben" autocomplete="new-password" required>
                                        <button type="button" class="hp-onboard-reveal" data-password-toggle="register-password-confirmation" aria-label="Passwort anzeigen"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.7"/></svg></button>
                                    </div>
                                </div>
                            </div>

                            <div class="hp-onboard-info-strip">
                                <span><i>✓</i>Keine versteckten Kosten</span>
                                <span><i>✓</i>Passwort wird sicher gehasht</span>
                                <span><i>✓</i>Name wird beim Erstellen geprüft</span>
                            </div>
                        </fieldset>

                        <fieldset class="hp-onboard-step {{ $initialStep === 2 ? 'is-active' : '' }}" data-step="2">
                            <legend class="sr-only">Avatar und Motto</legend>
                            <div class="hp-onboard-step__head">
                                <span>Schritt 2 von 5</span>
                                <h2>So beginnt dein Avatar</h2>
                                <p>Wähle einen Startlook. Im Hotel kannst du Kleidung und Stil später jederzeit weiter verändern.</p>
                            </div>

                            <div class="hp-onboard-avatar-grid">
                                @foreach($avatarPresets as $key => $preset)
                                    @php
                                        $look = (string) ($preset['look'] ?? '');
                                        $url = $avatarImager !== '' && $look !== ''
                                            ? $avatarImager . '/' . $look . '&direction=2&head_direction=2&action=wav&size=l'
                                            : $fallbackAvatar;
                                    @endphp
                                    <label class="hp-onboard-avatar-option">
                                        <input type="radio" name="avatar_preset" value="{{ $key }}" data-avatar-look="{{ $look }}" data-avatar-url="{{ $url }}" data-avatar-label="{{ $preset['label'] ?? $key }}" {{ $selectedAvatar === $key ? 'checked' : '' }} required>
                                        <span class="hp-onboard-avatar-option__figure"><img src="{{ $url }}" alt="{{ $preset['label'] ?? 'Avatar' }}"></span>
                                        <span class="hp-onboard-avatar-option__copy"><strong>{{ $preset['label'] ?? $key }}</strong><small>{{ $preset['description'] ?? '' }}</small></span>
                                        <span class="hp-onboard-avatar-option__check">✓</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="hp-onboard-control hp-onboard-control--motto">
                                <label for="register-motto">Dein erstes Motto</label>
                                <div class="hp-onboard-field @error('motto') is-invalid @enderror">
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 5h14v10H9l-4 4V5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                    <input id="register-motto" type="text" name="motto" value="{{ old('motto', 'Hier beginnt meine Habbo-Story.') }}" maxlength="38" placeholder="Was sollen andere über dich lesen?" required>
                                    <span class="hp-onboard-counter"><b id="motto-count">0</b>/38</span>
                                </div>
                                @error('motto') <small class="hp-onboard-error">{{ $message }}</small> @enderror
                            </div>
                        </fieldset>

                        <fieldset class="hp-onboard-step {{ $initialStep === 3 ? 'is-active' : '' }}" data-step="3">
                            <legend class="sr-only">Deine Interessen</legend>
                            <div class="hp-onboard-step__head">
                                <span>Schritt 3 von 5</span>
                                <h2>Was möchtest du bei Habbo erleben?</h2>
                                <p>Wähle bis zu drei Themen. Deine Auswahl wird gespeichert und hilft dabei, deinen Start passend vorzubereiten.</p>
                            </div>

                            <div class="hp-onboard-selection-count"><strong id="interest-count">{{ count($selectedInterests) }}</strong> von 3 ausgewählt</div>
                            <div class="hp-onboard-interest-grid">
                                @foreach($interestOptions as $key => $interest)
                                    <label class="hp-onboard-interest-option">
                                        <input type="checkbox" name="interests[]" value="{{ $key }}" data-interest-label="{{ $interest['label'] ?? $key }}" {{ in_array($key, $selectedInterests, true) ? 'checked' : '' }}>
                                        @php
                                            $interestIcon = [
                                                'rooms' => 'assets/images/dusk/hotel_icon.png',
                                                'friends' => 'assets/images/icons/friends.png',
                                                'events' => 'assets/images/dusk/events_icon.png',
                                                'collect' => 'assets/images/icons/diamond.png',
                                                'explore' => 'assets/images/dusk/community_icon.png',
                                            ][$key] ?? 'assets/images/dusk/community_icon.png';
                                        @endphp
                                        <span class="hp-onboard-interest-option__icon"><img src="{{ asset($interestIcon) }}" alt="" loading="lazy"></span>
                                        <span><strong>{{ $interest['label'] ?? $key }}</strong><small>{{ $interest['description'] ?? '' }}</small></span>
                                        <i>✓</i>
                                    </label>
                                @endforeach
                            </div>
                            @error('interests') <small class="hp-onboard-error hp-onboard-error--block">{{ $message }}</small> @enderror
                            @error('interests.*') <small class="hp-onboard-error hp-onboard-error--block">{{ $message }}</small> @enderror
                        </fieldset>

                        <fieldset class="hp-onboard-step {{ $initialStep === 4 ? 'is-active' : '' }}" data-step="4">
                            <legend class="sr-only">Dein Startfokus</legend>
                            <div class="hp-onboard-step__head">
                                <span>Schritt 4 von 5</span>
                                <h2>Wie soll dein Dashboard starten?</h2>
                                <p>Dein Startfokus bestimmt die erste Reihenfolge deiner Prime-Widgets. Alles bleibt später in den Einstellungen veränderbar.</p>
                            </div>

                            <div class="hp-onboard-path-grid">
                                @foreach($starterPaths as $key => $path)
                                    <label class="hp-onboard-path-option">
                                        <input type="radio" name="starter_path" value="{{ $key }}" data-path-label="{{ $path['label'] ?? $key }}" {{ $selectedPath === $key ? 'checked' : '' }} required>
                                        <span class="hp-onboard-path-option__number">0{{ $loop->iteration }}</span>
                                        @php
                                            $pathIcon = ['builder' => 'assets/images/dusk/hotel_icon.png', 'social' => 'assets/images/dusk/community_icon.png', 'explorer' => 'assets/images/dusk/home_icon.png'][$key] ?? 'assets/images/dusk/home_icon.png';
                                        @endphp
                                        <span class="hp-onboard-path-option__icon"><img src="{{ asset($pathIcon) }}" alt="" loading="lazy"></span>
                                        <span class="hp-onboard-path-option__copy"><strong>{{ $path['label'] ?? $key }}</strong><small>{{ $path['description'] ?? '' }}</small></span>
                                        <span class="hp-onboard-path-option__check">Ausgewählt</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="hp-onboard-path-note">
                                <strong>Keine endgültige Entscheidung.</strong>
                                <span>Du kannst später trotzdem alle Bereiche nutzen und dein Dashboard frei anpassen.</span>
                            </div>
                            @error('starter_path') <small class="hp-onboard-error hp-onboard-error--block">{{ $message }}</small> @enderror
                        </fieldset>

                        <fieldset class="hp-onboard-step {{ $initialStep === 5 ? 'is-active' : '' }}" data-step="5">
                            <legend class="sr-only">Einstellungen und Abschluss</legend>
                            <div class="hp-onboard-step__head">
                                <span>Schritt 5 von 5</span>
                                <h2>Dein Konto, deine Regeln</h2>
                                <p>Lege fest, wie sichtbar du zum Start bist und welche Hinweise direkt auf der Website erscheinen sollen.</p>
                            </div>

                            <div class="hp-onboard-final-grid">
                                <section>
                                    <h3>Privatsphäre zum Start</h3>
                                    <div class="hp-onboard-privacy-grid">
                                        @foreach([
                                            'public' => ['Offen', 'Profil und Aktivitäten sind für die Community sichtbar.'],
                                            'friends' => ['Freundeskreis', 'Viele Inhalte sind nur für Freunde sichtbar.'],
                                            'private' => ['Zurückhaltend', 'Dein Profil startet stark eingeschränkt.'],
                                        ] as $key => [$label, $description])
                                            <label class="hp-onboard-privacy-option">
                                                <input type="radio" name="privacy_preset" value="{{ $key }}" data-privacy-label="{{ $label }}" {{ $selectedPrivacy === $key ? 'checked' : '' }} required>
                                                <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><i>✓</i>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('privacy_preset') <small class="hp-onboard-error hp-onboard-error--block">{{ $message }}</small> @enderror
                                </section>

                                <section>
                                    <h3>Website-Hinweise</h3>
                                    <div class="hp-onboard-toggle-list">
                                        @foreach([
                                            'notification_events' => ['Events und Termine', 'Erinnerungen an anstehende Hotelaktionen.', old('notification_events', '1')],
                                            'notification_news' => ['News und Updates', 'Neue Artikel direkt auf deinem Dashboard.', old('notification_news', '1')],
                                            'notification_friends' => ['Freunde und Kontakte', 'Hinweise zu neuen Freundschaftsaktivitäten.', old('notification_friends', '0')],
                                        ] as $name => [$label, $description, $checked])
                                            <label class="hp-onboard-toggle">
                                                <input type="hidden" name="{{ $name }}" value="0">
                                                <input type="checkbox" name="{{ $name }}" value="1" {{ (string) $checked === '1' ? 'checked' : '' }}>
                                                <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span><i></i>
                                            </label>
                                        @endforeach
                                    </div>
                                </section>
                            </div>

                            <label class="hp-onboard-terms @error('terms') is-invalid @enderror">
                                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
                                <span class="hp-onboard-terms__box">✓</span>
                                <span>Ich akzeptiere die <a href="{{ route('help-center.rules.index') }}" target="_blank" rel="noopener">Regeln und Nutzungsbedingungen</a> von {{ $hotelName }}.</span>
                            </label>
                            @error('terms') <small class="hp-onboard-error hp-onboard-error--block">{{ $message }}</small> @enderror

                            <div class="hp-onboard-captcha"><x-site-captchas /></div>

                            <div class="hp-onboard-ready">
                                <div><span>Bereit für deinen Start</span><strong id="ready-name">{{ old('username', 'Neuer Bewohner') ?: 'Neuer Bewohner' }}</strong></div>
                                <p>Beim Abschluss werden Avatar, Motto, Interessen, Dashboard, Privatsphäre und Benachrichtigungen direkt gespeichert.</p>
                            </div>
                        </fieldset>

                        <footer class="hp-onboard-actions">
                            <button type="button" class="hp-onboard-button hp-onboard-button--secondary" data-step-back {{ $initialStep === 1 ? 'hidden' : '' }}>Zurück</button>
                            <div class="hp-onboard-actions__status"><span id="step-status">Schritt 1 von 5</span><i><b></b></i></div>
                            <button type="button" class="hp-onboard-button hp-onboard-button--primary" data-step-next {{ $initialStep === 5 ? 'hidden' : '' }}>Weiter</button>
                            <button type="submit" class="hp-onboard-button hp-onboard-button--submit" data-onboard-submit {{ $initialStep !== 5 ? 'hidden' : '' }}>
                                <span>Meinen Habbo erstellen</span><b>→</b>
                            </button>
                        </footer>
                    </div>

                    <aside class="hp-onboard-preview" aria-label="Deine aktuelle Auswahl">
                        <div class="hp-onboard-preview__glow" aria-hidden="true"></div>
                        <header><span>Live-Vorschau</span><strong>Dein neuer Bewohner</strong></header>
                        <div class="hp-onboard-preview__avatar"><img id="preview-avatar" src="{{ $selectedAvatarUrl }}" alt="Dein gewählter Avatar"><i></i></div>
                        <div class="hp-onboard-preview__identity">
                            <strong id="preview-name">{{ old('username', 'Neuer Bewohner') ?: 'Neuer Bewohner' }}</strong>
                            <span id="preview-motto">{{ old('motto', 'Hier beginnt meine Habbo-Story.') }}</span>
                        </div>
                        <dl class="hp-onboard-preview__facts">
                            <div><dt>Startlook</dt><dd id="preview-look">{{ $selectedPreset['label'] ?? 'Prime Classic' }}</dd></div>
                            <div><dt>Startfokus</dt><dd id="preview-path">{{ data_get($starterPaths->get($selectedPath), 'label', 'Community-Mensch') }}</dd></div>
                            <div><dt>Privatsphäre</dt><dd id="preview-privacy">{{ ['public' => 'Offen', 'friends' => 'Freundeskreis', 'private' => 'Zurückhaltend'][$selectedPrivacy] ?? 'Offen' }}</dd></div>
                        </dl>
                        <div class="hp-onboard-preview__interests">
                            <span>Deine Interessen</span>
                            <div id="preview-interests">
                                @foreach($selectedInterests as $key)
                                    @if($interestOptions->has($key))<i>{{ data_get($interestOptions->get($key), 'label', $key) }}</i>@endif
                                @endforeach
                            </div>
                        </div>
                        <div class="hp-onboard-preview__database">
                            <span>Wird beim Abschluss gespeichert</span>
                            <ul><li>Emulator-Konto & Avatar</li><li>Prime-Dashboard & Privatsphäre</li><li>Interessen & Startprofil</li></ul>
                        </div>
                        <a href="{{ route('login') }}">Bereits Bewohner? Jetzt einloggen</a>
                    </aside>
                </div>
            </form>
        </div>
    </section>

    @push('scripts')
        <script>
            (() => {
                const root = document.querySelector('.hp-onboard-page');
                const form = document.getElementById('prime-resident-onboarding');
                if (!root || !form) return;

                const steps = [...form.querySelectorAll('[data-step]')];
                const progressItems = [...document.querySelectorAll('[data-step-jump]')];
                const backButton = form.querySelector('[data-step-back]');
                const nextButton = form.querySelector('[data-step-next]');
                const submitButton = form.querySelector('[data-onboard-submit]');
                const statusLabel = document.getElementById('step-status');
                const progressBar = document.querySelector('.hp-onboard-progress__line i');
                let currentStep = Math.min(5, Math.max(1, Number(root.dataset.initialStep || 1)));
                let highestStep = currentStep;

                const labels = {
                    rooms: 'Räume bauen', friends: 'Freunde treffen', events: 'Events erleben',
                    collect: 'Sammeln & handeln', explore: 'Community entdecken'
                };

                function showStep(step, focus = false) {
                    currentStep = Math.min(5, Math.max(1, step));
                    highestStep = Math.max(highestStep, currentStep);
                    steps.forEach(el => el.classList.toggle('is-active', Number(el.dataset.step) === currentStep));
                    progressItems.forEach(item => {
                        const number = Number(item.dataset.stepJump);
                        item.classList.toggle('is-active', number === currentStep);
                        item.classList.toggle('is-complete', number < currentStep);
                        item.disabled = number > highestStep;
                    });
                    backButton.hidden = currentStep === 1;
                    nextButton.hidden = currentStep === 5;
                    submitButton.hidden = currentStep !== 5;
                    statusLabel.textContent = `Schritt ${currentStep} von 5`;
                    progressBar.style.width = `${((currentStep - 1) / 4) * 100}%`;
                    root.dataset.currentStep = currentStep;
                    if (focus) {
                        document.querySelector('.hp-onboard-progress')?.scrollIntoView({behavior: 'smooth', block: 'start'});
                        steps[currentStep - 1]?.querySelector('input:not([type="hidden"]), button, textarea')?.focus({preventScroll: true});
                    }
                }

                function validateCurrentStep() {
                    const step = steps[currentStep - 1];
                    if (!step) return true;

                    if (currentStep === 3) {
                        const selected = step.querySelectorAll('input[name="interests[]"]:checked').length;
                        if (selected < 1 || selected > 3) {
                            step.querySelector('input[name="interests[]"]')?.focus();
                            return false;
                        }
                    }

                    for (const field of step.querySelectorAll('input:not([type="hidden"]), textarea, select')) {
                        if (!field.checkValidity()) {
                            field.reportValidity();
                            field.focus();
                            return false;
                        }
                    }
                    return true;
                }

                backButton.addEventListener('click', () => showStep(currentStep - 1, true));
                nextButton.addEventListener('click', () => {
                    if (validateCurrentStep()) showStep(currentStep + 1, true);
                });
                progressItems.forEach(item => item.addEventListener('click', () => {
                    const target = Number(item.dataset.stepJump);
                    if (target <= highestStep && (target < currentStep || validateCurrentStep())) showStep(target, true);
                }));

                document.querySelectorAll('[data-password-toggle]').forEach(button => {
                    button.addEventListener('click', () => {
                        const input = document.getElementById(button.dataset.passwordToggle);
                        if (!input) return;
                        const reveal = input.type === 'password';
                        input.type = reveal ? 'text' : 'password';
                        button.classList.toggle('is-active', reveal);
                        button.setAttribute('aria-label', reveal ? 'Passwort ausblenden' : 'Passwort anzeigen');
                    });
                });

                const username = document.getElementById('register-username');
                const usernameState = document.getElementById('username-state');
                const previewName = document.getElementById('preview-name');
                const readyName = document.getElementById('ready-name');
                let usernameTimer;
                let usernameRequest;
                if (username) {
                    username.addEventListener('input', () => {
                        const value = username.value.trim();
                        previewName.textContent = value || 'Neuer Bewohner';
                        readyName.textContent = value || 'Neuer Bewohner';
                        usernameState.textContent = value.length >= 3 ? 'Prüfe …' : '';
                        usernameState.className = 'hp-onboard-field__state';
                        clearTimeout(usernameTimer);
                        usernameRequest?.abort();
                        if (value.length < 3) return;
                        if (!username.checkValidity()) {
                            usernameState.textContent = 'Eingabe prüfen';
                            return;
                        }
                        usernameTimer = setTimeout(async () => {
                            usernameRequest = new AbortController();
                            const requestTimeout = setTimeout(() => usernameRequest?.abort(), 5000);
                            try {
                                const response = await fetch('/api/user/' + encodeURIComponent(value), {
                                    headers: {'Accept': 'application/json'},
                                    signal: usernameRequest.signal,
                                });
                                if (username.value.trim() !== value) return;
                                if (response.ok) {
                                    const data = await response.json();
                                    const userExists = Boolean(data?.data?.username);
                                    usernameState.textContent = userExists ? 'bereits vergeben' : 'nicht geprüft';
                                    usernameState.className = userExists
                                        ? 'hp-onboard-field__state is-taken'
                                        : 'hp-onboard-field__state';
                                    return;
                                }
                                if (response.status === 404) {
                                    usernameState.textContent = 'noch nicht vergeben';
                                    usernameState.className = 'hp-onboard-field__state is-available';
                                    return;
                                }
                                usernameState.textContent = 'nicht geprüft';
                            } catch (error) {
                                if (error.name !== 'AbortError' && username.value.trim() === value) usernameState.textContent = 'nicht geprüft';
                                if (error.name === 'AbortError' && username.value.trim() === value) usernameState.textContent = 'nicht geprüft';
                            } finally {
                                clearTimeout(requestTimeout);
                            }
                        }, 260);
                    });
                }

                const previewAvatar = document.getElementById('preview-avatar');
                const previewLook = document.getElementById('preview-look');
                document.querySelectorAll('input[name="avatar_preset"]').forEach(input => {
                    input.addEventListener('change', () => {
                        if (!input.checked) return;
                        previewAvatar.src = input.dataset.avatarUrl;
                        previewAvatar.style.animation = 'none';
                        void previewAvatar.offsetWidth;
                        previewAvatar.style.animation = '';
                        previewLook.textContent = input.dataset.avatarLabel;
                    });
                });

                const motto = document.getElementById('register-motto');
                const mottoCount = document.getElementById('motto-count');
                const previewMotto = document.getElementById('preview-motto');
                function updateMotto() {
                    mottoCount.textContent = motto.value.length;
                    previewMotto.textContent = motto.value.trim() || 'Hier beginnt meine Habbo-Story.';
                }
                motto?.addEventListener('input', updateMotto);
                updateMotto();

                const interestInputs = [...document.querySelectorAll('input[name="interests[]"]')];
                const interestCount = document.getElementById('interest-count');
                const previewInterests = document.getElementById('preview-interests');
                function updateInterests(changed) {
                    let selected = interestInputs.filter(input => input.checked);
                    if (selected.length > 3 && changed) {
                        changed.checked = false;
                        selected = interestInputs.filter(input => input.checked);
                    }
                    interestCount.textContent = selected.length;
                    interestInputs.forEach(input => input.disabled = selected.length >= 3 && !input.checked);
                    previewInterests.replaceChildren();
                    if (selected.length) {
                        selected.forEach(input => {
                            const item = document.createElement('i');
                            item.textContent = labels[input.value] || input.dataset.interestLabel || input.value;
                            previewInterests.append(item);
                        });
                    } else {
                        const empty = document.createElement('i');
                        empty.textContent = 'Noch nichts gewählt';
                        previewInterests.append(empty);
                    }
                }
                interestInputs.forEach(input => input.addEventListener('change', () => updateInterests(input)));
                updateInterests();

                const previewPath = document.getElementById('preview-path');
                document.querySelectorAll('input[name="starter_path"]').forEach(input => input.addEventListener('change', () => {
                    if (input.checked) previewPath.textContent = input.dataset.pathLabel;
                }));
                const previewPrivacy = document.getElementById('preview-privacy');
                document.querySelectorAll('input[name="privacy_preset"]').forEach(input => input.addEventListener('change', () => {
                    if (input.checked) previewPrivacy.textContent = input.dataset.privacyLabel;
                }));

                form.addEventListener('submit', event => {
                    if (currentStep !== 5 || !validateCurrentStep() || !form.checkValidity()) {
                        event.preventDefault();
                        if (!form.checkValidity()) form.reportValidity();
                        return;
                    }
                    submitButton.classList.add('is-loading');
                    submitButton.setAttribute('aria-busy', 'true');
                    submitButton.querySelector('span').textContent = 'Dein Habbo wird erstellt …';
                });

                showStep(currentStep);
                username?.dispatchEvent(new Event('input'));
            })();
        </script>
    @endpush
</x-app-layout>
