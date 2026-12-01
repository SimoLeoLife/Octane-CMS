// Disconnected from client
function disconnected() {
    document.querySelector("#disconnected").style =
        "display: block !important;";
}

// Logged out in the client: end the website session too (POST /logout) and go to the front page.
let loggingOut = false;
function logoutToSite() {
    if (loggingOut) return;
    loggingOut = true;

    const form = document.createElement("form");
    form.method = "POST";
    form.action = "/logout";
    form.style.display = "none";
    document.body.appendChild(form);
    form.submit();
}

const frame = document.getElementById("nitro");
window.FlashExternalInterface ??= {};
window.FlashExternalInterface.disconnect = () => {
    if (!loggingOut) disconnected();
};
window.FlashExternalInterface.logout = logoutToSite;

if (frame) {
    const clientSource = new URL(frame.src);

    window.addEventListener("message", (event) => {
        if (
            event.source !== frame.contentWindow ||
            event.origin !== clientSource.origin ||
            typeof event.data !== "string"
        ) return;

        const prefix = [
            "Octane_LegacyExternalInterface",
            "Nitro_LegacyExternalInterface",
            "Volt_LegacyExternalInterface",
        ].find((value) => event.data.startsWith(value));
        if (!prefix) return;

        let message;
        try {
            message = JSON.parse(event.data.slice(prefix.length));
        } catch {
            return;
        }

        if (message?.method === "disconnect") {
            window.FlashExternalInterface.disconnect();
        } else if (message?.method === "logout") {
            window.FlashExternalInterface.logout?.();
        }
    });

    const clientBase =
        clientSource.origin + clientSource.pathname.replace(/[^/]*$/, "");

    frame.addEventListener("load", () => {
        // A client on this site also calls its own window's FlashExternalInterface: give it ours, so logout works
        // where it cannot message this page (Firefox does not tell the client which page embeds it).
        try {
            const inner = frame.contentWindow;
            if (inner && inner.location.origin === window.location.origin) {
                inner.FlashExternalInterface ??= {};
                inner.FlashExternalInterface.logout = logoutToSite;
            }
        } catch (error) {
            // The client is on another origin: only its messages reach this page.
        }

        let destination;

        try {
            destination = frame.contentWindow.location.href;
        } catch (error) {
            // Nitro is hosted on another origin, so we cannot tell where it went.
            return;
        }

        if (
            !destination.startsWith("http") ||
            destination.startsWith(clientBase)
        ) {
            return;
        }

        window.location.replace(destination);
    });
}
