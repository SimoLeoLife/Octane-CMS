(function () {
    'use strict';

    function initialiseHorizonHelpCenter() {
        var root = document.querySelector('[data-horizon-help-center]');
        if (!root || root.dataset.horizonReady === 'true') {
            return;
        }

        root.dataset.horizonReady = 'true';

        var form = root.querySelector('[data-horizon-search-form]');
        var input = root.querySelector('[data-horizon-search-input]');
        var results = root.querySelector('[data-horizon-search-results]');
        var resultsList = root.querySelector('[data-horizon-search-list]');
        var emptyState = root.querySelector('[data-horizon-search-empty]');
        var searchableItems = Array.prototype.slice.call(root.querySelectorAll('[data-horizon-search-item]'));
        var focusButtons = root.querySelectorAll('[data-horizon-focus-search]');
        var categoryLinks = root.querySelectorAll('.hp-horizon-category');
        var searchIndexNode = root.querySelector('[data-horizon-search-index]');
        var indexedArticles = [];
        var initialQuery = input ? input.value : '';
        var liveSearchDirty = false;

        searchableItems.forEach(function (item, index) {
            if (!item.id) {
                item.id = 'horizon-search-item-' + (index + 1);
            }
        });

        if (searchIndexNode) {
            try {
                indexedArticles = JSON.parse(searchIndexNode.textContent || '[]');
                if (!Array.isArray(indexedArticles)) {
                    indexedArticles = [];
                }
            } catch (error) {
                indexedArticles = [];
            }
        }

        function normalise(value) {
            return String(value || '')
                .toLocaleLowerCase('de-DE')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim();
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function setResultsOpen(isOpen) {
            if (results) {
                results.hidden = !isOpen;
                results.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            }
            if (input) {
                input.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
        }

        function resultsAreOpen() {
            return Boolean(results && !results.hidden);
        }

        function closeResults() {
            setResultsOpen(false);
            if (emptyState) {
                emptyState.hidden = true;
            }
        }

        function closeSiblingDetails(activeItem) {
            if (!activeItem) {
                return;
            }

            var group = activeItem.getAttribute('data-horizon-accordion-group');
            if (!group) {
                return;
            }

            root.querySelectorAll('[data-horizon-accordion-group="' + group + '"]').forEach(function (item) {
                if (item !== activeItem && item.open) {
                    item.open = false;
                }
            });
        }

        function bindExclusiveAccordions() {
            var groups = {};

            root.querySelectorAll('[data-horizon-accordion-group]').forEach(function (item) {
                var group = item.getAttribute('data-horizon-accordion-group');
                var summary = item.querySelector('summary');

                groups[group] = groups[group] || [];
                groups[group].push(item);

                if (summary) {
                    summary.addEventListener('click', function () {
                        if (!item.open) {
                            closeSiblingDetails(item);
                        }
                    }, true);
                }

                item.addEventListener('toggle', function () {
                    if (item.open) {
                        closeSiblingDetails(item);
                    }
                });
            });

            Object.keys(groups).forEach(function (group) {
                var firstOpenFound = false;
                groups[group].forEach(function (item) {
                    if (!item.open) {
                        return;
                    }
                    if (!firstOpenFound) {
                        firstOpenFound = true;
                        return;
                    }
                    item.open = false;
                });
            });
        }

        function collectMatches(query) {
            var cleanedQuery = normalise(query);
            var matches = [];
            var seenTitles = {};

            if (cleanedQuery.length < 2) {
                return matches;
            }

            searchableItems.forEach(function (item) {
                if (normalise(item.dataset.horizonSearchText).indexOf(cleanedQuery) === -1) {
                    return;
                }

                var title = item.dataset.horizonSearchTitle || 'Hilfethema';
                var key = normalise(title);
                if (seenTitles[key]) {
                    return;
                }

                seenTitles[key] = true;

                if (item.tagName.toLowerCase() === 'details') {
                    matches.push({
                        title: title,
                        href: '#' + item.id,
                        target: item
                    });
                    return;
                }

                if (item.tagName.toLowerCase() === 'a' && item.getAttribute('href')) {
                    matches.push({
                        title: title,
                        href: item.getAttribute('href'),
                        target: null
                    });
                }
            });

            indexedArticles.forEach(function (article) {
                var title = article && article.title ? String(article.title) : '';
                var text = article && article.text ? String(article.text) : title;
                var url = article && article.url ? String(article.url) : '';
                var key = normalise(title);

                if (!title || !url || seenTitles[key] || normalise(text).indexOf(cleanedQuery) === -1) {
                    return;
                }

                seenTitles[key] = true;
                matches.push({
                    title: title,
                    href: url,
                    target: null
                });
            });

            return matches.slice(0, 8);
        }

        function renderResults(query) {
            if (!results || !resultsList || !emptyState) {
                return;
            }

            var cleanedQuery = normalise(query);
            resultsList.innerHTML = '';

            if (cleanedQuery.length < 2) {
                closeResults();
                return;
            }

            var matches = collectMatches(query);
            emptyState.hidden = matches.length > 0;

            matches.forEach(function (match) {
                var link = document.createElement('a');
                link.href = match.href;
                link.setAttribute('role', 'option');
                link.innerHTML = '<span>' + escapeHtml(match.title) + '</span><b>→</b>';

                if (match.target) {
                    link.addEventListener('click', function (event) {
                        event.preventDefault();
                        closeSiblingDetails(match.target);
                        match.target.open = true;
                        closeResults();

                        window.setTimeout(function () {
                            match.target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 20);
                    });
                } else {
                    link.addEventListener('click', closeResults);
                }

                resultsList.appendChild(link);
            });

            setResultsOpen(true);
        }

        bindExclusiveAccordions();

        if (input) {
            input.addEventListener('input', function () {
                liveSearchDirty = input.value !== initialQuery || input.value.length === 0;
                renderResults(input.value);
            });

            input.addEventListener('focus', function () {
                if (liveSearchDirty) {
                    renderResults(input.value);
                }
            });

            input.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeResults();
                    input.blur();
                }
            });
        }

        if (form) {
            form.addEventListener('submit', closeResults);
        }

        focusButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                if (!input) {
                    return;
                }

                closeResults();
                root.querySelector('.hp-horizon-hero').scrollIntoView({ behavior: 'smooth', block: 'start' });
                window.setTimeout(function () {
                    input.focus({ preventScroll: true });
                }, 450);
            });
        });

        categoryLinks.forEach(function (link) {
            link.addEventListener('click', closeResults);
        });

        document.addEventListener('click', function (event) {
            if (results && !results.contains(event.target) && (!form || !form.contains(event.target))) {
                closeResults();
            }
        });

        window.addEventListener('scroll', function () {
            if (resultsAreOpen()) {
                closeResults();
            }
        }, { passive: true });

        window.addEventListener('resize', closeResults, { passive: true });
    }

    document.addEventListener('DOMContentLoaded', initialiseHorizonHelpCenter);
    document.addEventListener('turbolinks:load', initialiseHorizonHelpCenter);
})();
