@php
    use App\Filament\Resources\Atom\HousekeepingNotifications\HousekeepingNotificationResource;
    use App\Filament\Resources\Atom\HousekeepingTasks\HousekeepingTaskResource;
    use App\Models\Housekeeping\WebsiteHousekeepingNotification;
    use App\Support\Hubbo\HubboAvatar;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;

    $housekeepingUser = filament()->auth()->user();
    $housekeepingName = $housekeepingUser
        ? filament()->getUserName($housekeepingUser)
        : 'Housekeeping';

    if ($housekeepingUser) {
        $housekeepingUser->loadMissing('permission');
    }

    $housekeepingRole = trim((string) data_get($housekeepingUser, 'permission.rank_name'));
    $housekeepingRole = $housekeepingRole !== '' ? $housekeepingRole : 'Housekeeping-Team';
    $housekeepingAvatar = HubboAvatar::full(data_get($housekeepingUser, 'look'));
    $websiteUrl = Route::has('welcome') ? route('welcome') : url('/');
    $profileUrl = $housekeepingUser && Route::has('profile.show')
        ? route('profile.show', $housekeepingUser)
        : null;

    $notifications = collect();
    $unreadNotifications = 0;

    if ($housekeepingUser && Schema::hasTable('website_housekeeping_notifications')) {
        $notificationQuery = WebsiteHousekeepingNotification::query()
            ->where('user_id', $housekeepingUser->id);

        if (Schema::hasColumn('website_housekeeping_notifications', 'archived_at')) {
            $notificationQuery->whereNull('archived_at');
        }

        $unreadNotifications = (clone $notificationQuery)
            ->whereNull('read_at')
            ->count();

        $notifications = $notificationQuery
            ->latest('id')
            ->limit(6)
            ->get();
    }

    try {
        $tasksUrl = HousekeepingTaskResource::getUrl('index', panel: 'housekeeping');
    } catch (Throwable) {
        $tasksUrl = null;
    }

    try {
        $notificationsUrl = HousekeepingNotificationResource::getUrl('index', panel: 'housekeeping');
    } catch (Throwable) {
        $notificationsUrl = null;
    }
@endphp

@if($housekeepingUser)
    <div class="hp-topbar-utilities">
        <div
            class="hp-notification-menu"
            x-data="{ open: false }"
            x-on:keydown.escape.window="open = false"
            x-on:click.outside="open = false"
        >
            <button
                type="button"
                class="hp-notification-trigger"
                aria-label="Benachrichtigungen öffnen"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                x-on:click="open = ! open"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0"/>
                </svg>

                @if($unreadNotifications > 0)
                    <span>{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                @endif
            </button>

            <div
                class="hp-notification-popover"
                x-cloak
                x-show="open"
                x-transition.opacity.duration.150ms
            >
                <header>
                    <span>
                        <strong>Benachrichtigungen</strong>
                        <small>{{ $unreadNotifications }} ungelesen</small>
                    </span>

                    @if($unreadNotifications > 0)
                        <form method="POST" action="{{ route('housekeeping.notifications.read-all') }}">
                            @csrf
                            <button type="submit">Alle gelesen</button>
                        </form>
                    @endif
                </header>

                <div class="hp-notification-list">
                    @forelse($notifications as $notification)
                        <a
                            href="{{ route('housekeeping.notifications.open', $notification) }}"
                            @class([
                                'hp-notification-entry',
                                'is-unread' => $notification->read_at === null,
                                'is-' . ($notification->severity ?: 'info'),
                            ])
                        >
                            <span class="hp-notification-entry__icon">
                                <x-filament::icon :icon="$notification->icon" />
                            </span>
                            <span>
                                <span class="hp-notification-entry__meta">
                                    <b>{{ $notification->type_label }}</b>
                                    <em>{{ $notification->created_at?->diffForHumans() }}</em>
                                </span>
                                <strong>{{ $notification->title }}</strong>
                                <small>{{ $notification->message }}</small>
                            </span>
                        </a>
                    @empty
                        <div class="hp-notification-empty">
                            <strong>Alles erledigt</strong>
                            <span>Es gibt derzeit keine Benachrichtigungen.</span>
                        </div>
                    @endforelse
                </div>

                @if(filled($notificationsUrl))
                    <a class="hp-notification-footer" href="{{ $notificationsUrl }}">
                        Alle Benachrichtigungen anzeigen
                        <span>→</span>
                    </a>
                @endif
            </div>
        </div>

        <div
            class="hp-user-menu"
            x-data="{ open: false }"
            x-on:keydown.escape.window="open = false"
            x-on:click.outside="open = false"
        >
            <button
                type="button"
                class="hp-user-menu-trigger"
                aria-label="Benutzermenü öffnen"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                x-on:click="open = ! open"
            >
                <span class="hp-user-avatar">
                    <img src="{{ $housekeepingAvatar }}" alt="" loading="lazy">
                </span>

                <span class="hp-user-copy">
                    <strong>{{ $housekeepingName }}</strong>
                    <small>{{ $housekeepingRole }}</small>
                </span>

                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/>
                </svg>
            </button>

            <div
                class="hp-user-popover"
                x-cloak
                x-show="open"
                x-transition.opacity.duration.150ms
            >
                <div class="hp-user-popover-head">
                    <span class="hp-user-avatar is-large">
                        <img src="{{ $housekeepingAvatar }}" alt="" loading="lazy">
                    </span>
                    <span>
                        <strong>{{ $housekeepingName }}</strong>
                        <small>{{ $housekeepingRole }}</small>
                    </span>
                </div>

                <nav>
                    <a href="{{ $websiteUrl }}" target="_blank" rel="noopener noreferrer">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5m0-5-7 7M19 14v4a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4"/>
                        </svg>
                        Zur Website
                    </a>

                    @if(filled($profileUrl))
                        <a href="{{ $profileUrl }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.1a7.5 7.5 0 0 1 15 0A17.9 17.9 0 0 1 12 21.75 17.9 17.9 0 0 1 4.5 20.1Z"/>
                            </svg>
                            Eigenes Profil
                        </a>
                    @endif

                    @if(filled($notificationsUrl))
                        <a href="{{ $notificationsUrl }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0"/>
                            </svg>
                            Benachrichtigungen
                        </a>
                    @endif

                    @if(filled($tasksUrl))
                        <a href="{{ $tasksUrl }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>
                            </svg>
                            Meine Team-Aufgaben
                        </a>
                    @endif
                </nav>

                <form method="POST" action="{{ filament()->getLogoutUrl() }}">
                    @csrf
                    <button type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5M15 12H3m10-7h5a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-5"/>
                        </svg>
                        Abmelden
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
