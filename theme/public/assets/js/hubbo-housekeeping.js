(() => {
    const schemaVersion = '40.0.2.5';

    const enhanceTruncatedContent = (root = document) => {
        root.querySelectorAll('.fi-ta-cell').forEach((cell) => {
            const target = cell.querySelector('.fi-ta-text-item-label, .fi-link, span');
            if (!target || target.closest('.fi-badge') || target.dataset.hpTooltipReady) return;

            target.dataset.hpTooltipReady = 'true';
            requestAnimationFrame(() => {
                if (target.scrollWidth > target.clientWidth && !target.title) {
                    target.title = target.textContent.trim();
                    target.dataset.hpTruncate = 'true';
                }
            });
        });
    };

    const enhanceActions = (root = document) => {
        root.querySelectorAll('.fi-ta-record-actions .fi-link, .fi-ta-record-actions .fi-btn').forEach((action) => {
            if (action.dataset.hpActionReady) return;
            action.dataset.hpActionReady = 'true';
            const label = action.textContent.trim();
            if (label && !action.title) action.title = label;
        });
    };


    const enhanceSidebarAccessibility = (root = document) => {
        root.querySelectorAll('.fi-sidebar-item').forEach((item) => {
            const button = item.querySelector('.fi-sidebar-item-button, .fi-sidebar-item-btn');
            const label = item.querySelector('.fi-sidebar-item-label');
            if (!button || !label) return;

            const text = label.textContent.trim();
            if (!text) return;

            button.title = text;
            button.setAttribute('aria-label', text);
        });
    };

    let sidebarObserver = null;

    const syncShellState = () => {
        const body = document.querySelector('.fi-body');
        const sidebar = document.querySelector('.fi-main-sidebar');

        if (!body || !sidebar) return;

        const update = () => {
            body.dataset.hpSidebarOpen = sidebar.classList.contains('fi-sidebar-open')
                ? 'true'
                : 'false';
        };

        update();

        if (sidebarObserver) sidebarObserver.disconnect();
        sidebarObserver = new MutationObserver(update);
        sidebarObserver.observe(sidebar, {
            attributes: true,
            attributeFilter: ['class'],
        });
    };

    const syncTopbar = () => {
        const searchInput = document.querySelector('.fi-global-search-field input[type="search"]');
        if (searchInput) {
            searchInput.placeholder = 'Housekeeping suchen …';
            searchInput.setAttribute('aria-label', 'Housekeeping durchsuchen');
            searchInput.title = 'Housekeeping durchsuchen (Strg + K)';
        }

        syncShellState();
        enhanceTruncatedContent();
        enhanceActions();
        enhanceSidebarAccessibility();
        document.documentElement.dataset.hpUiKit = schemaVersion;
    };

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            const input = document.querySelector('.fi-global-search-field input[type="search"]');
            if (input) {
                event.preventDefault();
                input.focus();
            }
        }
    });

    const contentObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
            if (!(node instanceof Element)) return;
            enhanceTruncatedContent(node);
            enhanceActions(node);
            enhanceSidebarAccessibility(node);
        }));
    });

    const boot = () => {
        requestAnimationFrame(syncTopbar);
        contentObserver.disconnect();
        contentObserver.observe(document.body, { childList: true, subtree: true });
    };

    document.addEventListener('DOMContentLoaded', boot);
    document.addEventListener('livewire:navigated', boot);
})();
