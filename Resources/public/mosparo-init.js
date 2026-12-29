/*
 * Contao Mosparo Widget for Contao Open Source CMS
 *
 * Initializes every Mosparo box of the page. Contao can render the same form several times on a page (e.g. identical
 * insert tags), so the box ids are generated here. Boxes injected after page load (e.g. in a modal) are initialized
 * as soon as they are added to the DOM.
 */
(function () {
    'use strict';

    var initBox = function (box) {
        if (box.hasAttribute('data-mosparo-initialized')) {
            return;
        }

        if ('function' !== typeof window.mosparo) {
            console.error('Mosparo: the frontend script could not be loaded from ' + box.getAttribute('data-mosparo-host'));
            return;
        }

        var options = {};

        try {
            options = JSON.parse(box.getAttribute('data-mosparo-options') || '{}');
        } catch (e) {
            console.error('Mosparo: invalid options', e);
        }

        box.setAttribute('data-mosparo-initialized', '1');
        box.id = box.getAttribute('data-mosparo-box') + '-' + Math.random().toString(36).slice(2, 10);

        new window.mosparo(
            box.id,
            box.getAttribute('data-mosparo-host'),
            box.getAttribute('data-mosparo-uuid'),
            box.getAttribute('data-mosparo-public-key'),
            options
        );
    };

    var initAll = function (root) {
        if (root.matches && root.matches('[data-mosparo-box]')) {
            initBox(root);
        }

        if (root.querySelectorAll) {
            Array.prototype.forEach.call(root.querySelectorAll('[data-mosparo-box]'), initBox);
        }
    };

    var start = function () {
        initAll(document);

        if ('function' === typeof window.MutationObserver) {
            new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    Array.prototype.forEach.call(mutation.addedNodes, initAll);
                });
            }).observe(document.body, {childList: true, subtree: true});
        }
    };

    // The Mosparo frontend script is deferred: wait for it
    if ('complete' === document.readyState) {
        start();
    } else {
        window.addEventListener('load', start);
    }
})();
