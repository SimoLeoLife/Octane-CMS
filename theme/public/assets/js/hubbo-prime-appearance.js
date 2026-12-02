/* Habbo Prime v40.1.0.8.1 – functional appearance preferences */
(function () {
    'use strict';

    var COOKIE_NAME = 'hubbo_prime_last_area';

    function ready(callback) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback, { once: true });
            return;
        }
        callback();
    }

    function writeAreaCookie(area) {
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = COOKIE_NAME + '=' + encodeURIComponent(area)
            + '; Path=/; Max-Age=31536000; SameSite=Lax' + secure;
    }

    function clearAreaCookie() {
        document.cookie = COOKIE_NAME + '=; Path=/; Max-Age=0; SameSite=Lax';
    }

    function rememberCurrentArea(body) {
        if (body.dataset.primeRememberLastArea !== '1') {
            clearAreaCookie();
            return;
        }

        var area = (body.dataset.primeCurrentArea || '').trim();
        if (area !== '') {
            writeAreaCookie(area);
        }
    }

    function hasAccessibleName(element) {
        if (element.hasAttribute('aria-label') || element.hasAttribute('aria-labelledby')) {
            return true;
        }
        if (element.labels && element.labels.length > 0) {
            return true;
        }
        if (element.matches('input[type="submit"], input[type="button"]') && element.value.trim() !== '') {
            return true;
        }
        if (element.matches('button, a[href]') && element.textContent.trim() !== '') {
            return true;
        }
        var image = element.querySelector ? element.querySelector('img[alt]') : null;
        return Boolean(image && image.getAttribute('alt').trim() !== '');
    }

    function enhanceAccessibleNames(root) {
        var selector = 'button, a[href], input:not([type="hidden"]), select, textarea, [data-screenreader-label]';
        var elements = [];
        if (root.matches && root.matches(selector)) {
            elements.push(root);
        }
        if (root.querySelectorAll) {
            elements = elements.concat(Array.prototype.slice.call(root.querySelectorAll(selector)));
        }

        elements.forEach(function (element) {
            if (hasAccessibleName(element)) {
                return;
            }

            var image = element.querySelector ? element.querySelector('img[alt]') : null;
            var label = element.getAttribute('data-screenreader-label')
                || element.getAttribute('title')
                || (image ? image.getAttribute('alt') : '')
                || element.getAttribute('placeholder')
                || '';

            label = label.trim();
            if (label !== '') {
                element.setAttribute('aria-label', label);
            }
        });
    }

    function addSkipLink() {
        if (document.querySelector('.hp-sr-skip')) {
            return;
        }

        var main = document.querySelector('main, [role="main"], .hp-me2-page, .hp-identity-page, .hp-page');
        if (!main) {
            return;
        }

        if (!main.id) {
            main.id = 'prime-main-content';
        }
        if (!main.hasAttribute('tabindex')) {
            main.setAttribute('tabindex', '-1');
        }

        var link = document.createElement('a');
        link.className = 'hp-sr-skip';
        link.href = '#' + main.id;
        link.textContent = 'Direkt zum Hauptinhalt';
        document.body.insertBefore(link, document.body.firstChild);
    }

    ready(function () {
        var body = document.body;
        if (!body) {
            return;
        }

        rememberCurrentArea(body);

        if (!body.classList.contains('hp-id-screenreader-labels')) {
            return;
        }

        addSkipLink();
        enhanceAccessibleNames(document);

        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node instanceof Element) {
                        enhanceAccessibleNames(node);
                    }
                });
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    });
})();
