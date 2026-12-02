(() => {
    'use strict';

    const setStatus = (element, message) => {
        if (!element) return;
        element.textContent = message;

        window.clearTimeout(element._hpProfileStatusTimer);
        element._hpProfileStatusTimer = window.setTimeout(() => {
            element.textContent = '';
        }, 4000);
    };

    document.addEventListener('DOMContentLoaded', () => {
        const shareButton = document.querySelector('[data-profile-share]');
        const shareStatus = document.querySelector('[data-profile-share-status]');

        shareButton?.addEventListener('click', async () => {
            const url = shareButton.dataset.profileUrl || window.location.href;
            const title = shareButton.dataset.profileTitle || document.title;

            try {
                if (navigator.share) {
                    await navigator.share({title, url});
                    setStatus(shareStatus, 'Profil wurde geteilt.');
                    return;
                }

                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(url);
                    setStatus(shareStatus, 'Profil-Link wurde kopiert.');
                    return;
                }

                const fallback = document.createElement('textarea');
                fallback.value = url;
                fallback.setAttribute('readonly', '');
                fallback.style.position = 'fixed';
                fallback.style.opacity = '0';
                document.body.appendChild(fallback);
                fallback.select();
                document.execCommand('copy');
                fallback.remove();
                setStatus(shareStatus, 'Profil-Link wurde kopiert.');
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    setStatus(shareStatus, 'Der Profil-Link konnte nicht kopiert werden.');
                }
            }
        });

        const guestbookMessage = document.querySelector('[data-guestbook-message]');
        const guestbookCount = document.querySelector('[data-guestbook-character-count]');

        const updateGuestbookCount = () => {
            if (!guestbookMessage || !guestbookCount) return;
            guestbookCount.textContent = String(guestbookMessage.value.length);
        };

        guestbookMessage?.addEventListener('input', updateGuestbookCount);
        updateGuestbookCount();

        document.querySelectorAll('[data-guestbook-delete]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm('Diesen Gästebucheintrag wirklich löschen?')) {
                    event.preventDefault();
                }
            });
        });
    });
})();
