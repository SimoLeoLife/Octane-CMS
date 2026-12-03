// Game page overlay: the online users fold-out and the client language picker
// (resources/views/components/client/online-users-button.blade.php and language-button.blade.php).
(() => {
    if (window.atomClientOverlay) {
        return;
    }

    const COUNT_INTERVAL = 15000;
    // /api/online-users is cached for 30 seconds, so an open list asks no more often than that.
    const LIST_INTERVAL = 30000;
    const FIGURE = /^[A-Za-z0-9.\-_]{1,500}$/;

    const overlays = [];

    const focusables = (panel) => Array.from(panel.querySelectorAll("a[href]"));

    // The game page's button row on a phone: a tab that shows the buttons as a column (client-overlay.css).
    const setupBar = (bar) => {
        const tab = bar.querySelector("[data-client-bar-toggle]");

        if (!tab) {
            return;
        }

        const show = (open) => {
            bar.toggleAttribute("data-open", open);
            tab.setAttribute("aria-expanded", open ? "true" : "false");

            if (!open) {
                window.atomClientOverlay?.closeAll();
            }
        };

        tab.addEventListener("click", () => show(!bar.hasAttribute("data-open")));

        document.addEventListener("pointerdown", (event) => {
            const insidePanel = event.target instanceof Element && event.target.closest(".atom-client-overlay__panel, .atom-client-pay");

            if (bar.hasAttribute("data-open") && !bar.contains(event.target) && !insidePanel) {
                show(false);
            }
        });

        // A tap in the game (an iframe: the page never sees its clicks) folds the buttons away too.
        window.addEventListener("blur", () => {
            setTimeout(() => {
                if (bar.hasAttribute("data-open") && document.activeElement?.id === "nitro") {
                    show(false);
                }
            }, 0);
        });

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && bar.hasAttribute("data-open") && !document.querySelector(".atom-client-overlay__toggle[aria-expanded='true']")) {
                show(false);
                tab.focus();
            }
        });
    };

    const setup = (root, { onOpen, onClose } = {}) => {
        const toggle = root.querySelector("[data-overlay-toggle]");
        const panel = root.querySelector("[data-overlay-panel]");

        if (!toggle || !panel) {
            return null;
        }

        const overlay = {
            root,
            isOpen: () => toggle.getAttribute("aria-expanded") === "true",
            open() {
                overlays.forEach((other) => other !== overlay && other.close(false));
                toggle.setAttribute("aria-expanded", "true");
                panel.hidden = false;
                onOpen?.();
            },
            close(returnFocus) {
                if (!overlay.isOpen()) {
                    return;
                }

                toggle.setAttribute("aria-expanded", "false");
                panel.hidden = true;
                onClose?.();

                if (returnFocus) {
                    toggle.focus();
                }
            },
        };

        toggle.addEventListener("click", () => (overlay.isOpen() ? overlay.close(false) : overlay.open()));
        panel.querySelector("[data-overlay-close]")?.addEventListener("click", () => overlay.close(true));

        // Up and down move through the links of an open panel; Down on the button enters it.
        root.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && overlay.isOpen()) {
                event.preventDefault();
                overlay.close(true);

                return;
            }

            if (event.key !== "ArrowDown" && event.key !== "ArrowUp") {
                return;
            }

            const links = focusables(panel);

            if (!links.length) {
                return;
            }

            if (event.target === toggle) {
                if (event.key !== "ArrowDown") {
                    return;
                }

                if (!overlay.isOpen()) {
                    overlay.open();
                }

                event.preventDefault();
                (panel.querySelector('[aria-current="true"]') ?? links[0]).focus();

                return;
            }

            const index = links.indexOf(document.activeElement);

            if (index < 0) {
                return;
            }

            event.preventDefault();
            links[(index + (event.key === "ArrowDown" ? 1 : links.length - 1)) % links.length].focus();
        });

        overlays.push(overlay);

        return overlay;
    };

    // A tap or click outside closes every open panel; so does moving into the game, whose clicks the page never sees.
    document.addEventListener("pointerdown", (event) => {
        overlays.forEach((overlay) => !overlay.root.contains(event.target) && overlay.close(false));
    });

    window.addEventListener("blur", () => {
        setTimeout(() => {
            if (document.activeElement?.tagName === "IFRAME") {
                overlays.forEach((overlay) => overlay.close(false));
            }
        }, 0);
    });

    const getJson = (url) =>
        fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin" }).then((response) => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            return response.json();
        });

    // The website frame of the game page, when the theme has one: a profile opens there and the hotel keeps running.
    const openInWebsiteFrame = (url) => {
        const websiteFrame = document.querySelector("[data-website-frame]");
        const returnButton = document.querySelector("[data-return-to-hotel]");
        const shell = document.querySelector("[data-client-shell]");
        const clientFrame = document.getElementById("nitro");

        if (!websiteFrame || !returnButton || !shell || !window.atomClientShell) {
            return false;
        }

        websiteFrame.src = url;
        websiteFrame.hidden = false;
        returnButton.hidden = false;
        shell.setAttribute("data-website-open", "");

        if (clientFrame) {
            clientFrame.inert = true;
        }

        return true;
    };

    const setupOnlineUsers = (root) => {
        const data = root.dataset;
        const countNodes = root.querySelectorAll("[data-online-count]");
        const list = root.querySelector("[data-online-list]");
        const status = root.querySelector("[data-online-status]");
        const heading = root.querySelector("[data-online-heading]");
        let count = null;
        let shown = null;
        let listTimer = null;

        const text = (template, values) =>
            Object.entries(values).reduce((result, [key, value]) => result.split(`:${key}`).join(String(value)), template || "");

        const renderHeading = () => {
            if (heading && count !== null) {
                heading.textContent = text(data.textHeading, { count });
            }

            if (status && shown !== null && count !== null && shown > 0 && count > shown) {
                status.textContent = text(data.textPartial, { shown, count });
            }
        };

        const refreshCount = () => {
            if (document.hidden) {
                return;
            }

            getJson(data.countUrl)
                .then((response) => {
                    const value = Number(response?.data?.onlineCount);

                    if (!Number.isFinite(value)) {
                        return;
                    }

                    count = value;
                    countNodes.forEach((node) => (node.textContent = String(value)));
                    renderHeading();
                })
                .catch(() => undefined);
        };

        const userRow = (user) => {
            const username = typeof user?.username === "string" ? user.username : "";

            if (!username) {
                return null;
            }

            const item = document.createElement("li");
            const link = document.createElement("a");
            const avatar = document.createElement("span");
            const label = document.createElement("span");
            const name = document.createElement("span");

            link.className = "atom-client-overlay__item";
            link.href = data.profileUrl.replace("__USERNAME__", encodeURIComponent(username));
            link.target = "_blank";
            link.rel = "noopener";
            link.addEventListener("click", (event) => {
                const plain = event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

                if (plain && openInWebsiteFrame(link.href)) {
                    event.preventDefault();
                    overlay?.close(false);
                }
            });

            avatar.className = "atom-client-overlay__avatar";

            if (data.avatarUrl && typeof user.look === "string" && FIGURE.test(user.look)) {
                const image = document.createElement("img");

                image.src = `${data.avatarUrl}${user.look}&direction=2&head_direction=3&gesture=sml&headonly=1&size=s`;
                image.alt = "";
                image.loading = "lazy";
                image.decoding = "async";
                avatar.append(image);
            }

            label.className = "atom-client-overlay__text";
            name.className = "atom-client-overlay__name";
            name.textContent = username;
            label.append(name);

            if (typeof user.motto === "string" && user.motto.trim()) {
                const motto = document.createElement("span");

                motto.className = "atom-client-overlay__motto";
                motto.textContent = user.motto;
                label.append(motto);
            }

            link.append(avatar, label);
            item.append(link);

            return item;
        };

        const refreshList = () => {
            if (!list.childElementCount) {
                status.textContent = data.textLoading;
            }

            getJson(data.usersUrl)
                .then((response) => {
                    const rows = (Array.isArray(response?.data) ? response.data : []).map(userRow).filter(Boolean);

                    list.replaceChildren(...rows);
                    shown = rows.length;
                    status.textContent = rows.length ? "" : data.textEmpty;
                    renderHeading();
                })
                .catch(() => {
                    if (!list.childElementCount) {
                        status.textContent = data.textError;
                    }
                });
        };

        const overlay = setup(root, {
            onOpen() {
                refreshCount();
                refreshList();
                clearInterval(listTimer);
                listTimer = setInterval(refreshList, LIST_INTERVAL);
            },
            onClose() {
                clearInterval(listTimer);
                listTimer = null;
            },
        });

        refreshCount();
        setInterval(refreshCount, COUNT_INTERVAL);
        document.addEventListener("visibilitychange", refreshCount);
    };

    const start = () => {
        document.querySelectorAll("[data-client-online-users]").forEach(setupOnlineUsers);
        document.querySelectorAll("[data-client-language]").forEach((root) => setup(root));
        document.querySelectorAll("[data-client-bar]").forEach(setupBar);
    };

    window.atomClientOverlay = { closeAll: () => overlays.forEach((overlay) => overlay.close(false)) };

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start);
    } else {
        start();
    }
})();
