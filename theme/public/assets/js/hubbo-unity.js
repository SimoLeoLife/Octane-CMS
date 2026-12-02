(function () {
    const closableMenus = Array.from(document.querySelectorAll('[data-hp-dropdown], [data-hp-account-menu]'));

    const closeAll = (except) => {
        closableMenus.forEach((menu) => {
            if (menu !== except) menu.classList.remove('is-open');
        });
    };

    document.querySelectorAll('[data-hp-dropdown-toggle], [data-hp-account-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            const menu = toggle.closest('[data-hp-dropdown], [data-hp-account-menu]');
            const shouldOpen = !menu.classList.contains('is-open');
            closeAll(menu);
            menu.classList.toggle('is-open', shouldOpen);
            toggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        });
    });

    document.addEventListener('click', () => closeAll());
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeAll();
    });

    const unityGallerySelector = '[data-fancybox="unity-community"]';
    const unityGalleryBodyClass = 'hp-unity-gallery-open';

    // Fancybox übernimmt weiterhin Navigation, Tastatursteuerung und Thumbnails.
    // Die zusätzliche Body-Klasse begrenzt den größeren Pixel-Art-Modus gezielt
    // auf die Community-Galerie, ohne andere Fotoansichten zu verändern.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest(unityGallerySelector);

        if (!trigger) return;

        document.body.classList.add(unityGalleryBodyClass);
    }, true);

    const syncUnityGalleryState = () => {
        const fancybox = document.querySelector('.fancybox__container');

        if (!fancybox) {
            document.body.classList.remove(unityGalleryBodyClass);
            return;
        }

        if (document.body.classList.contains(unityGalleryBodyClass)) {
            fancybox.classList.add('hp-unity-fancybox');
        }
    };

    const unityGalleryObserver = new MutationObserver(syncUnityGalleryState);
    unityGalleryObserver.observe(document.body, { childList: true, subtree: true });

    const mobileToggle = document.querySelector('[data-hp-mobile-toggle]');
    const mobileMenu = document.querySelector('[data-hp-mobile-menu]');
    if (mobileToggle && mobileMenu) {
        mobileToggle.addEventListener('click', () => {
            const isOpen = mobileMenu.classList.contains('is-open');
            mobileToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            mobileToggle.setAttribute('aria-label', isOpen ? 'Menü schließen' : 'Menü öffnen');
        });
    }
})();
