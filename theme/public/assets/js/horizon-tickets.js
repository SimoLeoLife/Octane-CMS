(() => {
    const init = () => {
        document.querySelectorAll('.hp-ticket-form textarea[maxlength]').forEach((textarea) => {
            const counter = textarea.closest('.hp-ticket-field')?.querySelector('[data-ticket-counter]');
            if (!counter) return;

            const update = () => {
                const max = Number(textarea.getAttribute('maxlength') || 12000);
                counter.textContent = `${textarea.value.length.toLocaleString('de-DE')} / ${max.toLocaleString('de-DE')}`;
            };

            textarea.addEventListener('input', update);
            update();
        });

        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            if (form.dataset.confirmReady === '1') return;
            form.dataset.confirmReady = '1';
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm || 'Aktion wirklich ausführen?')) {
                    event.preventDefault();
                }
            });
        });
    };

    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('turbolinks:load', init);
    init();
})();
