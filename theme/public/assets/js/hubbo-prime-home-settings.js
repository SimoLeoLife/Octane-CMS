(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
        || document.body.classList.contains('hp-id-reduced-motion');

    if (document.body.classList.contains('hp-home-context')) {
        document.querySelectorAll('[data-count]').forEach((element) => {
            const target = Number.parseInt(element.dataset.count || '0', 10);
            if (!Number.isFinite(target) || target <= 0 || reducedMotion) return;

            const formatter = new Intl.NumberFormat('de-DE');
            const duration = Math.min(900, Math.max(380, target / 12));
            const started = performance.now();

            const tick = (now) => {
                const progress = Math.min(1, (now - started) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                element.textContent = formatter.format(Math.round(target * eased));
                if (progress < 1) requestAnimationFrame(tick);
            };

            requestAnimationFrame(tick);
        });

        document.querySelectorAll('a[href^="#"]').forEach((link) => {
            link.addEventListener('click', (event) => {
                const target = document.querySelector(link.getAttribute('href'));
                if (!target) return;
                event.preventDefault();
                const headerOffset = 96;
                const top = target.getBoundingClientRect().top + window.scrollY - headerOffset;
                window.scrollTo({top, behavior: reducedMotion ? 'auto' : 'smooth'});
                target.setAttribute('tabindex', '-1');
                target.focus({preventScroll: true});
            });
        });
    }

    if (document.body.classList.contains('hp-settings-context')) {
        const active = document.querySelector('.hp-identity-nav > a.is-active');
        if (active && window.innerWidth <= 860) {
            active.scrollIntoView({block: 'nearest', inline: 'center'});
        }
    }
})();
