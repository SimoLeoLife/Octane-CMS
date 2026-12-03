// Game page: the battle pass in a window over the client (Game.svelte). The page is loaded the first time the window
// opens and reloaded each next time, so it is always current; it reports what waits to be claimed (the red dot).
(() => {
    const root = document.querySelector("[data-client-battlepass]");

    if (!root || root.dataset.ready) {
        return;
    }

    root.dataset.ready = "1";

    const button = root.querySelector("[data-bp-open]");
    const windowEl = root.querySelector("[data-bp-window]");
    const card = root.querySelector("[data-bp-card]");
    const frame = root.querySelector("[data-bp-frame]");
    const dot = root.querySelector("[data-bp-dot]");

    const isOpen = () => !windowEl.hidden;

    const open = () => {
        window.atomClientOverlay?.closeAll?.();
        frame.src = root.dataset.src;
        windowEl.hidden = false;
        button.setAttribute("aria-expanded", "true");
        card.querySelector("[data-bp-close]")?.focus();
    };

    const close = () => {
        windowEl.hidden = true;
        button.setAttribute("aria-expanded", "false");
        // Back to the game: the client gets the keyboard again.
        document.getElementById("nitro")?.focus();
    };

    button.addEventListener("click", () => (isOpen() ? close() : open()));
    root.querySelectorAll("[data-bp-close]").forEach((element) => element.addEventListener("click", close));

    windowEl.addEventListener("pointerdown", (event) => {
        if (!card.contains(event.target)) {
            close();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && isOpen()) {
            close();
            button.focus();
        }
    });

    window.addEventListener("message", (event) => {
        if (event.origin !== window.location.origin || event.source !== frame.contentWindow) {
            return;
        }

        const data = event.data;

        if (!data || data.type !== "octane:battle-pass" || !Number.isInteger(data.ready)) {
            return;
        }

        dot.textContent = String(data.ready);
        dot.hidden = data.ready <= 0;
    });
})();
