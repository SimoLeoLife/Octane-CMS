<button
    type="button"
    class="hp-shell-toggle"
    aria-label="Navigation minimieren oder erweitern"
    title="Navigation minimieren oder erweitern"
    x-data="{}"
    x-bind:aria-expanded="$store.sidebar.isOpen ? 'true' : 'false'"
    x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
    </svg>
</button>
