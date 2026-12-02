(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.querySelector('[data-nexus-root]');
        if (!root) return;

        const tabs = [...root.querySelectorAll('[data-nexus-tab]')];
        const panels = [...root.querySelectorAll('[data-nexus-panel]')];

        const activateTab = (name, updateUrl = true, focusTab = false) => {
            const fallback = tabs[0]?.dataset.nexusTab || 'friends';
            const selected = tabs.some((tab) => tab.dataset.nexusTab === name)
                ? name
                : fallback;

            tabs.forEach((tab) => {
                const active = tab.dataset.nexusTab === selected;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.tabIndex = active ? 0 : -1;

                if (active && focusTab) tab.focus();
            });

            panels.forEach((panel) => {
                const active = panel.dataset.nexusPanel === selected;
                panel.hidden = !active;
                panel.classList.toggle('is-active', active);
            });

            if (updateUrl) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', selected);
                url.hash = '';
                history.replaceState(
                    { nexusTab: selected },
                    '',
                    `${url.pathname}${url.search}`
                );
            }
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => activateTab(tab.dataset.nexusTab));
            tab.addEventListener('keydown', (event) => {
                const currentIndex = tabs.indexOf(tab);
                let targetIndex = null;

                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                    targetIndex = (currentIndex + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                    targetIndex = (currentIndex - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    targetIndex = 0;
                } else if (event.key === 'End') {
                    targetIndex = tabs.length - 1;
                }

                if (targetIndex === null) return;

                event.preventDefault();
                activateTab(tabs[targetIndex].dataset.nexusTab, true, true);
            });
        });

        const urlTab = new URLSearchParams(window.location.search).get('tab');
        activateTab(urlTab || window.location.hash.replace('#', '') || 'friends', false);

        const search = root.querySelector('[data-friend-search]');
        const filters = [...root.querySelectorAll('[data-friend-filter]')];
        const sort = root.querySelector('[data-friend-sort]');
        const grid = root.querySelector('[data-friend-grid]');
        const cards = [...root.querySelectorAll('[data-friend-card]')];
        const empty = root.querySelector('[data-friend-search-empty]');
        let currentFilter = 'all';

        const sortFriends = () => {
            if (!grid || cards.length < 2) return;

            const mode = sort?.value || 'recommended';
            const sorted = [...cards].sort((first, second) => {
                const firstName = first.dataset.friendName || '';
                const secondName = second.dataset.friendName || '';
                const firstFavorite = first.dataset.friendFavorite === '1' ? 1 : 0;
                const secondFavorite = second.dataset.friendFavorite === '1' ? 1 : 0;
                const firstOnline = first.dataset.friendStatus === 'online' ? 1 : 0;
                const secondOnline = second.dataset.friendStatus === 'online' ? 1 : 0;
                const firstIgnored = first.dataset.friendIgnored === '1' ? 1 : 0;
                const secondIgnored = second.dataset.friendIgnored === '1' ? 1 : 0;
                const firstSince = Number(first.dataset.friendSince || 0);
                const secondSince = Number(second.dataset.friendSince || 0);
                const firstPresence = Number(first.dataset.friendPresence || 0);
                const secondPresence = Number(second.dataset.friendPresence || 0);
                const firstNote = first.dataset.friendNote === '1' ? 1 : 0;
                const secondNote = second.dataset.friendNote === '1' ? 1 : 0;
                const firstMilestone = Number(first.dataset.friendMilestoneDays || 999999);
                const secondMilestone = Number(second.dataset.friendMilestoneDays || 999999);

                if (mode === 'name') {
                    return firstName.localeCompare(secondName, 'de');
                }

                if (mode === 'active') {
                    return secondPresence - firstPresence || firstName.localeCompare(secondName, 'de');
                }

                if (mode === 'notes') {
                    return secondNote - firstNote
                        || secondPresence - firstPresence
                        || firstName.localeCompare(secondName, 'de');
                }

                if (mode === 'milestone') {
                    return firstMilestone - secondMilestone
                        || firstName.localeCompare(secondName, 'de');
                }

                if (mode === 'newest') {
                    return secondSince - firstSince || firstName.localeCompare(secondName, 'de');
                }

                if (mode === 'longest') {
                    const safeFirst = firstSince > 0 ? firstSince : Number.MAX_SAFE_INTEGER;
                    const safeSecond = secondSince > 0 ? secondSince : Number.MAX_SAFE_INTEGER;
                    return safeFirst - safeSecond || firstName.localeCompare(secondName, 'de');
                }

                return secondFavorite - firstFavorite
                    || firstIgnored - secondIgnored
                    || secondOnline - firstOnline
                    || firstName.localeCompare(secondName, 'de');
            });

            sorted.forEach((card) => grid.appendChild(card));
        };

        const filterFriends = () => {
            const query = (search?.value || '').trim().toLocaleLowerCase('de');
            let visible = 0;

            cards.forEach((card) => {
                const matchesText = !query || (card.dataset.friendName || '').includes(query);
                const matchesFilter = currentFilter === 'all'
                    || (currentFilter === 'favorite' && card.dataset.friendFavorite === '1')
                    || (currentFilter === 'ignored' && card.dataset.friendIgnored === '1')
                    || (currentFilter === 'recent' && card.dataset.friendRecent === '1')
                    || (currentFilter === 'notes' && card.dataset.friendNote === '1')
                    || (currentFilter === 'unorganized' && card.dataset.friendOrganized !== '1')
                    || (currentFilter === 'milestone' && card.dataset.friendMilestone === '1')
                    || (
                        currentFilter.startsWith('circle:')
                        && (card.dataset.friendCircles || '').includes(`,${currentFilter.slice(7)},`)
                    )
                    || card.dataset.friendStatus === currentFilter;
                const show = matchesText && matchesFilter;
                card.hidden = !show;
                if (show) visible += 1;
            });

            sortFriends();

            if (empty) {
                const shouldHide = visible > 0 || cards.length === 0;
                empty.hidden = shouldHide;
                empty.toggleAttribute('hidden', shouldHide);
            }
        };

        search?.addEventListener('input', filterFriends);
        sort?.addEventListener('change', filterFriends);
        filters.forEach((button) => {
            button.addEventListener('click', () => {
                currentFilter = button.dataset.friendFilter || 'all';
                filters.forEach((item) => item.classList.toggle('is-active', item === button));
                filterFriends();
            });
        });

        // Initial state must be synchronized because author CSS can otherwise
        // visually override the native hidden attribute before the first input.
        filterFriends();

        root.querySelectorAll('[data-nexus-jump]').forEach((button) => {
            button.addEventListener('click', () => {
                activateTab(button.dataset.nexusJump || 'friends');
                root.querySelector('.hp-nexus-tabs')?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                });
            });
        });

        root.querySelectorAll('[data-ignore-toggle]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const name = form.dataset.name || 'diesen Bewohner';
                const mode = form.dataset.mode || 'mute';
                const message = mode === 'unmute'
                    ? `Stummschaltung für ${name} wirklich aufheben?`
                    : `${name} im Hotel stummschalten? Die Freundschaft bleibt bestehen.`;

                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        root.querySelectorAll('[data-friend-remove]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const name = form.dataset.name || 'diesen Bewohner';
                if (!window.confirm(`${name} wirklich aus deiner Freundesliste entfernen?`)) {
                    event.preventDefault();
                }
            });
        });

        root.querySelectorAll('[data-request-scope-root]').forEach((scope) => {
            const cards = [...scope.querySelectorAll('[data-request-card]')];
            const search = scope.querySelector('[data-request-search]');
            const filters = [...scope.querySelectorAll('[data-request-filter]')];
            const selectAll = scope.querySelector('[data-request-select-all]');
            const batch = scope.querySelector('[data-request-batch]');
            const selectedCount = batch?.querySelector('[data-request-selected-count]');
            const empty = scope.querySelector('[data-request-empty]');
            let currentFilter = 'all';

            const visibleCards = () => cards.filter((card) => !card.hidden);
            const checkboxes = () => cards
                .map((card) => card.querySelector('[data-request-checkbox]'))
                .filter(Boolean);

            const updateSelection = () => {
                const selected = checkboxes().filter((checkbox) => checkbox.checked);
                const visible = visibleCards()
                    .map((card) => card.querySelector('[data-request-checkbox]'))
                    .filter(Boolean);
                const selectedVisible = visible.filter((checkbox) => checkbox.checked);

                if (selectedCount) selectedCount.textContent = String(selected.length);

                if (batch) {
                    const shouldHide = selected.length === 0;
                    batch.hidden = shouldHide;
                    batch.toggleAttribute('hidden', shouldHide);
                }

                if (selectAll) {
                    selectAll.checked = visible.length > 0 && selectedVisible.length === visible.length;
                    selectAll.indeterminate = selectedVisible.length > 0
                        && selectedVisible.length < visible.length;
                }
            };

            const filterRequests = () => {
                const query = (search?.value || '').trim().toLocaleLowerCase('de');
                let visible = 0;

                cards.forEach((card) => {
                    const matchesText = !query
                        || (card.dataset.requestName || '').includes(query);
                    const matchesFilter = currentFilter === 'all'
                        || (currentFilter === 'mutual' && card.dataset.requestMutual === '1')
                        || (currentFilter === 'online' && card.dataset.requestOnline === '1')
                        || (
                            currentFilter === 'without-mutual'
                            && card.dataset.requestMutual !== '1'
                        );
                    const show = matchesText && matchesFilter;

                    card.hidden = !show;
                    if (show) visible += 1;
                });

                if (empty) {
                    const shouldHide = visible > 0 || cards.length === 0;
                    empty.hidden = shouldHide;
                    empty.toggleAttribute('hidden', shouldHide);
                }

                updateSelection();
            };

            search?.addEventListener('input', filterRequests);

            filters.forEach((button) => {
                button.addEventListener('click', () => {
                    currentFilter = button.dataset.requestFilter || 'all';
                    filters.forEach((entry) => {
                        entry.classList.toggle('is-active', entry === button);
                    });
                    filterRequests();
                });
            });

            selectAll?.addEventListener('change', () => {
                visibleCards().forEach((card) => {
                    const checkbox = card.querySelector('[data-request-checkbox]');
                    if (checkbox) checkbox.checked = selectAll.checked;
                });
                updateSelection();
            });

            checkboxes().forEach((checkbox) => {
                checkbox.addEventListener('change', updateSelection);
            });

            batch?.addEventListener('submit', (event) => {
                const count = checkboxes().filter((checkbox) => checkbox.checked).length;
                const scopeName = batch.dataset.scope || 'incoming';
                const action = event.submitter?.value || (
                    scopeName === 'outgoing' ? 'cancel' : 'decline'
                );
                const message = action === 'accept'
                    ? `${count} ausgewählte Anfrage${count === 1 ? '' : 'n'} annehmen?`
                    : action === 'decline'
                        ? `${count} ausgewählte Anfrage${count === 1 ? '' : 'n'} ablehnen?`
                        : `${count} ausgewählte gesendete Anfrage${count === 1 ? '' : 'n'} zurückziehen?`;

                if (count < 1 || !window.confirm(message)) {
                    event.preventDefault();
                }
            });

            filterRequests();
        });

        root.querySelectorAll('[data-request-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.requestConfirm || 'Aktion wirklich ausführen?')) {
                    event.preventDefault();
                }
            });
        });

        root.querySelectorAll('[data-circle-delete]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const name = form.dataset.name || 'diesen Freundeskreis';
                if (!window.confirm(`Freundeskreis „${name}“ wirklich löschen? Die Freunde bleiben selbstverständlich erhalten.`)) {
                    event.preventDefault();
                }
            });
        });

        root.querySelectorAll('[data-private-note]').forEach((field) => {
            const counter = field.closest('.hp-nexus-note-field')?.querySelector('[data-private-note-count]');
            const updateCounter = () => {
                if (counter) counter.textContent = String(field.value.length);
            };

            field.addEventListener('input', updateCounter);
            updateCounter();
        });
        root.querySelectorAll('form').forEach((form) => {
            if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') {
                return;
            }

            form.addEventListener('submit', (event) => {
                if (event.defaultPrevented) return;

                if (form.dataset.nexusSubmitting === '1') {
                    event.preventDefault();
                    return;
                }

                form.dataset.nexusSubmitting = '1';
                form.classList.add('is-submitting');

                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((control) => {
                    control.disabled = true;
                    control.setAttribute('aria-disabled', 'true');
                });
            });
        });

    });
})();
