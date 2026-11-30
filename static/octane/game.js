// Game page buttons (themes/*/pages/Game.svelte): reload the client and toggle full screen.
document.addEventListener("click", (event) => {
	const target = event.target instanceof Element ? event.target : null;

	if (target?.closest("[data-game-reload]")) {
		window.location.reload();
	}

	if (target?.closest("[data-game-fullscreen]")) {
		if (document.fullscreenElement) {
			document.exitFullscreen();
		} else {
			document.documentElement.requestFullscreen?.();
		}
	}
});
