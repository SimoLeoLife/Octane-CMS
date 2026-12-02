<x-app-layout>
    @push('title', $profileFilter ? 'Fotos von ' . $profileFilter->username : 'Community-Fotos')

    <div class="hp-unity-community-bg" aria-hidden="true"></div>
    <main class="hp-photo-page hp-container">
        <header class="hp-photo-hero">
            <div>
                <span class="hp-unity-kicker"><i></i> Direkt aus dem Hotel</span>
                <h1>{{ $profileFilter ? 'Fotos von ' . $profileFilter->username : 'Community-Fotos' }}</h1>
                <p>{{ $profileFilter ? 'Öffentliche Momente dieses Bewohners aus dem Hotel.' : 'Entdecke die neuesten Momente, Räume und Begegnungen aus der Hubbo-Community.' }}</p>
            </div>
            @if($profileFilter)
                <a class="hp-unity-button hp-unity-button--ghost" href="{{ route('profile.show', $profileFilter->username) }}">Zum Profil zurück</a>
            @endif
        </header>

        <section class="hp-photo-grid" aria-label="Community-Fotos">
            @forelse ($photos as $photo)
                <x-photo :photo="$photo" />
            @empty
                <div class="hp-photo-empty">
                    <strong>Noch keine öffentlichen Fotos</strong>
                    <p>Sobald Bewohner neue Momente teilen, erscheinen sie hier.</p>
                </div>
            @endforelse
        </section>

        @if(method_exists($photos, 'links'))
            <div class="hp-photo-pagination">
                {{ $photos->links() }}
            </div>
        @endif
    </main>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js" defer></script>
        <script>window.addEventListener('DOMContentLoaded', () => window.Fancybox?.bind('[data-fancybox="gallery"]', {}));</script>
    @endpush
</x-app-layout>
