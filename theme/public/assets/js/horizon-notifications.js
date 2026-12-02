(() => {
    const endpoint = document.body?.dataset.ticketNotificationsUrl;
    if (!endpoint) return;

    let lastCount = null;
    let timer = null;

    const setBadge = (element, count) => {
        element.textContent = String(count);
        element.classList.toggle('is-visible', count > 0);
        element.setAttribute('aria-label', `${count} Ticket-Hinweise`);
    };

    const updateBanner = (element, payload) => {
        const count = Number(payload.count || 0);
        element.hidden = count < 1;
        element.classList.toggle('is-visible', count > 0);
        if (payload.url) element.setAttribute('href', payload.url);

        const title = element.querySelector('[data-ticket-notification-title]');
        const message = element.querySelector('[data-ticket-notification-message]');
        const countElement = element.querySelector('[data-ticket-notification-count]');
        if (title) title.textContent = payload.title || '';
        if (message) message.textContent = payload.message || '';
        if (countElement) countElement.textContent = String(count);
    };

    const apply = (payload) => {
        const count = Number(payload.count || 0);
        document.querySelectorAll('[data-ticket-notification-badge]').forEach((element) => setBadge(element, count));
        document.querySelectorAll('[data-ticket-notification-banner]').forEach((element) => updateBanner(element, payload));

        if (lastCount !== null && count > lastCount) {
            document.querySelectorAll('[data-ticket-notification-badge]').forEach((element) => {
                element.animate(
                    [{ transform: 'scale(1)' }, { transform: 'scale(1.32)' }, { transform: 'scale(1)' }],
                    { duration: 520, easing: 'ease-out' }
                );
            });
        }
        lastCount = count;
    };

    const poll = async () => {
        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (response.ok) apply(await response.json());
        } catch (_) {
            // Netzwerkfehler bleiben lautlos; beim nächsten Intervall wird erneut geprüft.
        }
    };

    const start = () => {
        if (timer) window.clearInterval(timer);
        poll();
        timer = window.setInterval(poll, 30000);
    };

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) poll();
    });
    document.addEventListener('DOMContentLoaded', start);
    document.addEventListener('turbolinks:load', start);
    start();
})();
