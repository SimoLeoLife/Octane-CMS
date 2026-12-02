<x-app-layout>
    @push('title', $user->username . ' – Öffentliches Profil')

    @php
        $accent = $profileSettings['accent'] ?? '#8edb32';
        $bio = $profileSettings['bio'] ?: null;
        $avatarImager = rtrim((string) setting('avatar_imager', ''), '/');
        $avatarUrl = $avatarImager !== '' && trim((string) $user->look) !== ''
            ? $avatarImager . '/' . $user->look . '&direction=2&head_direction=2&gesture=sml&action=wav&size=l'
            : asset('/assets/images/dusk/me_circle_image.png');
        $roomThumb = rtrim((string) setting('room_thumbnail_path', ''), '/');
        $badgePath = rtrim((string) setting('badges_path', ''), '/');
        $groupBadgePath = rtrim((string) setting('group_badge_path', ''), '/');
        $canManageGuestbook = Auth::check()
            && ((int) Auth::id() === (int) $user->id || (int) Auth::user()->rank >= (int) setting('min_staff_rank', 999999));

        $icon = static function (string $name): string {
            $icons = [
                'badge' => '<path d="m12 3 2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4-3.9-3.8 5.4-.8L12 3Z"></path>',
                'friends' => '<circle cx="8" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M2.5 20c.4-4 2.4-6 5.5-6s5.1 2 5.5 6M13.5 15c3.2-.5 5.4 1.2 6 5"></path>',
                'room' => '<path d="M4 4h16v16H4z"></path><path d="M8 20V7h8v13M13 13h.01"></path>',
                'camera' => '<path d="M4 7h3l1.4-2h7.2L17 7h3a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Z"></path><circle cx="12" cy="13" r="3.5"></circle>',
                'group' => '<circle cx="8" cy="8" r="3"></circle><circle cx="17" cy="8" r="3"></circle><path d="M2 20c.4-4 2.4-6 6-6s5.6 2 6 6M12 20c.4-4 2.1-6 5-6s4.6 2 5 6"></path>',
                'home' => '<path d="m3 11 9-7 9 7"></path><path d="M5 10v10h14V10M9 20v-6h6v6"></path>',
                'activity' => '<path d="m13 2-8 12h7l-1 8 8-12h-7l1-8Z"></path>',
                'message' => '<path d="M4 4h16v12H8l-4 4V4Z"></path>',
                'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"></rect><path d="M8 3v4M16 3v4M3 10h18"></path>',
                'clock' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
                'lock' => '<rect x="5" y="10" width="14" height="11" rx="3"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path>',
                'settings' => '<circle cx="12" cy="12" r="3"></circle><path d="M19 12a7 7 0 0 0-.1-1l2-1.5-2-3.4-2.4 1A8 8 0 0 0 15 6l-.3-2.6h-4L10.4 6a8 8 0 0 0-1.5.9l-2.4-1-2 3.4 2 1.5a7 7 0 0 0 0 2.2l-2 1.5 2 3.4 2.4-1a8 8 0 0 0 1.5.9l.3 2.6h4l.3-2.6a8 8 0 0 0 1.5-.9l2.4 1 2-3.4-2-1.5a7 7 0 0 0 .1-1Z"></path>',
                'share' => '<circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="m8.7 10.7 6.6-3.8M8.7 13.3l6.6 3.8"></path>',
                'user-plus' => '<circle cx="9" cy="8" r="4"></circle><path d="M2.5 21c.5-5 2.7-7.5 6.5-7.5s6 2.5 6.5 7.5M18 8v6M15 11h6"></path>',
                'check' => '<path d="m5 12 4 4L19 6"></path>',
                'login' => '<path d="M10 5H5v14h5M14 8l4 4-4 4M18 12H9"></path>',
            ];

            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? $icons['activity']) . '</svg>';
        };
    @endphp

    <style>
        .hp-public-profile {
            --profile-accent: {{ $accent }};
            position: relative;
            min-height: 100vh;
            padding: 126px 0 42px;
            color: #f5fbf2;
        }

        .hp-public-profile__bg {
            position: fixed;
            inset: 0;
            z-index: -3;
            background:
                linear-gradient(180deg, rgba(3, 11, 7, .74), rgba(2, 7, 5, .97) 75%, #010403),
                radial-gradient(circle at 24% 4%, color-mix(in srgb, var(--profile-accent) 16%, transparent), transparent 35%),
                radial-gradient(circle at 80% 12%, rgba(var(--prime-accent-rgb),.15), transparent 36%),
                url('/assets/images/dusk/background_image.png') center top / cover fixed no-repeat;
            filter: saturate(.82);
        }

        .hp-public-profile__bg::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(0, 0, 0, .48), rgba(0, 0, 0, .08) 48%, rgba(0, 0, 0, .5)),
                radial-gradient(circle at 50% 0%, color-mix(in srgb, var(--profile-accent) 8%, transparent), transparent 40%);
        }

        .hp-profile-banner--aurora .hp-public-profile__bg {
            background:
                linear-gradient(180deg, rgba(3, 9, 11, .70), rgba(3, 5, 10, .97) 76%, #010304),
                radial-gradient(circle at 18% 72%, color-mix(in srgb, var(--profile-accent) 24%, transparent), transparent 34%),
                radial-gradient(circle at 82% 8%, rgba(135, 102, 255, .22), transparent 34%),
                radial-gradient(circle at 68% 62%, rgba(52, 201, 207, .12), transparent 30%),
                url('/assets/images/dusk/background_image.png') center top / cover fixed no-repeat;
        }

        .hp-profile-banner--aurora .hp-profile-hero::before {
            background:
                radial-gradient(circle at 12% 72%, color-mix(in srgb, var(--profile-accent) 31%, transparent), transparent 34%),
                radial-gradient(circle at 82% 12%, rgba(145, 104, 255, .21), transparent 32%),
                linear-gradient(115deg, rgba(0, 0, 0, .04), rgba(0, 0, 0, .34));
        }

        .hp-profile-banner--minimal .hp-public-profile__bg {
            background:
                linear-gradient(180deg, rgba(3, 9, 5, .90), rgba(1, 5, 3, .99)),
                url('/assets/images/dusk/background_image.png') center top / cover fixed no-repeat;
            filter: saturate(.55);
        }

        .hp-profile-banner--minimal .hp-profile-card {
            border-color: rgba(255, 255, 255, .075);
            background: rgba(6, 13, 8, .96);
            box-shadow: 0 18px 54px rgba(0, 0, 0, .30), inset 0 1px rgba(255, 255, 255, .025);
            backdrop-filter: none;
        }

        .hp-profile-banner--minimal .hp-profile-hero::before {
            opacity: .34;
        }

        .hp-profile-banner--minimal .hp-profile-avatar__ring::before,
        .hp-profile-banner--minimal .hp-profile-avatar__ring::after {
            display: none;
        }

        .hp-public-profile__shell {
            width: min(1220px, calc(100% - 32px));
            margin: 0 auto;
        }

        .hp-profile-card {
            border: 1px solid color-mix(in srgb, var(--profile-accent) 17%, transparent);
            border-radius: 26px;
            background: linear-gradient(180deg, rgba(17, 27, 20, .93), rgba(6, 13, 8, .94));
            box-shadow: 0 28px 84px rgba(0, 0, 0, .36), inset 0 1px rgba(255, 255, 255, .035);
            backdrop-filter: blur(18px);
        }

        .hp-profile-hero {
            position: relative;
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr) 270px;
            gap: 28px;
            min-height: 420px;
            padding: 34px;
            overflow: hidden;
        }

        .hp-profile-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 16% 16%, color-mix(in srgb, var(--profile-accent) 24%, transparent), transparent 34%),
                radial-gradient(circle at 76% 18%, rgba(255, 255, 255, .055), transparent 28%),
                linear-gradient(90deg, rgba(0, 0, 0, .03), rgba(0, 0, 0, .32));
            pointer-events: none;
        }

        .hp-profile-hero > * { position: relative; z-index: 2; }

        .hp-profile-avatar {
            position: relative;
            display: grid;
            place-items: center;
            min-height: 330px;
        }

        .hp-profile-avatar__ring {
            position: absolute;
            width: 250px;
            height: 250px;
            border-radius: 50%;
            border: 1px solid color-mix(in srgb, var(--profile-accent) 30%, transparent);
            background: radial-gradient(circle, color-mix(in srgb, var(--profile-accent) 17%, transparent), transparent 68%);
            box-shadow: 0 0 72px color-mix(in srgb, var(--profile-accent) 15%, transparent);
        }

        .hp-profile-avatar__ring::before,
        .hp-profile-avatar__ring::after {
            content: '';
            position: absolute;
            border-radius: inherit;
            border: 1px solid color-mix(in srgb, var(--profile-accent) 15%, transparent);
        }

        .hp-profile-avatar__ring::before { inset: 22px; }
        .hp-profile-avatar__ring::after { inset: 50px; }

        .hp-profile-avatar img {
            position: relative;
            z-index: 2;
            display: block;
            width: auto;
            max-width: 230px;
            max-height: 320px;
            image-rendering: pixelated;
            filter: drop-shadow(0 28px 28px rgba(0, 0, 0, .56));
            transform: translateY(14px);
        }

        .hp-profile-identity {
            align-self: center;
        }

        .hp-profile-kicker {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            min-height: 32px;
            padding: 0 13px;
            border-radius: 999px;
            color: color-mix(in srgb, var(--profile-accent) 80%, white);
            background: color-mix(in srgb, var(--profile-accent) 11%, transparent);
            border: 1px solid color-mix(in srgb, var(--profile-accent) 25%, transparent);
            font-size: 10px;
            font-weight: 950;
            letter-spacing: .09em;
            text-transform: uppercase;
        }

        .hp-profile-kicker i {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #737d72;
        }

        .hp-profile-kicker i.is-online {
            background: var(--profile-accent);
            box-shadow: 0 0 18px color-mix(in srgb, var(--profile-accent) 70%, transparent);
        }

        .hp-profile-identity h1 {
            margin: 18px 0 8px;
            font-size: clamp(48px, 6vw, 82px);
            line-height: .94;
            letter-spacing: -.065em;
            font-weight: 1000;
        }

        .hp-profile-motto {
            margin: 0;
            color: color-mix(in srgb, var(--profile-accent) 80%, white);
            font-size: 18px;
            font-weight: 850;
        }

        .hp-profile-bio {
            max-width: 650px;
            margin: 18px 0 0;
            color: #bac6ba;
            font-size: 15px;
            line-height: 1.72;
        }

        .hp-profile-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .hp-profile-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 44px;
            padding: 0 17px;
            border-radius: 13px;
            text-decoration: none !important;
            border: 1px solid rgba(255, 255, 255, .09);
            color: #eef7eb !important;
            background: rgba(255, 255, 255, .055);
            font-size: 11px;
            font-weight: 950;
            letter-spacing: .035em;
            text-transform: uppercase;
            transition: transform .18s ease, border-color .18s ease, background .18s ease;
        }

        .hp-profile-button svg { width: 17px; height: 17px; }
        .hp-profile-button:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--profile-accent) 32%, transparent); }

        .hp-profile-action-form {
            display: inline-flex;
            margin: 0;
        }

        .hp-profile-button:disabled,
        .hp-profile-button.is-disabled {
            cursor: default;
            opacity: .72;
            transform: none;
        }

        .hp-profile-button.is-loading {
            cursor: wait;
            opacity: .78;
            transform: none;
        }

        .hp-profile-button.is-loading svg {
            animation: hp-profile-submit-pulse .7s ease-in-out infinite alternate;
        }

        @keyframes hp-profile-submit-pulse {
            to { opacity: .32; transform: scale(.82); }
        }

        .hp-profile-button--status {
            color: color-mix(in srgb, var(--profile-accent) 72%, white) !important;
            border-color: color-mix(in srgb, var(--profile-accent) 22%, transparent);
            background: color-mix(in srgb, var(--profile-accent) 8%, transparent);
        }

        .hp-profile-share-status {
            flex: 1 0 100%;
            min-height: 17px;
            color: #829082;
            font-size: 10px;
        }

        .hp-profile-button--primary {
            color: #071006 !important;
            background: linear-gradient(135deg, color-mix(in srgb, var(--profile-accent) 90%, white), var(--profile-accent));
            border-color: color-mix(in srgb, var(--profile-accent) 62%, transparent);
        }

        .hp-profile-meta {
            align-self: center;
            display: grid;
            gap: 11px;
        }

        .hp-profile-meta article {
            min-height: 78px;
            padding: 15px;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, .07);
            background: rgba(255, 255, 255, .045);
        }

        .hp-profile-meta span {
            display: block;
            color: #879486;
            font-size: 9px;
            font-weight: 950;
            letter-spacing: .09em;
            text-transform: uppercase;
        }

        .hp-profile-meta strong {
            display: block;
            margin-top: 5px;
            color: #fff;
            font-size: 16px;
        }

        .hp-profile-stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
            margin: 16px 0;
        }

        .hp-profile-stat {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 92px;
            padding: 15px;
        }

        .hp-profile-stat__icon,
        .hp-profile-section__icon {
            display: grid;
            place-items: center;
            flex: 0 0 43px;
            width: 43px;
            height: 43px;
            border-radius: 14px;
            color: var(--profile-accent);
            background: color-mix(in srgb, var(--profile-accent) 10%, transparent);
            border: 1px solid color-mix(in srgb, var(--profile-accent) 20%, transparent);
        }

        .hp-profile-stat__icon svg,
        .hp-profile-section__icon svg { width: 21px; height: 21px; }

        .hp-profile-stat strong {
            display: block;
            color: #fff;
            font-size: 25px;
            line-height: 1;
        }

        .hp-profile-stat span:last-child {
            display: block;
            margin-top: 4px;
            color: #8f9b90;
            font-size: 9px;
            font-weight: 950;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .hp-profile-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.38fr) minmax(330px, .82fr);
            gap: 16px;
            align-items: start;
        }

        .hp-profile-stack { display: grid; gap: 16px; }

        .hp-profile-section {
            padding: 22px;
        }

        .hp-profile-section__head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 18px;
        }

        .hp-profile-section__head > div:first-child {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .hp-profile-section__head small {
            display: block;
            color: var(--profile-accent);
            font-size: 9px;
            font-weight: 950;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .hp-profile-section__count {
            align-self: center;
            color: #879486;
            font-size: 9px;
            font-weight: 950;
            letter-spacing: .06em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .hp-profile-section__head h2 {
            margin: 4px 0 0;
            color: #fff;
            font-size: 25px;
            line-height: 1.05;
            letter-spacing: -.04em;
            font-weight: 1000;
        }

        .hp-profile-empty {
            display: grid;
            place-items: center;
            min-height: 145px;
            padding: 24px;
            text-align: center;
            color: #8f9b90;
            border: 1px dashed color-mix(in srgb, var(--profile-accent) 18%, transparent);
            border-radius: 18px;
            background: rgba(3, 9, 5, .38);
        }

        .hp-profile-empty svg { width: 30px; height: 30px; margin-bottom: 10px; color: var(--profile-accent); }

        .hp-profile-timeline { display: grid; gap: 10px; }

        .hp-profile-timeline article {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            padding: 13px;
            border-radius: 16px;
            background: rgba(3, 9, 5, .52);
            border: 1px solid rgba(255, 255, 255, .055);
        }

        .hp-profile-timeline__icon {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 13px;
            color: var(--profile-accent);
            background: color-mix(in srgb, var(--profile-accent) 10%, transparent);
        }

        .hp-profile-timeline__icon svg { width: 19px; height: 19px; }
        .hp-profile-timeline strong { display: block; font-size: 13px; }
        .hp-profile-timeline p { margin: 4px 0 0; color: #8f9b90; font-size: 11px; }
        .hp-profile-timeline time { color: #748074; font-size: 9px; font-weight: 850; white-space: nowrap; }

        .hp-profile-photo-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .hp-profile-photo {
            position: relative;
            overflow: hidden;
            aspect-ratio: 1 / 1;
            border-radius: 17px;
            background: #061008;
        }

        .hp-profile-photo > img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            image-rendering: pixelated;
            transition: filter .18s ease;
        }

        .hp-profile-photo:hover > img { filter: brightness(1.08); }

        .hp-profile-photo time {
            position: absolute;
            right: 8px;
            bottom: 8px;
            padding: 6px 8px;
            border-radius: 9px;
            color: #fff;
            background: rgba(0, 0, 0, .72);
            font-size: 9px;
            font-weight: 850;
        }

        .hp-profile-badges {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .hp-profile-badge,
        .hp-profile-group {
            display: grid;
            place-items: center;
            min-height: 78px;
            padding: 9px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, .065);
            background: rgba(255, 255, 255, .035);
        }

        .hp-profile-badge img { max-width: 52px; max-height: 52px; image-rendering: pixelated; }

        .hp-profile-group__badge {
            position: relative;
            display: grid;
            place-items: center;
            width: 54px;
            height: 54px;
        }

        .hp-profile-group__fallback {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            border-radius: 14px;
            color: var(--profile-accent);
            background: color-mix(in srgb, var(--profile-accent) 10%, transparent);
            border: 1px solid color-mix(in srgb, var(--profile-accent) 20%, transparent);
        }

        .hp-profile-group__fallback svg { width: 23px; height: 23px; }

        .hp-profile-group__badge img {
            position: absolute;
            inset: 50% auto auto 50%;
            max-width: 50px;
            max-height: 50px;
            image-rendering: pixelated;
            transform: translate(-50%, -50%);
        }

        .hp-profile-friends {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .hp-profile-friend {
            min-width: 0;
            padding: 10px 8px;
            border-radius: 16px;
            color: #eef7eb !important;
            text-align: center;
            text-decoration: none !important;
            border: 1px solid rgba(255, 255, 255, .065);
            background: rgba(255, 255, 255, .035);
            transition: transform .18s ease, border-color .18s ease;
        }

        .hp-profile-friend:hover {
            transform: translateY(-2px);
            border-color: color-mix(in srgb, var(--profile-accent) 28%, transparent);
        }

        .hp-profile-friend__avatar {
            height: 74px;
            overflow: hidden;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            border-radius: 13px;
            background: radial-gradient(circle at 50% 38%, color-mix(in srgb, var(--profile-accent) 13%, transparent), transparent 58%);
        }

        .hp-profile-friend img {
            display: block;
            width: 68px;
            max-width: none;
            image-rendering: pixelated;
            transform: translateY(-2px);
        }

        .hp-profile-friend strong {
            display: block;
            overflow: hidden;
            margin-top: 8px;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 11px;
        }

        .hp-profile-friend small {
            display: block;
            margin-top: 3px;
            color: #7f8c80;
            font-size: 8px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .hp-profile-rooms { display: grid; gap: 9px; }

        .hp-profile-room {
            display: grid;
            grid-template-columns: 72px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            padding: 10px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, .06);
            color: #eef7eb !important;
            text-decoration: none !important;
            background: rgba(3, 9, 5, .5);
            transition: transform .18s ease, border-color .18s ease, background .18s ease;
        }

        .hp-profile-room:hover {
            transform: translateY(-2px);
            border-color: color-mix(in srgb, var(--profile-accent) 28%, transparent);
            background: rgba(6, 16, 9, .72);
        }

        .hp-profile-room img {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 13px;
            image-rendering: pixelated;
        }

        .hp-profile-room strong { display: block; font-size: 12px; }
        .hp-profile-room p { margin: 4px 0 0; color: #7f8c80; font-size: 10px; line-height: 1.45; }
        .hp-profile-room__users {
            min-width: 48px;
            padding: 8px;
            border-radius: 12px;
            text-align: center;
            color: var(--profile-accent);
            background: color-mix(in srgb, var(--profile-accent) 8%, transparent);
            font-size: 11px;
            font-weight: 950;
        }

        .hp-profile-groups {
            display: grid;
            grid-template-columns: repeat(var(--profile-group-columns, 3), minmax(0, 1fr));
            gap: 10px;
        }

        .hp-profile-group {
            min-width: 0;
            text-align: center;
        }

        .hp-profile-group strong {
            width: 100%;
            margin-top: 7px;
            color: #dce7da;
            font-size: 10px;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .hp-profile-guestbook { display: grid; gap: 9px; }

        .hp-profile-guestbook article {
            display: grid;
            grid-template-columns: 48px minmax(0, 1fr) auto;
            align-items: center;
            gap: 11px;
            padding: 11px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, .06);
            background: rgba(3, 9, 5, .48);
        }

        .hp-profile-guestbook__avatar {
            width: 48px;
            height: 48px;
            overflow: hidden;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            border-radius: 13px;
            background: rgba(255, 255, 255, .035);
        }

        .hp-profile-guestbook__avatar img {
            width: 58px;
            max-width: none;
            image-rendering: pixelated;
            transform: translateY(-3px);
        }

        .hp-profile-guestbook strong { display: block; font-size: 11px; }
        .hp-profile-guestbook p { margin: 4px 0 0; color: #a4b0a3; font-size: 11px; }
        .hp-profile-guestbook time { display: block; margin-top: 4px; color: #6f7b70; font-size: 8px; }

        .hp-profile-delete {
            padding: 7px;
            border: 0;
            border-radius: 9px;
            color: #e99393;
            background: rgba(198, 64, 64, .1);
            cursor: pointer;
        }

        .hp-profile-guestbook-form {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 9px;
            margin-top: 12px;
        }

        .hp-profile-guestbook-form textarea {
            width: 100%;
            min-height: 88px;
            padding: 12px 13px;
            resize: vertical;
            border: 1px solid rgba(255, 255, 255, .09);
            border-radius: 12px;
            color: #fff;
            background: rgba(3, 9, 5, .62);
            outline: none;
            line-height: 1.5;
        }

        .hp-profile-guestbook-form textarea:focus {
            border-color: color-mix(in srgb, var(--profile-accent) 42%, transparent);
        }

        .hp-profile-guestbook-form__main {
            min-width: 0;
        }

        .hp-profile-guestbook-form__meta {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 6px;
            color: #748174;
            font-size: 9px;
        }

        .hp-profile-guestbook-form__meta b {
            color: var(--profile-accent);
        }

        .hp-profile-guestbook-note {
            margin-top: 12px;
            padding: 12px 13px;
            border-radius: 13px;
            color: #849184;
            background: rgba(255, 255, 255, .035);
            border: 1px solid rgba(255, 255, 255, .055);
            font-size: 10px;
            line-height: 1.5;
        }

        .hp-profile-alert {
            margin-bottom: 14px;
            padding: 13px 15px;
            border-radius: 14px;
            color: #ffd9d9;
            background: rgba(172, 55, 55, .15);
            border: 1px solid rgba(225, 96, 96, .23);
        }

        .hp-profile-alert--success {
            color: #dfffd4;
            background: color-mix(in srgb, var(--profile-accent) 12%, rgba(4, 12, 6, .92));
            border-color: color-mix(in srgb, var(--profile-accent) 28%, transparent);
        }

        @media (max-width: 1050px) {
            .hp-profile-hero { grid-template-columns: 250px minmax(0, 1fr); }
            .hp-profile-meta { grid-column: 1 / -1; grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .hp-profile-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .hp-profile-layout { grid-template-columns: 1fr; }
        }

        @media (max-width: 720px) {
            .hp-public-profile { padding-top: 116px; }
            .hp-public-profile__shell { width: min(100% - 20px, 1220px); }
            .hp-profile-hero { grid-template-columns: 1fr; padding: 22px; text-align: center; }
            .hp-profile-avatar { min-height: 270px; }
            .hp-profile-avatar__ring { width: 210px; height: 210px; }
            .hp-profile-avatar img { max-width: 190px; max-height: 260px; }
            .hp-profile-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                justify-content: stretch;
            }
            .hp-profile-actions > *,
            .hp-profile-action-form,
            .hp-profile-action-form .hp-profile-button {
                width: 100%;
            }
            .hp-profile-share-status { grid-column: 1 / -1; text-align: center; }
            .hp-profile-meta { grid-template-columns: 1fr; text-align: left; }
            .hp-profile-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hp-profile-section { padding: 17px; }
            .hp-profile-friends,
            .hp-profile-badges { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }

        @media (max-width: 520px) {
            .hp-profile-actions { grid-template-columns: 1fr; }
            .hp-profile-share-status { grid-column: 1; }
            .hp-profile-section__head { flex-wrap: wrap; }
            .hp-profile-section__count { width: 100%; }
        }

        @media (max-width: 480px) {
            .hp-profile-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hp-profile-photo-grid { grid-template-columns: 1fr; }
            .hp-profile-friends,
            .hp-profile-badges { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hp-profile-groups { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hp-profile-timeline article { grid-template-columns: 38px minmax(0, 1fr); }
            .hp-profile-timeline time { grid-column: 2; }
            .hp-profile-room { grid-template-columns: 58px minmax(0, 1fr); }
            .hp-profile-room img { width: 58px; height: 58px; }
            .hp-profile-room__users { grid-column: 2; justify-self: start; }
            .hp-profile-guestbook-form { grid-template-columns: 1fr; }
            .hp-profile-guestbook-form .hp-profile-button { width: 100%; }
        }

        @media (max-width: 360px) {
            .hp-profile-stats { grid-template-columns: 1fr; }
            .hp-profile-friends,
            .hp-profile-badges,
            .hp-profile-groups { grid-template-columns: 1fr; }
        }

        @media (prefers-reduced-motion: reduce) {
            .hp-public-profile *,
            .hp-public-profile *::before,
            .hp-public-profile *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style>

    <section class="hp-public-profile hp-profile-banner--{{ $profileSettings['banner_style'] ?? 'genesis' }}">
        <div class="hp-public-profile__bg"></div>

        <div class="hp-public-profile__shell">
            @if($errors->any())
                <div class="hp-profile-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            @if(session('success'))
                <div class="hp-profile-alert hp-profile-alert--success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <header class="hp-profile-card hp-profile-hero">
                <div class="hp-profile-avatar">
                    <span class="hp-profile-avatar__ring"></span>
                    <img src="{{ $avatarUrl }}" alt="Avatar von {{ $user->username }}">
                </div>

                <div class="hp-profile-identity">
                    <span class="hp-profile-kicker">
                        <i class="{{ $status['online'] === true ? 'is-online' : '' }}"></i>
                        {{ $status['label'] }}
                    </span>

                    <h1>{{ $user->username }}</h1>
                    <p class="hp-profile-motto">{{ $user->motto ?: 'Habbo – Dreaming is so easy!' }}</p>
                    <p class="hp-profile-bio">
                        {{ $bio ?: 'Dieser Bewohner hat noch keine persönliche Beschreibung hinterlegt.' }}
                    </p>

                    <div class="hp-profile-actions">
                        @if($isOwner)
                            <a class="hp-profile-button hp-profile-button--primary" href="{{ route('settings.profile') }}">
                                {!! $icon('settings') !!}
                                Profil bearbeiten
                            </a>
                        @else
                            <a class="hp-profile-button hp-profile-button--primary" href="{{ route('home.show', $user->username) }}">
                                {!! $icon('home') !!}
                                Home ansehen
                            </a>

                            @auth
                                @if($friendRequest['can_send'])
                                    <form
                                        class="hp-profile-action-form"
                                        action="{{ route('profile.friend-request', $user) }}"
                                        method="POST"
                                        data-profile-friend-request
                                    >
                                        @csrf
                                        <button class="hp-profile-button" type="submit" data-profile-friend-request-submit>
                                            {!! $icon('user-plus') !!}
                                            <span data-profile-friend-request-label>Freundschaftsanfrage</span>
                                        </button>
                                    </form>
                                @elseif(in_array($friendRequest['state'], ['friends', 'outgoing', 'incoming'], true))
                                    <button class="hp-profile-button hp-profile-button--status is-disabled" type="button" disabled>
                                        {!! $icon('check') !!}
                                        {{ $friendRequest['label'] }}
                                    </button>
                                @endif
                            @else
                                <a class="hp-profile-button" href="{{ route('login') }}">
                                    {!! $icon('login') !!}
                                    Für Anfrage anmelden
                                </a>
                            @endauth
                        @endif

                        <button
                            class="hp-profile-button"
                            type="button"
                            data-profile-share
                            data-profile-url="{{ route('profile.show', $user->username) }}"
                            data-profile-title="{{ $user->username }} auf {{ setting('hotel_name', 'Habbo') }}"
                        >
                            {!! $icon('share') !!}
                            Profil teilen
                        </button>

                        <a class="hp-profile-button" href="{{ route('community.index') }}">
                            {!! $icon('friends') !!}
                            Zur Community
                        </a>

                        <span class="hp-profile-share-status" data-profile-share-status aria-live="polite"></span>
                    </div>
                </div>

                <div class="hp-profile-meta">
                    <article>
                        <span>Rang</span>
                        <strong>{{ $rankName ?: 'Nicht öffentlich' }}</strong>
                    </article>
                    <article>
                        <span>Beigetreten</span>
                        <strong>{{ $joinedAt?->locale('de')->translatedFormat('d. F Y') ?? 'Nicht öffentlich' }}</strong>
                    </article>
                    <article>
                        <span>Zuletzt aktiv</span>
                        <strong>
                            @if($status['online'] === true)
                                Gerade online
                            @elseif($status['last_seen'])
                                {{ $status['last_seen']->locale('de')->diffForHumans() }}
                            @else
                                Nicht öffentlich
                            @endif
                        </strong>
                    </article>
                </div>
            </header>

            <section class="hp-profile-stats" aria-label="Profilstatistiken">
                <article class="hp-profile-card hp-profile-stat">
                    <span class="hp-profile-stat__icon">{!! $icon('badge') !!}</span>
                    <div><strong>{{ number_format($stats['badges'], 0, ',', '.') }}</strong><span>Badges</span></div>
                </article>
                <article class="hp-profile-card hp-profile-stat">
                    <span class="hp-profile-stat__icon">{!! $icon('friends') !!}</span>
                    <div><strong>{{ $visibility['friends'] ? number_format($stats['friends'], 0, ',', '.') : '–' }}</strong><span>Freunde</span></div>
                </article>
                <article class="hp-profile-card hp-profile-stat">
                    <span class="hp-profile-stat__icon">{!! $icon('room') !!}</span>
                    <div><strong>{{ $visibility['rooms'] ? number_format($stats['rooms'], 0, ',', '.') : '–' }}</strong><span>Räume</span></div>
                </article>
                <article class="hp-profile-card hp-profile-stat">
                    <span class="hp-profile-stat__icon">{!! $icon('camera') !!}</span>
                    <div><strong>{{ $visibility['photos'] ? number_format($stats['photos'], 0, ',', '.') : '–' }}</strong><span>Fotos</span></div>
                </article>
                <article class="hp-profile-card hp-profile-stat">
                    <span class="hp-profile-stat__icon">{!! $icon('home') !!}</span>
                    <div>
                        <strong>{{ $stats['home_ratings'] > 0 ? number_format($stats['home_rating'], 1, ',', '.') : '–' }}</strong>
                        <span>{{ $stats['home_ratings'] > 0 ? 'Home-Bewertung' : 'Keine Bewertung' }}</span>
                    </div>
                </article>
            </section>

            <div class="hp-profile-layout">
                <div class="hp-profile-stack">
                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('activity') !!}</span>
                                <div><small>Öffentlicher Verlauf</small><h2>Letzte Aktivitäten</h2></div>
                            </div>
                        </div>

                        @if($visibility['activities'])
                            <div class="hp-profile-timeline">
                                @forelse($activities as $activity)
                                    <article>
                                        <span class="hp-profile-timeline__icon">
                                            {!! $icon($activity['type'] === 'photo' ? 'camera' : ($activity['type'] === 'news' ? 'message' : 'calendar')) !!}
                                        </span>
                                        <div>
                                            <strong>{{ $activity['title'] }}</strong>
                                            <p>{{ $activity['description'] }}</p>
                                        </div>
                                        <time>{{ $activity['time']?->locale('de')->diffForHumans() }}</time>
                                    </article>
                                @empty
                                    <div class="hp-profile-empty">{!! $icon('activity') !!}<span>Noch keine öffentlichen Aktivitäten vorhanden.</span></div>
                                @endforelse
                            </div>
                        @else
                            <div class="hp-profile-empty">{!! $icon('lock') !!}<span>Dieser Aktivitätsbereich ist privat.</span></div>
                        @endif
                    </section>

                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('camera') !!}</span>
                                <div><small>Momente aus dem Hotel</small><h2>Community-Fotos</h2></div>
                            </div>
                            @if($visibility['photos'] && $photos->isNotEmpty())
                                <a class="hp-profile-button" href="{{ route('photos.index', ['user' => $user->username]) }}">Alle Fotos von {{ $user->username }}</a>
                            @endif
                        </div>

                        @if($visibility['photos'])
                            <div class="hp-profile-photo-grid">
                                @forelse($photos as $photo)
                                    <a class="hp-profile-photo" href="{{ $photo->url }}" data-fancybox="profile-gallery">
                                        <img
                                            src="{{ route('photos.thumbnail', ['photo' => $photo->getKey(), 'size' => 256]) }}"
                                            width="256"
                                            height="256"
                                            loading="lazy"
                                            decoding="async"
                                            alt="Community-Foto von {{ $user->username }}"
                                        >
                                        <time>{{ $photo->timestamp?->locale('de')->translatedFormat('d.m.Y') }}</time>
                                    </a>
                                @empty
                                    <div class="hp-profile-empty" style="grid-column: 1 / -1">{!! $icon('camera') !!}<span>Noch keine öffentlichen Fotos vorhanden.</span></div>
                                @endforelse
                            </div>
                        @else
                            <div class="hp-profile-empty">{!! $icon('lock') !!}<span>Die Fotos dieses Profils sind privat.</span></div>
                        @endif
                    </section>


                </div>

                <aside class="hp-profile-stack">
                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('badge') !!}</span>
                                <div><small>Sammlung</small><h2>Badge-Showcase</h2></div>
                            </div>
                            <span class="hp-profile-section__count">{{ $badges->count() }} von {{ $stats['badges'] }} Badges</span>
                        </div>
                        <div class="hp-profile-badges">
                            @forelse($badges as $badge)
                                <div class="hp-profile-badge" title="{{ $badge->badge_code }}">
                                    <img src="{{ $badgePath }}/{{ $badge->badge_code }}.gif" alt="{{ $badge->badge_code }}">
                                </div>
                            @empty
                                <div class="hp-profile-empty" style="grid-column: 1 / -1">{!! $icon('badge') !!}<span>Noch keine Badges im Showcase.</span></div>
                            @endforelse
                        </div>
                    </section>

                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('friends') !!}</span>
                                <div><small>Vernetzt</small><h2>Freunde</h2></div>
                            </div>
                        </div>

                        @if($visibility['friends'])
                            <div class="hp-profile-friends">
                                @forelse($friends as $friend)
                                    @php
                                        $friendAvatar = $avatarImager !== '' && trim((string) $friend->look) !== ''
                                            ? $avatarImager . '/' . $friend->look . '&direction=2&head_direction=2&gesture=std&size=l'
                                            : asset('/assets/images/dusk/me_circle_image.png');
                                    @endphp
                                    <a class="hp-profile-friend" href="{{ route('profile.show', $friend->username) }}">
                                        <span class="hp-profile-friend__avatar"><img src="{{ $friendAvatar }}" alt="{{ $friend->username }}"></span>
                                        <strong>{{ $friend->username }}</strong>
                                        <small>{{ $friend->public_online === null ? 'Status privat' : ($friend->public_online ? 'Online' : 'Offline') }}</small>
                                    </a>
                                @empty
                                    <div class="hp-profile-empty" style="grid-column: 1 / -1">{!! $icon('friends') !!}<span>Noch keine sichtbaren Freunde vorhanden.</span></div>
                                @endforelse
                            </div>
                        @else
                            <div class="hp-profile-empty">{!! $icon('lock') !!}<span>Die Freundesliste dieses Profils ist privat.</span></div>
                        @endif
                    </section>

                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('group') !!}</span>
                                <div><small>Gemeinsam aktiv</small><h2>Gruppen</h2></div>
                            </div>
                            @if($groups->isNotEmpty())
                                <span class="hp-profile-section__count">{{ $groups->count() }} {{ \Illuminate\Support\Str::plural('Gruppe', $groups->count()) }}</span>
                            @endif
                        </div>
                        <div
                            class="hp-profile-groups"
                            style="--profile-group-columns: {{ min(max($groups->count(), 1), 3) }};"
                        >
                            @forelse($groups as $group)
                                <div class="hp-profile-group" title="{{ $group->name }}">
                                    <span class="hp-profile-group__badge">
                                        <span class="hp-profile-group__fallback">{!! $icon('group') !!}</span>
                                        @if($groupBadgePath !== '' && !empty($group->badge))
                                            <img
                                                src="{{ $groupBadgePath }}/{{ rawurlencode((string) $group->badge) }}.png"
                                                alt=""
                                                loading="lazy"
                                                onerror="this.remove();"
                                            >
                                        @endif
                                    </span>
                                    <strong>{{ $group->name }}</strong>
                                </div>
                            @empty
                                <div class="hp-profile-empty" style="grid-column: 1 / -1">{!! $icon('group') !!}<span>Noch keine sichtbaren Gruppen vorhanden.</span></div>
                            @endforelse
                        </div>
                    </section>

                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('room') !!}</span>
                                <div><small>Direkt aus dem Hotel</small><h2>Öffentliche Räume</h2></div>
                            </div>
                        </div>

                        @if($visibility['rooms'])
                            <div class="hp-profile-rooms">
                                @forelse($rooms as $room)
                                    <a class="hp-profile-room" href="{{ route('community.rooms.show', ['roomId' => $room->id]) }}">
                                        <img
                                            src="{{ $roomThumb !== '' ? $roomThumb . '/' . $room->id . '.png' : asset('/assets/images/profile/room_placeholder.png') }}"
                                            onerror="this.onerror=null;this.src='{{ asset('/assets/images/profile/room_placeholder.png') }}';"
                                            loading="lazy"
                                            alt="{{ $room->name }}"
                                        >
                                        <div>
                                            <strong>{{ $room->name }}</strong>
                                            <p>{{ \Illuminate\Support\Str::limit($room->description ?: 'Öffentlicher Raum von ' . $user->username, 90) }}</p>
                                        </div>
                                        <span class="hp-profile-room__users">{{ number_format((int) $room->users, 0, ',', '.') }} online</span>
                                    </a>
                                @empty
                                    <div class="hp-profile-empty">{!! $icon('room') !!}<span>Dieses Profil besitzt noch keine öffentlichen Räume.</span></div>
                                @endforelse
                            </div>
                        @else
                            <div class="hp-profile-empty">{!! $icon('lock') !!}<span>Die Räume dieses Profils sind privat.</span></div>
                        @endif
                    </section>
                    <section class="hp-profile-card hp-profile-section">
                        <div class="hp-profile-section__head">
                            <div>
                                <span class="hp-profile-section__icon">{!! $icon('message') !!}</span>
                                <div><small>Nachrichten von Bewohnern</small><h2>Gästebuch</h2></div>
                            </div>
                            @if($guestbookEnabled)
                                <span class="hp-profile-section__count">{{ number_format($guestbookTotal, 0, ',', '.') }} Einträge</span>
                            @endif
                        </div>

                        @if($guestbookEnabled)
                            <div class="hp-profile-guestbook">
                                @forelse($guestbook as $post)
                                    @php
                                        $postAvatar = $avatarImager !== '' && trim((string) $post->user?->look) !== ''
                                            ? $avatarImager . '/' . $post->user->look . '&direction=2&head_direction=2&gesture=sml&size=l'
                                            : asset('/assets/images/dusk/me_circle_image.png');
                                        $canDeletePost = Auth::check()
                                            && (
                                                (int) Auth::id() === (int) $post->user_id
                                                || (int) Auth::id() === (int) $user->id
                                                || (int) Auth::user()->rank >= (int) setting('min_staff_rank', 999999)
                                            );
                                    @endphp
                                    <article>
                                        <a class="hp-profile-guestbook__avatar" href="{{ route('profile.show', $post->user->username) }}">
                                            <img src="{{ $postAvatar }}" alt="{{ $post->user->username }}">
                                        </a>
                                        <div>
                                            <strong>{{ $post->user->username }}</strong>
                                            <p>{{ $post->message }}</p>
                                            <time>{{ $post->created_at?->locale('de')->diffForHumans() }}</time>
                                        </div>
                                        @if($canDeletePost)
                                            <form
                                                action="{{ route('guestbook.destroy', [$user, $post]) }}"
                                                method="POST"
                                                data-guestbook-delete
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button class="hp-profile-delete" type="submit" aria-label="Eintrag löschen">×</button>
                                            </form>
                                        @endif
                                    </article>
                                @empty
                                    <div class="hp-profile-empty">{!! $icon('message') !!}<span>Noch keine Gästebucheinträge vorhanden.</span></div>
                                @endforelse
                            </div>

                            @if($canPostGuestbook)
                                <form class="hp-profile-guestbook-form" action="{{ route('guestbook.store', $user) }}" method="POST">
                                    @csrf
                                    <div class="hp-profile-guestbook-form__main">
                                        <textarea
                                            name="message"
                                            maxlength="160"
                                            required
                                            autocomplete="off"
                                            data-guestbook-message
                                            placeholder="Schreibe einen Gästebucheintrag …"
                                        >{{ old('message') }}</textarea>
                                        <div class="hp-profile-guestbook-form__meta">
                                            <span><b data-guestbook-character-count>0</b>/160 Zeichen</span>
                                            <span>{{ $guestbookPosting['remaining'] }} von {{ $guestbookPosting['limit'] }} Beiträgen frei</span>
                                        </div>
                                    </div>
                                    <button class="hp-profile-button hp-profile-button--primary" type="submit">Veröffentlichen</button>
                                </form>
                            @elseif(!Auth::check())
                                <div class="hp-profile-guestbook-note">
                                    <a href="{{ route('login') }}">Melde dich an</a>, um einen Gästebucheintrag zu verfassen.
                                </div>
                            @elseif($isOwner)
                                <div class="hp-profile-guestbook-note">
                                    Andere Bewohner können hier Nachrichten für dich hinterlassen.
                                </div>
                            @elseif(($guestbookPosting['remaining'] ?? 0) <= 0)
                                <div class="hp-profile-guestbook-note">
                                    Du hast dein Beitragslimit für dieses Profil erreicht.
                                </div>
                            @endif
                        @else
                            <div class="hp-profile-empty">{!! $icon('lock') !!}<span>Das Gästebuch dieses Profils ist deaktiviert.</span></div>
                        @endif
                    </section>
                </aside>
            </div>
        </div>
    </section>

    @push('scripts')
        <script src="{{ asset('assets/js/hubbo-profile.js') }}?v={{ config('hubbo-prime.asset_version', '39.0.4') }}" defer></script>
    @endpush
</x-app-layout>
