@php
    $hotelName = setting('hotel_name', 'Habbo Hotel');
    $logo = setting('cms_logo');
@endphp

<header class="hubbo-nav" data-hubbo-nav>
    <div class="hubbo-nav__inner">
        <a href="{{ url('/') }}" class="hubbo-brand" aria-label="{{ $hotelName }} Startseite">
            @if(!empty($logo))
                <img src="{{ $logo }}" alt="{{ $hotelName }}">
            @else
                <span>Habbo</span>
            @endif
        </a>

        <nav class="hubbo-nav__links" aria-label="Hauptnavigation">
            <a href="{{ url('/') }}">Startseite</a>

            @if(\Illuminate\Support\Facades\Route::has('article.index'))
                <a href="{{ route('article.index') }}">News</a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('photos.index'))
                <a href="{{ route('photos.index') }}">Community</a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('leaderboard.index'))
                <a href="{{ route('leaderboard.index') }}">Ranglisten</a>
            @endif

            @if(\Illuminate\Support\Facades\Route::has('shop.index'))
                <a href="{{ route('shop.index') }}">Shop</a>
            @endif
        </nav>

        <div class="hubbo-nav__actions">
            @if(setting('discord_invitation_link'))
                <a href="{{ setting('discord_invitation_link') }}" target="_blank" rel="noopener" class="hubbo-nav__ghost">Discord</a>
            @endif

            @auth
                <a href="{{ url('/game/nitro') }}" class="hubbo-nav__primary">Hotel betreten</a>
                <button class="hubbo-avatar-button" type="button" onclick="document.getElementById('hubbo-user-menu').classList.toggle('is-open')">
                    <img src="{{ setting('avatar_imager') }}/{{ Auth::user()->look }}&direction=2&head_direction=2&headonly=1" alt="{{ Auth::user()->username }}">
                    <span>{{ Auth::user()->username }}</span>
                </button>
                <div id="hubbo-user-menu" class="hubbo-user-menu">
                    @if(\Illuminate\Support\Facades\Route::has('profile.show'))
                        <a href="{{ route('profile.show', Auth::user()->username) }}">Mein Profil</a>
                    @endif
                    @if(\Illuminate\Support\Facades\Route::has('settings.account.show'))
                        <a href="{{ route('settings.account.show') }}">Einstellungen</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit">Abmelden</button>
                    </form>
                </div>
            @else
                @if(\Illuminate\Support\Facades\Route::has('login'))
                    <a href="{{ route('login') }}" class="hubbo-nav__ghost">Login</a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('register'))
                    <a href="{{ route('register') }}" class="hubbo-nav__primary">Registrieren</a>
                @endif
            @endauth
        </div>

        <button class="hubbo-burger" type="button" data-hubbo-burger aria-label="Menü öffnen">
            <span></span><span></span><span></span>
        </button>
    </div>

    <div class="hubbo-mobile-panel" data-hubbo-mobile>
        <a href="{{ url('/') }}">Startseite</a>
        @if(\Illuminate\Support\Facades\Route::has('article.index'))<a href="{{ route('article.index') }}">News</a>@endif
        @if(\Illuminate\Support\Facades\Route::has('photos.index'))<a href="{{ route('photos.index') }}">Community</a>@endif
        @if(\Illuminate\Support\Facades\Route::has('leaderboard.index'))<a href="{{ route('leaderboard.index') }}">Ranglisten</a>@endif
        @if(\Illuminate\Support\Facades\Route::has('shop.index'))<a href="{{ route('shop.index') }}">Shop</a>@endif
        @guest
            @if(\Illuminate\Support\Facades\Route::has('login'))<a href="{{ route('login') }}">Login</a>@endif
            @if(\Illuminate\Support\Facades\Route::has('register'))<a href="{{ route('register') }}">Registrieren</a>@endif
        @else
            <a href="{{ url('/game/nitro') }}">Hotel betreten</a>
        @endguest
    </div>
</header>
