/**
 * RequestDesk Blog - opens the popup that belongs on this page.
 *
 * Plain JavaScript in its own file: it needs neither RequireJS nor Alpine, so it
 * runs the same on Luma and Hyva and passes a strict content security policy.
 *
 * The page comes from the full page cache, so everything about this visitor is
 * decided here. What was already shown is remembered in localStorage. Nothing is
 * sent to the server.
 */
(function () {
    'use strict';

    var PREFIX = 'rd_popup_';
    var DAY = 86400000;
    var VISIT_GAP = 1800000;
    var RETRY = 2000;

    function read(key) {
        try {
            return JSON.parse(window.localStorage.getItem(PREFIX + key));
        } catch (e) {
            return null;
        }
    }

    /** False when the browser blocks storage or it is full. */
    function write(key, value) {
        try {
            window.localStorage.setItem(PREFIX + key, JSON.stringify(value));
            return true;
        } catch (e) {
            return false;
        }
    }

    /**
     * Start time of this visit, null when the browser cannot remember it. A
     * visit ends after 30 minutes without a page view.
     */
    function currentVisit() {
        var now = Date.now();
        var visit = read('visit');
        var id = visit && now - visit.last < VISIT_GAP ? visit.id : now;

        return write('visit', {id: id, last: now}) ? id : null;
    }

    function mayShow(popup, visit) {
        var data = popup.dataset;
        var isDesktop = window.matchMedia('(min-width: 768px)').matches;
        var shown;

        if (data.end && Date.now() >= Number(data.end) * 1000) {
            return false;
        }
        if ((data.device === 'desktop' && !isDesktop) || (data.device === 'mobile' && isDesktop)) {
            return false;
        }
        if (data.frequency === 'always') {
            return true;
        }

        if (visit === null) {
            // Without a memory it would open again on every page.
            return false;
        }

        shown = read(data.rdPopup);
        if (!shown) {
            return true;
        }
        if (data.frequency === 'visit') {
            return shown.visit !== visit;
        }
        return data.frequency === 'days' && Date.now() - shown.at >= Number(data.days) * DAY;
    }

    /** Another window is open, or the visitor is typing. */
    function isBusy() {
        var active = document.activeElement;

        return Boolean(document.querySelector('dialog[open], body._has-modal'))
            || Boolean(active && active.matches('input, textarea, select, [contenteditable="true"]'));
    }

    function open(popup, visit) {
        var root = document.documentElement;
        var overflow = root.style.overflow;
        var pressedOutside = false;

        if (isBusy()) {
            window.setTimeout(open, RETRY, popup, visit);
            return;
        }

        popup.addEventListener('mousedown', function (event) {
            pressedOutside = event.target === popup;
        });
        popup.addEventListener('click', function (event) {
            var link = event.target.closest('a[href^="#"]');

            if (event.target.closest('[data-rd-popup-close]') || link
                || (event.target === popup && pressedOutside)) {
                popup.close();
            }
        });
        popup.addEventListener('close', function () {
            root.style.overflow = overflow;
        });

        root.style.overflow = 'hidden';
        popup.showModal();
        write(popup.dataset.rdPopup, {at: Date.now(), visit: visit});
    }

    /** Calls back once, when the visitor has scrolled far enough. */
    function onScrolled(percent, callback) {
        function check() {
            var room = document.documentElement.scrollHeight - window.innerHeight;

            if (room <= 0 || window.scrollY / room * 100 >= percent - 0.5) {
                window.removeEventListener('scroll', check);
                callback();
            }
        }

        window.addEventListener('scroll', check, {passive: true});
        check();
    }

    /**
     * Calls back once, when the mouse leaves through the top of the window. A
     * touch screen has no mouse, so there it is a scroll back up after reading.
     */
    function onLeaving(callback) {
        var lowest = 0;

        function mouse(event) {
            if (!event.relatedTarget && event.clientY <= 0) {
                document.removeEventListener('mouseout', mouse);
                callback();
            }
        }

        function touch() {
            lowest = Math.max(lowest, window.scrollY);
            if (lowest > window.innerHeight && lowest - window.scrollY > window.innerHeight / 2) {
                window.removeEventListener('scroll', touch);
                callback();
            }
        }

        if (window.matchMedia('(hover: none)').matches) {
            window.addEventListener('scroll', touch, {passive: true});
        } else {
            document.addEventListener('mouseout', mouse);
        }
    }

    function start() {
        var visit = currentVisit();
        var popup = Array.prototype.find.call(
            document.querySelectorAll('dialog[data-rd-popup]'),
            function (candidate) {
                return typeof candidate.showModal === 'function' && mayShow(candidate, visit);
            }
        );
        var show;

        if (!popup) {
            return;
        }
        show = open.bind(null, popup, visit);

        switch (popup.dataset.trigger) {
            case 'delay':
                window.setTimeout(show, Number(popup.dataset.delay) * 1000);
                break;
            case 'scroll':
                onScrolled(Number(popup.dataset.scroll), show);
                break;
            case 'exit':
                onLeaving(show);
                break;
            default:
                show();
        }
    }

    // A browser can load a page ahead of the click. Nobody is looking at it yet.
    if (document.prerendering) {
        document.addEventListener('prerenderingchange', start, {once: true});
    } else {
        start();
    }
}());
