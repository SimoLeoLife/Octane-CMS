(() => {
    'use strict';

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const scrollToStatus = (event) => {
        const trigger = event.currentTarget;
        const selector = trigger.getAttribute('href');
        const target = selector ? document.querySelector(selector) : null;

        if (!target) {
            return;
        }

        event.preventDefault();

        const topbar = document.querySelector('.hp-maintenance-topbar');
        const topbarPosition = topbar ? window.getComputedStyle(topbar).position : '';
        const topbarOffset = topbar && ['fixed', 'sticky'].includes(topbarPosition)
            ? topbar.getBoundingClientRect().height + 24
            : 24;
        const targetTop = Math.max(
            0,
            target.getBoundingClientRect().top + window.scrollY - topbarOffset
        );

        window.scrollTo({
            top: targetTop,
            behavior: reduceMotion.matches ? 'auto' : 'smooth',
        });

        window.setTimeout(() => {
            target.focus({ preventScroll: true });
        }, reduceMotion.matches ? 0 : 420);
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-maintenance-scroll').forEach((trigger) => {
            trigger.addEventListener('click', scrollToStatus);
        });
    });
})();
