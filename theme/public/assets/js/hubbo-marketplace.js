(() => {
    'use strict';

    const pad = (value) => String(Math.max(0, value)).padStart(2, '0');
    const countdowns = [...document.querySelectorAll('[data-marketplace-countdown]')];
    let refreshQueued = false;

    const updateCountdown = (element) => {
        const target = Date.parse(element.dataset.marketplaceCountdown || '');
        if (!Number.isFinite(target)) return;
        const remaining = Math.max(0, target - Date.now());
        const totalSeconds = Math.floor(remaining / 1000);
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (element.dataset.compact === '1') {
            const compact = days > 0
                ? `${days}T ${hours}h`
                : hours > 0
                    ? `${hours}h ${minutes}m`
                    : `${minutes}m ${seconds}s`;
            element.textContent = remaining > 0 ? compact : 'Beendet';
        } else {
            const values = {days, hours, minutes, seconds};
            Object.entries(values).forEach(([key, value]) => {
                const node = element.querySelector(`[data-${key}]`);
                if (node) node.textContent = pad(value);
            });
        }

        if (remaining <= 0 && !refreshQueued) {
            refreshQueued = true;
            window.setTimeout(() => window.location.reload(), 3500);
        }
    };

    if (countdowns.length) {
        countdowns.forEach(updateCountdown);
        window.setInterval(() => countdowns.forEach(updateCountdown), 1000);
    }

    const numberFormatter = new Intl.NumberFormat('de-DE');
    const liveAuctions = [...document.querySelectorAll('[data-marketplace-live-auction][data-marketplace-live-url]')];

    const renderHighestBidder = (root, bidder) => {
        const container = root.querySelector('[data-live-highest-bidder]');
        if (!container) return;

        const label = container.querySelector(':scope > span');
        [...container.children].forEach((child) => {
            if (child !== label) child.remove();
        });

        if (!bidder) {
            const empty = document.createElement('strong');
            empty.dataset.liveHighestUser = '';
            empty.textContent = 'Noch kein Gebot';
            container.appendChild(empty);
            return;
        }

        const row = document.createElement('div');
        if (bidder.avatar) {
            const image = document.createElement('img');
            image.src = bidder.avatar;
            image.alt = '';
            image.dataset.liveHighestAvatar = '';
            row.appendChild(image);
        }
        const name = document.createElement('strong');
        name.dataset.liveHighestUser = '';
        name.textContent = bidder.username || 'Unbekannter Bewohner';
        row.appendChild(name);
        container.appendChild(row);
    };

    const renderBidHistory = (root, bids) => {
        const history = root.querySelector('[data-live-bid-history]');
        if (!history) return;
        const limit = Math.max(1, Number.parseInt(history.dataset.historyLimit || '6', 10) || 6);
        const visible = Array.isArray(bids) ? bids.slice(0, limit) : [];
        history.replaceChildren();

        if (!visible.length) {
            const empty = document.createElement('div');
            empty.className = 'hpm-empty hpm-empty--compact';
            empty.textContent = 'Noch keine Gebote. Sei der Erste.';
            history.appendChild(empty);
            return;
        }

        visible.forEach((bid, index) => {
            const article = document.createElement('article');
            if (index === 0) article.classList.add('is-leading');

            const bidder = document.createElement('div');
            bidder.className = 'hpm-bidder';
            if (bid.avatar) {
                const image = document.createElement('img');
                image.src = bid.avatar;
                image.alt = '';
                bidder.appendChild(image);
            }

            const identity = document.createElement('span');
            const username = document.createElement('strong');
            username.textContent = bid.username || 'Unbekannter Bewohner';
            identity.appendChild(username);
            if (index === 0) {
                const leader = document.createElement('mark');
                leader.textContent = 'Höchstbietender';
                identity.appendChild(leader);
            }
            const time = document.createElement('small');
            time.textContent = bid.created_at_human || '';
            identity.appendChild(time);
            bidder.appendChild(identity);

            const amount = document.createElement('b');
            amount.append(document.createTextNode(`${numberFormatter.format(Number(bid.amount) || 0)} `));
            const currency = document.createElement('em');
            currency.textContent = 'T';
            amount.appendChild(currency);

            article.append(bidder, amount);
            history.appendChild(article);
        });
    };

    const refreshLiveAuction = async (root) => {
        if (document.hidden || root.dataset.marketplaceStatus !== 'active') return;
        try {
            const response = await fetch(root.dataset.marketplaceLiveUrl, {
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!response.ok) return;
            const data = await response.json();

            if (!data || data.status !== 'active') {
                window.location.reload();
                return;
            }

            const price = root.querySelector('[data-live-price]');
            if (price) price.textContent = numberFormatter.format(Number(data.current_price) || 0);

            const nextMinimum = root.querySelector('[data-live-next-minimum]');
            if (nextMinimum && data.next_minimum_bid !== null) {
                nextMinimum.textContent = numberFormatter.format(Number(data.next_minimum_bid) || 0);
            }

            const bidCount = root.querySelector('[data-live-bid-count]');
            if (bidCount) bidCount.textContent = numberFormatter.format(Number(data.bid_count) || 0);
            const watchers = root.querySelector('[data-live-watchers]');
            if (watchers) watchers.textContent = numberFormatter.format(Number(data.watchers_count) || 0);
            const circulation = root.querySelector('[data-live-circulation]');
            if (circulation && data.circulation_count !== null && data.circulation_count !== undefined) {
                circulation.textContent = numberFormatter.format(Number(data.circulation_count) || 0);
            }

            const countdown = root.querySelector('[data-marketplace-countdown]');
            if (countdown && data.ends_at) {
                countdown.dataset.marketplaceCountdown = data.ends_at;
                updateCountdown(countdown);
            }

            const reserveState = root.querySelector('[data-live-reserve-state]');
            if (reserveState && data.has_reserve) {
                reserveState.classList.toggle('is-met', Boolean(data.reserve_met));
                reserveState.classList.toggle('is-open', !data.reserve_met);
                reserveState.textContent = data.reserve_met ? '✓ Mindestpreis erreicht' : '◇ Mindestpreis noch nicht erreicht';
            }

            const bidInput = root.querySelector('[data-live-bid-input]');
            if (
                bidInput
                && data.buy_now_price !== null
                && data.next_minimum_bid !== null
                && Number(data.next_minimum_bid) >= Number(data.buy_now_price)
            ) {
                window.location.reload();
                return;
            }
            if (bidInput && data.next_minimum_bid !== null) {
                const minimum = Number(data.next_minimum_bid) || 1;
                bidInput.min = String(minimum);
                if (document.activeElement !== bidInput && (Number(bidInput.value) || 0) < minimum) {
                    bidInput.value = String(minimum);
                }
            }

            renderHighestBidder(root, data.current_bidder);
            renderBidHistory(root, data.bids);
        } catch (_) {
            // Der Marktplatz bleibt ohne Polling vollständig nutzbar.
        }
    };

    if (liveAuctions.length) {
        liveAuctions.forEach((root) => {
            window.setTimeout(() => refreshLiveAuction(root), 1600);
            window.setInterval(() => refreshLiveAuction(root), 8000);
        });
    }

    document.querySelectorAll('[data-marketplace-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.marketplaceConfirm || 'Aktion wirklich ausführen?')) {
                event.preventDefault();
            }
        });
    });

    const inventorySearch = document.querySelector('[data-marketplace-inventory-search]');
    const inventoryGrid = document.querySelector('[data-marketplace-inventory-grid]');
    if (inventorySearch && inventoryGrid) {
        inventorySearch.addEventListener('input', () => {
            const query = inventorySearch.value.trim().toLocaleLowerCase('de');
            inventoryGrid.querySelectorAll('.hpm-inventory-item').forEach((item) => {
                const name = (item.dataset.name || '').toLocaleLowerCase('de');
                item.hidden = query !== '' && !name.includes(query);
            });
        });
    }

    const preview = document.querySelector('[data-marketplace-preview]');
    const radios = [...document.querySelectorAll('input[name="item_instance_id"]')];
    if (preview && radios.length) {
        const nameNode = preview.querySelector('[data-preview-name]');
        const limitedNode = preview.querySelector('[data-preview-limited]');
        const iconNode = preview.querySelector('[data-preview-icon]');
        const placeholderNode = preview.querySelector('[data-preview-placeholder]');

        const render = (radio) => {
            if (!radio) return;
            const name = radio.dataset.name || 'Ausgewähltes Möbel';
            const icon = radio.dataset.icon || '';
            const limited = radio.dataset.limited || '0:0';
            const rarity = radio.dataset.rarity || 'Standardmöbel';
            const rarityLevel = Number.parseInt(radio.dataset.rarityLevel || '0', 10) || 0;
            const circulation = Number.parseInt(radio.dataset.circulation || '0', 10) || 0;
            if (nameNode) nameNode.textContent = name;
            if (limitedNode) {
                const parts = [rarityLevel > 0 ? `${rarity} · Stufe ${rarityLevel}/5` : rarity, `${numberFormatter.format(circulation)} im Umlauf`];
                if (limited !== '0:0') parts.push(`LTD ${limited}`);
                limitedNode.textContent = parts.join(' · ');
            }
            if (iconNode) {
                if (icon) {
                    iconNode.src = icon;
                    iconNode.alt = name;
                    iconNode.hidden = false;
                    if (placeholderNode) placeholderNode.hidden = true;
                } else {
                    iconNode.hidden = true;
                    if (placeholderNode) placeholderNode.hidden = false;
                }
            }
        };

        radios.forEach((radio) => radio.addEventListener('change', () => render(radio)));
        render(radios.find((radio) => radio.checked));
    }
})();
