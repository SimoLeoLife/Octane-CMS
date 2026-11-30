// Game page "Pay a player" window (resources/views/components/client/pay-button.blade.php).
// Everything the server or a player name supplies is inserted as text, never as HTML.
(() => {
    if (window.atomClientPay) {
        return;
    }

    const SEARCH_DELAY = 250;
    const SEARCH_MIN = 2;
    // /api/users/search accepts at most 25 characters (the longest username).
    const SEARCH_MAX = 25;
    const FIGURE = /^[A-Za-z0-9.\-_]{1,500}$/;

    const fill = (template, values) =>
        Object.entries(values).reduce((result, [key, value]) => result.split(`:${key}`).join(String(value)), template || "");

    const formatNumber = (value) => Number(value).toLocaleString();

    const headImage = (avatarUrl, look) => {
        if (!avatarUrl || typeof look !== "string" || !FIGURE.test(look)) {
            return null;
        }

        const image = document.createElement("img");

        image.src = `${avatarUrl}${look}&direction=2&head_direction=3&gesture=sml&headonly=1&size=s`;
        image.alt = "";
        image.decoding = "async";

        return image;
    };

    const setup = (root) => {
        const data = root.dataset;
        const q = (selector) => root.querySelector(selector);
        const openButton = q("[data-pay-open]");
        const windowNode = q("[data-pay-window]");
        const card = q("[data-pay-card]");
        const form = q("[data-pay-form]");
        const searchBox = q("[data-pay-search-box]");
        const search = q("[data-pay-search]");
        const results = q("[data-pay-results]");
        const searchStatus = q("[data-pay-search-status]");
        const picked = q("[data-pay-picked]");
        const pickedAvatar = q("[data-pay-picked-avatar]");
        const pickedName = q("[data-pay-picked-name]");
        const changeButton = q("[data-pay-change]");
        const currencyList = q("[data-pay-currencies]");
        const amount = q("[data-pay-amount]");
        const maxButton = q("[data-pay-max]");
        const confirmBox = q("[data-pay-confirm]");
        const confirmText = q("[data-pay-confirm-text]");
        const backButton = q("[data-pay-back]");
        const sendButton = q("[data-pay-send]");
        const status = q("[data-pay-status]");
        const actions = q("[data-pay-actions]");
        const submitButton = q("[data-pay-submit]");

        if (!openButton || !windowNode || !form || !search || !results || !amount || !sendButton) {
            return;
        }

        const ownName = (data.ownUsername || "").toLowerCase();
        const state = { recipient: null, currencies: [], currency: null, options: [], active: -1, sending: false };
        let searchTimer = null;
        let searchAbort = null;

        const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || data.csrf || "";

        const setStatus = (text, kind = "") => {
            status.textContent = text || "";
            status.classList.toggle("is-error", kind === "error");
            status.classList.toggle("is-success", kind === "success");
        };

        const selectedCurrency = () => state.currencies.find((currency) => currency.code === state.currency) || null;

        const isOpen = () => !windowNode.hidden;

        // ----- the window -----

        const open = () => {
            window.atomClientOverlay?.closeAll();
            windowNode.hidden = false;
            openButton.setAttribute("aria-expanded", "true");
            setStatus("");
            showForm();
            loadBalances();
            (state.recipient ? amount : search).focus();
        };

        const close = (returnFocus = true) => {
            if (!isOpen()) {
                return;
            }

            if (state.sending) {
                return;
            }

            closeResults();
            windowNode.hidden = true;
            openButton.setAttribute("aria-expanded", "false");

            if (returnFocus) {
                openButton.focus();
            }
        };

        openButton.addEventListener("click", () => (isOpen() ? close() : open()));
        root.querySelectorAll("[data-pay-close]").forEach((button) => button.addEventListener("click", () => close()));

        // A press on the dimmed backdrop (not the card) closes the window.
        windowNode.addEventListener("pointerdown", (event) => {
            if (event.target === windowNode) {
                close();
            }
        });

        windowNode.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                event.preventDefault();

                if (!results.hidden) {
                    closeResults();

                    return;
                }

                if (!confirmBox.hidden && !state.sending) {
                    showForm();
                    submitButton.focus();

                    return;
                }

                close();

                return;
            }

            // Keep Tab inside the window while it is open.
            if (event.key === "Tab") {
                const focusable = Array.from(card.querySelectorAll("button, input")).filter(
                    (node) => !node.disabled && node.offsetParent !== null,
                );

                if (!focusable.length) {
                    return;
                }

                const first = focusable[0];
                const last = focusable[focusable.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        // ----- balances and currencies -----

        const renderCurrencies = () => {
            const rows = state.currencies.map((currency) => {
                const button = document.createElement("button");
                const name = document.createElement("span");
                const balance = document.createElement("span");
                const icon = currency.icon ? document.createElement("img") : null;

                button.type = "button";
                button.className = "atom-client-pay__currency";
                button.setAttribute("aria-pressed", currency.code === state.currency ? "true" : "false");
                button.dataset.code = currency.code;

                if (icon) {
                    icon.src = currency.icon;
                    icon.alt = "";
                    button.append(icon);
                }

                name.className = "atom-client-pay__currency-name";
                name.textContent = currency.label;
                balance.className = "atom-client-pay__currency-balance";
                balance.textContent = fill(data.textYouHave, { amount: formatNumber(currency.balance) });
                button.append(name, balance);
                button.addEventListener("click", () => {
                    state.currency = currency.code;
                    renderCurrencies();
                    setStatus("");
                });

                return button;
            });

            currencyList.replaceChildren(...rows);
        };

        const applyCurrencies = (list) => {
            state.currencies = (Array.isArray(list) ? list : [])
                .filter((currency) => currency && typeof currency.code === "string")
                .map((currency) => ({
                    code: currency.code,
                    label: String(currency.label ?? currency.code),
                    icon: typeof currency.icon === "string" ? currency.icon : "",
                    balance: Math.max(0, Number(currency.balance) || 0),
                    min: Math.max(1, Number(currency.min) || 1),
                    max: Math.max(1, Number(currency.max) || 1),
                    remaining: currency.remaining_today === null || currency.remaining_today === undefined
                        ? null
                        : Math.max(0, Number(currency.remaining_today) || 0),
                }));

            if (!selectedCurrency()) {
                state.currency = state.currencies[0]?.code ?? null;
            }

            renderCurrencies();
        };

        const loadBalances = () => {
            if (!state.currencies.length) {
                setStatus(data.textLoading);
            }

            fetch(data.balancesUrl, { headers: { Accept: "application/json" }, credentials: "same-origin" })
                .then((response) => (response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`))))
                .then((response) => {
                    applyCurrencies(response?.currencies);

                    if (typeof response?.notice === "string" && response.notice) {
                        setStatus(response.notice, "error");
                        submitButton.disabled = true;
                    } else {
                        submitButton.disabled = false;

                        if (status.textContent === data.textLoading) {
                            setStatus("");
                        }
                    }
                })
                .catch(() => setStatus(data.textBalancesError, "error"));
        };

        // ----- "Pay to": search and pick -----

        const closeResults = () => {
            results.hidden = true;
            results.replaceChildren();
            search.setAttribute("aria-expanded", "false");
            search.removeAttribute("aria-activedescendant");
            state.options = [];
            state.active = -1;
        };

        const highlight = (index) => {
            state.active = index;
            Array.from(results.children).forEach((option, position) => {
                option.setAttribute("aria-selected", position === index ? "true" : "false");

                if (position === index) {
                    search.setAttribute("aria-activedescendant", option.id);
                    option.scrollIntoView({ block: "nearest" });
                }
            });
        };

        const pick = (user) => {
            state.recipient = { username: user.username, look: user.look };
            closeResults();
            searchStatus.textContent = "";
            pickedAvatar.replaceChildren(...[headImage(data.avatarUrl, user.look)].filter(Boolean));
            pickedName.textContent = user.username;
            picked.hidden = false;
            searchBox.hidden = true;
            setStatus("");
            amount.focus();
        };

        const unpick = () => {
            state.recipient = null;
            picked.hidden = true;
            searchBox.hidden = false;
            search.value = "";
            showForm();
            search.focus();
        };

        changeButton?.addEventListener("click", unpick);

        const renderResults = (users) => {
            const usable = users.filter(
                (user) => typeof user?.username === "string" && user.username && user.username.toLowerCase() !== ownName,
            );

            state.options = usable;
            state.active = -1;

            if (!usable.length) {
                results.hidden = true;
                results.replaceChildren();
                search.setAttribute("aria-expanded", "false");
                searchStatus.textContent = data.textNoResults;

                return;
            }

            const rows = usable.map((user, index) => {
                const option = document.createElement("li");
                const avatar = document.createElement("span");
                const name = document.createElement("span");
                const image = headImage(data.avatarUrl, user.look);

                option.id = `${search.id}-option-${index}`;
                option.className = "atom-client-pay__result";
                option.setAttribute("role", "option");
                option.setAttribute("aria-selected", "false");
                avatar.className = "atom-client-overlay__avatar";

                if (image) {
                    avatar.append(image);
                }

                name.className = "atom-client-overlay__name";
                name.textContent = user.username;
                option.append(avatar, name);
                // pointerdown keeps the focus in the field until the pick moves it on.
                option.addEventListener("pointerdown", (event) => event.preventDefault());
                option.addEventListener("click", () => pick(user));
                option.addEventListener("pointermove", () => state.active !== index && highlight(index));

                return option;
            });

            results.replaceChildren(...rows);
            results.hidden = false;
            search.setAttribute("aria-expanded", "true");
            searchStatus.textContent = "";
        };

        const runSearch = () => {
            const term = search.value.trim().slice(0, SEARCH_MAX);

            searchAbort?.abort();

            if (term.length < SEARCH_MIN) {
                closeResults();
                searchStatus.textContent = "";

                return;
            }

            searchAbort = new AbortController();
            searchStatus.textContent = data.textSearching;

            const url = new URL(data.searchUrl, window.location.href);
            url.searchParams.set("q", term);

            fetch(url, { headers: { Accept: "application/json" }, credentials: "same-origin", signal: searchAbort.signal })
                .then((response) => (response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`))))
                .then((users) => renderResults(Array.isArray(users) ? users : []))
                .catch((error) => {
                    if (error?.name !== "AbortError") {
                        closeResults();
                        searchStatus.textContent = data.textSearchError;
                    }
                });
        };

        search.addEventListener("input", () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(runSearch, SEARCH_DELAY);
        });

        search.addEventListener("keydown", (event) => {
            const count = state.options.length;

            if (event.key === "ArrowDown" || event.key === "ArrowUp") {
                if (!count || results.hidden) {
                    return;
                }

                event.preventDefault();
                highlight(
                    state.active < 0
                        ? (event.key === "ArrowDown" ? 0 : count - 1)
                        : (state.active + (event.key === "ArrowDown" ? 1 : count - 1)) % count,
                );

                return;
            }

            if (event.key === "Enter") {
                // Enter picks the highlighted player (or the only one) instead of submitting the form.
                event.preventDefault();

                if (count && !results.hidden) {
                    pick(state.options[state.active >= 0 ? state.active : 0]);
                }
            }
        });

        search.addEventListener("blur", () => setTimeout(() => {
            if (!searchBox.contains(document.activeElement)) {
                closeResults();
            }
        }, 0));

        // ----- amount -----

        amount.addEventListener("input", () => {
            const digits = amount.value.replace(/\D+/g, "").replace(/^0+(?=\d)/, "").slice(0, 10);

            if (digits !== amount.value) {
                amount.value = digits;
            }

            setStatus("");
        });

        maxButton?.addEventListener("click", () => {
            const currency = selectedCurrency();

            if (!currency) {
                return;
            }

            const most = Math.min(currency.balance, currency.max, currency.remaining ?? Infinity);

            amount.value = most > 0 ? String(most) : "";
            amount.focus();
        });

        // ----- confirm and send -----

        const showForm = () => {
            confirmBox.hidden = true;
            actions.hidden = false;
        };

        const problem = () => {
            const currency = selectedCurrency();
            const value = Number(amount.value);

            if (!state.recipient) {
                return data.textPickPlayer;
            }

            if (!currency) {
                return data.textPickCurrency;
            }

            if (!/^\d{1,10}$/.test(amount.value) || value < currency.min || value > currency.max) {
                return fill(data.textEnterAmount, { min: formatNumber(currency.min), max: formatNumber(currency.max) });
            }

            if (value > currency.balance) {
                return fill(data.textNotEnough, { currency: currency.label });
            }

            if (currency.remaining !== null && value > currency.remaining) {
                return fill(data.textOverDaily, { left: formatNumber(currency.remaining), currency: currency.label });
            }

            return null;
        };

        form.addEventListener("submit", (event) => {
            event.preventDefault();

            if (state.sending || submitButton.disabled) {
                return;
            }

            const message = problem();

            if (message) {
                setStatus(message, "error");

                return;
            }

            const currency = selectedCurrency();

            confirmText.textContent = fill(data.textConfirm, {
                amount: formatNumber(Number(amount.value)),
                currency: currency.label,
                name: state.recipient.username,
            });
            setStatus("");
            actions.hidden = true;
            confirmBox.hidden = false;
            sendButton.focus();
        });

        backButton?.addEventListener("click", () => {
            showForm();
            submitButton.focus();
        });

        const setSending = (sending) => {
            state.sending = sending;
            [sendButton, backButton, submitButton, maxButton, changeButton, amount, search].forEach((node) => {
                if (node) {
                    node.disabled = sending;
                }
            });
            currencyList.querySelectorAll("button").forEach((node) => (node.disabled = sending));
            root.querySelectorAll("[data-pay-close]").forEach((node) => (node.disabled = sending));
        };

        const errorMessage = (status, body) => {
            if (status === 419) {
                return data.textExpired;
            }

            const fieldErrors = body && typeof body.errors === "object" && body.errors ? Object.values(body.errors).flat() : [];
            const first = fieldErrors.find((value) => typeof value === "string" && value);

            if (first) {
                return first;
            }

            return typeof body?.message === "string" && body.message ? body.message : data.textFailed;
        };

        sendButton.addEventListener("click", () => {
            if (state.sending || problem()) {
                return;
            }

            setSending(true);
            setStatus(data.textSending);

            fetch(data.payUrl, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({
                    recipient: state.recipient.username,
                    currency: state.currency,
                    amount: Number(amount.value),
                }),
            })
                .then((response) =>
                    response
                        .json()
                        .catch(() => null)
                        .then((body) => ({ ok: response.ok && body?.success === true, status: response.status, body })),
                )
                .then(({ ok, status: code, body }) => {
                    setSending(false);
                    showForm();

                    if (Array.isArray(body?.currencies)) {
                        applyCurrencies(body.currencies);
                    }

                    if (ok) {
                        amount.value = "";
                        setStatus(typeof body.message === "string" ? body.message : "", "success");
                        submitButton.focus();

                        return;
                    }

                    setStatus(errorMessage(code, body), "error");
                    // A failed attempt may still have moved something (a refund, a lost answer): show what is there now.
                    loadBalancesQuietly();
                    submitButton.focus();
                })
                .catch(() => {
                    setSending(false);
                    showForm();
                    setStatus(data.textFailed, "error");
                    loadBalancesQuietly();
                });
        });

        const loadBalancesQuietly = () => {
            fetch(data.balancesUrl, { headers: { Accept: "application/json" }, credentials: "same-origin" })
                .then((response) => (response.ok ? response.json() : null))
                .then((response) => response && applyCurrencies(response.currencies))
                .catch(() => undefined);
        };
    };

    const start = () => document.querySelectorAll("[data-client-pay]").forEach(setup);

    window.atomClientPay = { start };

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", start);
    } else {
        start();
    }
})();
