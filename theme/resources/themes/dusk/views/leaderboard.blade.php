<x-app-layout>
    @push('title', 'Ranglisten - ' . setting('hotel_name', 'Habbo Hotel'))

    @php
        $hotelName = setting('hotel_name', 'Habbo Hotel');
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
        $leaderboards = collect($leaderboards ?? []);
        $podium = collect($podium ?? []);
        $podiumBoard = $podiumBoard ?? null;
        $stats = collect($stats ?? []);
        $podiumOrder = [1, 0, 2];
        $podiumClasses = ['is-second', 'is-first', 'is-third'];

        $avatarUrl = static function (array $entry, string $gesture = 'sml') use ($avatarImager): string {
            $look = trim((string) ($entry['look'] ?? ''));

            if ($avatarImager === '' || $look === '') {
                return asset('/assets/images/dusk/leaderboard_circle_image.png');
            }

            return $avatarImager . '/' . $look . '&direction=2&head_direction=2&gesture=' . $gesture . '&size=l';
        };

        $iconSvg = static function (string $name): string {
            $icons = [
                'coins' => '<ellipse cx="9" cy="7" rx="5" ry="2.5"></ellipse><path d="M4 7v4c0 1.4 2.2 2.5 5 2.5s5-1.1 5-2.5V7"></path><path d="M10 16c.8.6 2.3 1 4 1 2.8 0 5-1.1 5-2.5v-4"></path><ellipse cx="14" cy="10.5" rx="5" ry="2.5"></ellipse>',
                'ticket' => '<path d="M4 7h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4V7Z"></path><path d="M12 9v8"></path>',
                'gem' => '<path d="m12 3 7 6-7 12L5 9l7-6Z"></path><path d="m5 9 7 3 7-3M9 4l3 8 3-8"></path>',
                'clock' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
                'heart' => '<path d="M20.8 8.6c0 5.1-8.8 10.4-8.8 10.4S3.2 13.7 3.2 8.6A4.6 4.6 0 0 1 12 6.8a4.6 4.6 0 0 1 8.8 1.8Z"></path>',
                'trophy' => '<path d="M8 4h8v4c0 3-1.8 5-4 5s-4-2-4-5V4Z"></path><path d="M8 6H5v2c0 2 1.3 3 3 3M16 6h3v2c0 2-1.3 3-3 3M12 13v4M8 20h8M10 17h4"></path>',
                'room' => '<path d="m3 11 9-7 9 7"></path><path d="M5 10v10h14V10M9 20v-6h6v6"></path>',
                'users' => '<circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M3.5 19c.4-3.5 2.3-5.5 5.5-5.5s5.1 2 5.5 5.5M14 14.5c3.4-.5 5.7 1.1 6.5 4.5"></path>',
                'home-heart' => '<path d="m3 11 9-7 9 7"></path><path d="M5 10v10h14V10"></path><path d="M12 18s-3.5-2.1-3.5-4.2A1.9 1.9 0 0 1 12 12.7a1.9 1.9 0 0 1 3.5 1.1C15.5 15.9 12 18 12 18Z"></path>',
                'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"></rect><path d="M8 3v4M16 3v4M3 10h18"></path><path d="m12 13 .8 1.7 1.9.3-1.4 1.3.3 1.9-1.6-.9-1.6.9.3-1.9-1.4-1.3 1.9-.3.8-1.7Z"></path>',
            ];

            $content = $icons[$name] ?? $icons['trophy'];

            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
        };
    @endphp

    <style>
        .hp-legacy-page {
            position: relative;
            padding: 138px 0 84px;
            min-height: 100vh;
            color: #f7fbf4;
        }

        .hp-legacy-bg {
            position: fixed;
            inset: 0;
            z-index: -3;
            pointer-events: none;
            background:
                linear-gradient(180deg, rgba(4, 13, 9, .78), rgba(2, 7, 5, .96) 72%, rgba(1, 4, 3, .98)),
                radial-gradient(circle at 16% 8%, rgba(var(--prime-accent-rgb),.18), transparent 34%),
                radial-gradient(circle at 82% 12%, rgba(var(--prime-accent-rgb),.18), transparent 36%),
                url('/assets/images/dusk/background_image.png') center top / cover fixed no-repeat;
            filter: saturate(.82);
        }

        .hp-legacy-bg::after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(0, 0, 0, .46), rgba(0, 0, 0, .10) 42%, rgba(0, 0, 0, .52)),
                radial-gradient(circle at 50% 0%, rgba(var(--prime-accent-rgb),.08), transparent 38%);
        }

        .hp-legacy-shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
        }

        .hp-legacy-hero {
            position: relative;
            overflow: hidden;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(300px, 420px);
            gap: 28px;
            align-items: stretch;
            padding: clamp(28px, 5vw, 56px);
            border: 1px solid rgba(var(--prime-accent-rgb),.16);
            border-radius: 34px;
            background:
                radial-gradient(circle at 16% 14%, rgba(var(--prime-accent-rgb),.16), transparent 36%),
                linear-gradient(135deg, rgba(13, 27, 16, .94), rgba(5, 12, 7, .92));
            box-shadow: 0 38px 120px rgba(0, 0, 0, .48), inset 0 1px rgba(255, 255, 255, .035);
        }

        .hp-legacy-hero::after {
            content: "";
            position: absolute;
            right: -70px;
            top: -80px;
            width: 280px;
            height: 280px;
            border-radius: 999px;
            background: rgba(var(--prime-accent-rgb),.10);
            filter: blur(2px);
            pointer-events: none;
        }

        .hp-legacy-kicker {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--prime-accent-hover);
            font-size: 12px;
            font-weight: 950;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .hp-legacy-kicker i {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: var(--prime-accent);
            box-shadow: 0 0 18px rgba(var(--prime-accent-rgb),.85);
        }

        .hp-legacy-hero h1 {
            max-width: 760px;
            margin: 18px 0 14px;
            color: #fff;
            font-size: clamp(42px, 7vw, 84px);
            line-height: .92;
            font-weight: 1000;
            letter-spacing: -.07em;
        }

        .hp-legacy-hero h1 strong {
            color: var(--prime-accent);
            font-weight: inherit;
        }

        .hp-legacy-hero p {
            max-width: 760px;
            color: rgba(223, 232, 221, .82);
            font-size: 16px;
            line-height: 1.75;
        }

        .hp-legacy-actions,
        .hp-legacy-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 24px;
        }

        .hp-legacy-btn,
        .hp-legacy-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 16px;
            border: 1px solid rgba(var(--prime-accent-rgb),.16);
            border-radius: 999px;
            background: rgba(9, 17, 11, .72);
            color: var(--prime-accent-hover);
            font-size: 13px;
            font-weight: 900;
            text-decoration: none;
            transition: transform .18s ease, border-color .18s ease, background .18s ease;
        }

        .hp-legacy-btn:hover,
        .hp-legacy-tab:hover,
        .hp-legacy-tab.is-active {
            transform: translateY(-1px);
            border-color: rgba(var(--prime-accent-rgb),.34);
            background: rgba(var(--prime-accent-rgb),.11);
            color: #fff;
        }

        .hp-legacy-btn--primary {
            background: linear-gradient(135deg, var(--prime-accent), var(--prime-accent-strong));
            color: #071006;
            border-color: transparent;
            box-shadow: 0 16px 38px rgba(var(--prime-accent-rgb),.22);
        }

        .hp-legacy-stats {
            display: grid;
            gap: 12px;
            align-content: end;
            z-index: 1;
        }

        .hp-legacy-stat {
            position: relative;
            overflow: hidden;
            padding: 18px;
            border: 1px solid rgba(var(--prime-accent-rgb),.14);
            border-radius: 22px;
            background: linear-gradient(180deg, rgba(18, 25, 21, .88), rgba(9, 17, 11, .88));
            box-shadow: inset 0 1px rgba(255, 255, 255, .045);
        }

        .hp-legacy-stat span {
            display: block;
            color: #aeb8af;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .hp-legacy-stat strong {
            display: block;
            margin-top: 8px;
            color: #fff;
            font-size: 30px;
            font-weight: 1000;
            letter-spacing: -.04em;
        }

        .hp-legacy-section-title {
            scroll-margin-top: 150px;
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: end;
            margin: 36px 0 18px;
        }

        .hp-legacy-section-title span {
            display: block;
            color: var(--prime-accent);
            font-size: 12px;
            font-weight: 950;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .hp-legacy-section-title h2 {
            margin: 8px 0 0;
            color: #fff;
            font-size: clamp(28px, 4vw, 44px);
            line-height: 1;
            font-weight: 1000;
            letter-spacing: -.055em;
        }

        .hp-legacy-section-title p {
            max-width: 520px;
            margin: 0;
            color: rgba(223, 232, 221, .72);
            line-height: 1.65;
            font-size: 14px;
            text-align: right;
        }

        .hp-legacy-podium {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            align-items: end;
        }

        .hp-legacy-podium-card {
            position: relative;
            overflow: hidden;
            min-height: 330px;
            padding: 24px 22px;
            border: 1px solid color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 24%, transparent);
            border-radius: 30px;
            background:
                radial-gradient(circle at 50% 8%, color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 18%, transparent), transparent 34%),
                linear-gradient(180deg, rgba(18, 25, 21, .90), rgba(7, 13, 9, .94));
            box-shadow: 0 28px 72px rgba(0, 0, 0, .34);
            text-align: center;
        }

        .hp-legacy-podium-card.is-first {
            min-height: 386px;
            border-color: color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 44%, transparent);
            box-shadow: 0 38px 100px color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 14%, transparent), 0 28px 72px rgba(0, 0, 0, .40);
        }

        .hp-legacy-rank-badge {
            position: absolute;
            left: 18px;
            top: 18px;
            display: inline-flex;
            min-width: 50px;
            min-height: 46px;
            padding: 7px 9px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 15%, transparent);
            color: #f4ffed;
            font-weight: 1000;
            line-height: 1;
            border: 1px solid color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 24%, transparent);
        }

        .hp-legacy-rank-badge b {
            font-size: 13px;
        }

        .hp-legacy-podium-card .hp-legacy-rank-badge small {
            margin: 4px 0 0;
            color: rgba(var(--prime-accent-rgb),.76);
            font-size: 8px;
            font-weight: 900;
            line-height: 1;
            text-transform: uppercase;
        }

        .hp-legacy-avatar {
            width: 150px;
            height: 180px;
            margin: 22px auto 0;
            display: flex;
            align-items: end;
            justify-content: center;
            border-radius: 26px;
            background:
                radial-gradient(circle at 50% 70%, color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 22%, transparent), transparent 48%),
                color-mix(in srgb, var(--podium-accent, var(--prime-accent)) 6%, transparent);
            overflow: hidden;
        }

        .hp-legacy-podium-card.is-first .hp-legacy-avatar {
            width: 178px;
            height: 214px;
        }

        .hp-legacy-avatar img {
            display: block;
            width: auto;
            height: auto;
            max-width: 142px;
            max-height: 170px;
            image-rendering: pixelated;
            transform: translateY(8px);
        }

        .hp-legacy-podium-card.is-first .hp-legacy-avatar img {
            max-width: 166px;
            max-height: 198px;
        }

        .hp-legacy-avatar--room {
            align-items: center;
            color: var(--podium-accent, var(--prime-accent));
        }

        .hp-legacy-avatar--room svg {
            width: 72px;
            height: 72px;
        }

        .hp-legacy-podium-card h3 {
            margin: 18px 0 6px;
            color: #fff;
            font-size: 23px;
            font-weight: 1000;
            letter-spacing: -.04em;
        }

        .hp-legacy-podium-card p {
            margin: 0;
            color: var(--podium-accent, var(--prime-accent));
            font-size: 15px;
            font-weight: 950;
        }

        .hp-legacy-podium-card small {
            display: block;
            margin-top: 8px;
            color: rgba(223, 232, 221, .62);
            font-size: 12px;
            font-weight: 700;
        }

        .hp-legacy-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            align-items: start;
        }

        .hp-legacy-board {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(var(--prime-accent-rgb),.14);
            border-radius: 28px;
            background: linear-gradient(180deg, rgba(18, 25, 21, .88), rgba(9, 17, 11, .91));
            box-shadow: 0 30px 84px rgba(0, 0, 0, .30), inset 0 1px rgba(255, 255, 255, .045);
        }

        .hp-legacy-board::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 12% 0%, var(--legacy-accent-soft), transparent 32%),
                linear-gradient(180deg, rgba(255,255,255,.025), transparent 26%);
            pointer-events: none;
        }

        .hp-legacy-board__head {
            position: relative;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 22px 22px 18px;
            border-bottom: 1px solid rgba(var(--prime-accent-rgb),.10);
        }

        .hp-legacy-board__icon {
            display: inline-flex;
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: var(--legacy-accent-soft);
            color: var(--legacy-accent);
            border: 1px solid rgba(255, 255, 255, .06);
        }

        .hp-legacy-board__icon svg,
        .hp-legacy-entry__avatar--room svg {
            width: 27px;
            height: 27px;
        }

        .hp-legacy-board__copy > span {
            display: block;
            color: var(--legacy-accent);
            font-size: 11px;
            font-weight: 950;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .hp-legacy-board__head h3 {
            margin: 4px 0 0;
            color: #fff;
            font-size: 26px;
            font-weight: 1000;
            letter-spacing: -.045em;
        }

        .hp-legacy-board__description {
            position: relative;
            margin: 0;
            padding: 0 22px 18px 90px;
            color: rgba(223, 232, 221, .64);
            font-size: 12px;
            line-height: 1.55;
            border-bottom: 1px solid rgba(var(--prime-accent-rgb),.08);
        }

        .hp-legacy-board__body {
            position: relative;
            display: grid;
            gap: 10px;
            padding: 18px;
        }

        .hp-legacy-entry {
            display: grid;
            grid-template-columns: 48px 60px minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 12px;
            border-radius: 18px;
            background: rgba(5, 12, 7, .54);
            border: 1px solid rgba(var(--prime-accent-rgb),.075);
        }

        .hp-legacy-entry__rank {
            display: inline-flex;
            width: 44px;
            min-height: 40px;
            padding: 5px 3px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: rgba(255, 255, 255, .045);
            color: var(--prime-accent-hover);
            font-weight: 1000;
            line-height: 1;
        }

        .hp-legacy-entry__rank b {
            font-size: 12px;
        }

        .hp-legacy-entry__rank small {
            margin-top: 3px;
            color: rgba(var(--prime-accent-rgb),.68);
            font-size: 7px;
            font-weight: 900;
            line-height: 1;
            text-transform: uppercase;
        }

        .hp-legacy-entry__avatar {
            width: 60px;
            height: 60px;
            border-radius: 19px;
            overflow: hidden;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            background: radial-gradient(circle at 50% 38%, rgba(var(--prime-accent-rgb),.18), transparent 56%), rgba(var(--prime-accent-rgb),.05);
        }

        .hp-legacy-entry__avatar img {
            display: block;
            width: 56px;
            max-width: none;
            transform: translateY(-2px);
            image-rendering: pixelated;
        }

        .hp-legacy-entry__avatar--room {
            align-items: center;
            background: radial-gradient(circle at 50% 50%, rgba(var(--prime-accent-rgb),.20), transparent 58%), rgba(var(--prime-accent-rgb),.06);
        }

        .hp-legacy-entry__avatar--room {
            color: var(--prime-accent);
        }

        .hp-legacy-entry__user strong {
            display: block;
            color: #fff;
            font-size: 15px;
            font-weight: 1000;
            letter-spacing: -.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .hp-legacy-entry__user span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
            color: rgba(223, 232, 221, .62);
            font-size: 12px;
            font-weight: 700;
        }

        .hp-legacy-entry__user span i {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #647067;
        }

        .hp-legacy-entry__user span.is-online i {
            background: #8edb32;
            box-shadow: 0 0 12px rgba(142, 219, 50, .75);
        }

        .hp-legacy-entry__value {
            color: var(--legacy-accent);
            font-size: 14px;
            font-weight: 1000;
            text-align: right;
            white-space: nowrap;
        }

        .hp-legacy-empty {
            padding: 24px;
            border-radius: 20px;
            background: rgba(5, 12, 7, .54);
            color: rgba(223, 232, 221, .72);
            font-size: 14px;
            font-weight: 750;
            line-height: 1.6;
            text-align: center;
            border: 1px dashed rgba(var(--prime-accent-rgb),.16);
        }

        .hp-legacy-board.is-hidden {
            display: none;
        }

        .hp-legacy-board.is-selected {
            grid-column: 1 / -1;
        }

        .hp-legacy-board.is-selected .hp-legacy-board__body {
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        }

        .hp-legacy-empty--global {
            grid-column: 1 / -1;
        }

        @media (max-width: 980px) {
            .hp-legacy-hero,
            .hp-legacy-podium,
            .hp-legacy-grid {
                grid-template-columns: 1fr;
            }

            .hp-legacy-section-title {
                align-items: start;
                flex-direction: column;
            }

            .hp-legacy-section-title p {
                text-align: left;
            }

            .hp-legacy-podium-card,
            .hp-legacy-podium-card.is-first {
                min-height: auto;
            }

            .hp-legacy-board.is-selected .hp-legacy-board__body {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .hp-legacy-page {
                padding-top: 118px;
            }

            .hp-legacy-shell {
                width: min(100% - 20px, 1180px);
            }

            .hp-legacy-hero {
                padding: 22px;
                border-radius: 24px;
            }

            .hp-legacy-hero h1 {
                font-size: clamp(40px, 14vw, 58px);
            }

            .hp-legacy-actions {
                display: grid;
                grid-template-columns: 1fr;
            }

            .hp-legacy-btn {
                width: 100%;
            }

            .hp-legacy-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 6px;
                scrollbar-width: none;
                -webkit-overflow-scrolling: touch;
            }

            .hp-legacy-tabs::-webkit-scrollbar {
                display: none;
            }

            .hp-legacy-tab {
                flex: 0 0 auto;
            }

            .hp-legacy-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .hp-legacy-stat {
                padding: 14px;
            }

            .hp-legacy-stat strong {
                font-size: 23px;
            }

            .hp-legacy-podium-card,
            .hp-legacy-podium-card.is-first {
                padding: 22px 18px;
            }

            .hp-legacy-board__head {
                padding: 18px;
            }

            .hp-legacy-board__description {
                padding: 0 18px 16px;
            }

            .hp-legacy-board__body {
                padding: 14px;
            }

            .hp-legacy-entry {
                grid-template-columns: 44px 54px minmax(0, 1fr);
                gap: 9px;
                padding: 10px;
            }

            .hp-legacy-entry__value {
                grid-column: 3;
                text-align: left;
                margin-top: -6px;
            }
        }
    </style>

    <section class="hp-legacy-page">
        <div class="hp-legacy-bg" aria-hidden="true"></div>

        <div class="hp-legacy-shell">
            <header class="hp-legacy-hero">
                <div>
                    <span class="hp-legacy-kicker"><i></i> Habbo Prime Legacy</span>
                    <h1>Die Besten des Hotels. <strong>Auf einen Blick.</strong></h1>
                    <p>
                        Ranglisten zeigen, welche Bewohner bei {{ $hotelName }} gerade vorne liegen:
                        Taler, Aktivität, Räume, Home-Bewertungen, Respekt und Erfolge werden in einem modernen Prime-Bereich zusammengeführt.
                    </p>

                    <div class="hp-legacy-actions">
                        <a href="#ranglisten" class="hp-legacy-btn hp-legacy-btn--primary">Ranglisten ansehen</a>
                        @if(\Illuminate\Support\Facades\Route::has('community.index'))
                            <a href="{{ route('community.index') }}" class="hp-legacy-btn">Zur Community</a>
                        @endif
                    </div>

                    <div class="hp-legacy-tabs" aria-label="Ranglisten filtern">
                        <button class="hp-legacy-tab is-active" type="button" data-hp-legacy-tab="all" aria-pressed="true">Alle</button>
                        @foreach($leaderboards->where('show_in_tabs', true) as $board)
                            <button class="hp-legacy-tab" type="button" data-hp-legacy-tab="{{ $board['key'] }}" aria-pressed="false">
                                {{ $board['title'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <aside class="hp-legacy-stats" aria-label="Ranglisten-Statistik">
                    @foreach($stats as $stat)
                        <div class="hp-legacy-stat">
                            <span>{{ $stat['label'] }}</span>
                            <strong>{{ $stat['value'] }}</strong>
                        </div>
                    @endforeach
                </aside>
            </header>

            @if($podiumBoard)
                <div class="hp-legacy-section-title">
                    <div>
                        <span>Podium</span>
                        <h2>Top 3 · {{ $podiumBoard['title'] }}</h2>
                    </div>
                    <p>
                        Bei Gleichstand wird der Rang geteilt. Innerhalb eines Gleichstands erfolgt die Anzeige alphabetisch. Teamaccounts werden aus den öffentlichen Ranglisten ausgeblendet.
                    </p>
                </div>

                <section
                    class="hp-legacy-podium"
                    aria-label="Top 3 {{ $podiumBoard['title'] }}"
                    style="--podium-accent: {{ $podiumBoard['accent'] ?? '#8edb32' }};"
                >
                    @foreach($podiumOrder as $orderIndex => $entryIndex)
                        @php
                            $entry = $podium->get($entryIndex);
                        @endphp

                        @if($entry)
                            <article class="hp-legacy-podium-card {{ $podiumClasses[$orderIndex] ?? '' }}">
                                <span
                                    class="hp-legacy-rank-badge"
                                    @if($entry['is_tied'] ?? false) title="Geteilter Rang" @endif
                                >
                                    <b>#{{ $entry['rank'] }}</b>
                                    @if($entry['is_tied'] ?? false)
                                        <small>geteilt</small>
                                    @endif
                                </span>
                                @if(($entry['kind'] ?? 'user') === 'room')
                                    <div class="hp-legacy-avatar hp-legacy-avatar--room" aria-hidden="true">
                                        {!! $iconSvg('room') !!}
                                    </div>
                                @else
                                    <div class="hp-legacy-avatar">
                                        <img
                                            src="{{ $avatarUrl($entry, 'sml') }}"
                                            alt="{{ $entry['username'] }}"
                                        >
                                    </div>
                                @endif
                                <h3>{{ $entry['username'] }}</h3>
                                <p>{{ $entry['display_value'] }}</p>
                                @if(!empty($entry['motto']))
                                    <small>{{ \Illuminate\Support\Str::limit($entry['motto'], 64) }}</small>
                                @else
                                    <small>{{ $entry['online'] ? 'Gerade online' : 'Bewohner' }}</small>
                                @endif
                            </article>
                        @endif
                    @endforeach
                </section>
            @endif

            <div class="hp-legacy-section-title" id="ranglisten">
                <div>
                    <span>Legacy</span>
                    <h2>Alle Ranglisten</h2>
                </div>
                <p>
                    Wähle eine aktive Kategorie und entdecke, welche Bewohner oder Räume aktuell vorne liegen. Kategorien ohne aussagekräftige Werte werden nicht öffentlich angezeigt.
                </p>
            </div>

            <section class="hp-legacy-grid" aria-label="Alle Ranglisten">
                @forelse($leaderboards as $board)
                    @php
                        $entries = collect($board['entries'] ?? []);
                        $accent = $board['accent'] ?? '#8edb32';
                    @endphp

                    <article
                        class="hp-legacy-board"
                        data-hp-legacy-board="{{ $board['key'] }}"
                        style="--legacy-accent: {{ $accent }}; --legacy-accent-soft: {{ $accent }}22;"
                    >
                        <header class="hp-legacy-board__head">
                            <span class="hp-legacy-board__icon">
                                {!! $iconSvg((string) ($board['icon'] ?? 'trophy')) !!}
                            </span>
                            <div class="hp-legacy-board__copy">
                                <span>{{ $board['kicker'] }}</span>
                                <h3>{{ $board['title'] }}</h3>
                            </div>
                        </header>

                        @if(!empty($board['description']))
                            <p class="hp-legacy-board__description">{{ $board['description'] }}</p>
                        @endif

                        <div class="hp-legacy-board__body">
                            @forelse($entries as $entry)
                                <div class="hp-legacy-entry">
                                    <span
                                        class="hp-legacy-entry__rank"
                                        @if($entry['is_tied'] ?? false) title="Geteilter Rang" @endif
                                    >
                                        <b>#{{ $entry['rank'] }}</b>
                                        @if($entry['is_tied'] ?? false)
                                            <small>geteilt</small>
                                        @endif
                                    </span>

                                    @if(($entry['kind'] ?? 'user') === 'room')
                                        <span class="hp-legacy-entry__avatar hp-legacy-entry__avatar--room" aria-hidden="true">
                                            {!! $iconSvg((string) ($entry['icon'] ?? 'room')) !!}
                                        </span>
                                    @else
                                        <span class="hp-legacy-entry__avatar">
                                            <img
                                                src="{{ $avatarUrl($entry, 'std') }}"
                                                alt="{{ $entry['username'] }}"
                                                width="56"
                                                height="92"
                                                loading="lazy"
                                            >
                                        </span>
                                    @endif

                                    <span class="hp-legacy-entry__user">
                                        <strong>{{ $entry['title'] ?? $entry['username'] }}</strong>
                                        <span class="{{ ($entry['online'] ?? false) ? 'is-online' : '' }}">
                                            <i></i>{{ $entry['status_label'] ?? (($entry['online'] ?? false) ? 'online' : 'offline') }}
                                        </span>
                                    </span>
                                    <span class="hp-legacy-entry__value">{{ $entry['display_value'] }}</span>
                                </div>
                            @empty
                                <div class="hp-legacy-empty">
                                    Für diese Rangliste gibt es aktuell noch keine aussagekräftigen Werte.
                                </div>
                            @endforelse
                        </div>
                    </article>
                @empty
                    <div class="hp-legacy-empty hp-legacy-empty--global">
                        Aktuell stehen noch keine aussagekräftigen Ranglisten zur Verfügung.
                    </div>
                @endforelse
            </section>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabs = document.querySelectorAll('[data-hp-legacy-tab]');
            const boards = document.querySelectorAll('[data-hp-legacy-board]');

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    const selected = tab.getAttribute('data-hp-legacy-tab');

                    tabs.forEach(function (item) {
                        const isActive = item === tab;
                        item.classList.toggle('is-active', isActive);
                        item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    });

                    boards.forEach(function (board) {
                        const shouldShow = selected === 'all' || board.getAttribute('data-hp-legacy-board') === selected;
                        board.classList.toggle('is-hidden', ! shouldShow);
                        board.classList.toggle('is-selected', selected !== 'all' && shouldShow);
                    });

                    const target = document.getElementById('ranglisten');
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        });
    </script>
</x-app-layout>
