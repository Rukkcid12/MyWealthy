const overlay = document.getElementById('mwLoadingOverlay');

if (overlay) {
    const activities = new Map();
    let overlayVisible = false;
    let slowTimer;

    function showOverlay() {
        if (overlayVisible) return;

        overlayVisible = true;
        overlay.classList.add('is-active');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('mw-loading-active');
        slowTimer = window.setTimeout(() => {
            overlay.dataset.slow = 'true';
            overlay.querySelector('.mw-loading-overlay__slow')?.setAttribute('aria-hidden', 'false');
        }, 1400);
    }

    function hideOverlay() {
        if (!overlayVisible) return;

        overlayVisible = false;
        window.clearTimeout(slowTimer);
        overlay.classList.remove('is-active');
        overlay.setAttribute('aria-hidden', 'true');
        overlay.dataset.slow = 'false';
        overlay.querySelector('.mw-loading-overlay__slow')?.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('mw-loading-active');
    }

    function beginActivity(key, delay = 0) {
        if (activities.has(key)) return;

        const activity = {
            timer: window.setTimeout(() => {
                activity.visible = true;
                showOverlay();
            }, delay),
            visible: false,
        };
        activities.set(key, activity);
    }

    function endActivity(key) {
        const activity = activities.get(key);
        if (!activity) return;

        window.clearTimeout(activity.timer);
        activities.delete(key);
        if (![...activities.values()].some(item => item.visible)) hideOverlay();
    }

    function clearActivities() {
        activities.forEach(activity => window.clearTimeout(activity.timer));
        activities.clear();
        hideOverlay();
    }

    const initialLoad = Symbol('initial-load');
    if (document.readyState !== 'complete') {
        beginActivity(initialLoad);
        window.addEventListener('load', () => endActivity(initialLoad), { once: true });
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey ||
            event.shiftKey || event.altKey) return;

        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') ||
            (link.target && link.target !== '_self')) return;

        const destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin) return;
        if (destination.pathname === window.location.pathname &&
            destination.search === window.location.search) return;

        const navigation = Symbol('navigation');
        beginActivity(navigation);
        queueMicrotask(() => {
            if (event.defaultPrevented) endActivity(navigation);
        });
    }, true);

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || (form.target && form.target !== '_self')) return;

        const submission = Symbol('form-submission');
        beginActivity(submission);
        queueMicrotask(() => {
            if (event.defaultPrevented) endActivity(submission);
        });
    }, true);

    if (typeof window.fetch === 'function') {
        const originalFetch = window.fetch.bind(window);
        window.fetch = (...args) => {
            const request = Symbol('fetch');
            beginActivity(request, 180);
            return originalFetch(...args).finally(() => endActivity(request));
        };
    }

    const originalXhrSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.send = function (...args) {
        const request = Symbol('xhr');
        beginActivity(request, 180);
        this.addEventListener('loadend', () => endActivity(request), { once: true });

        try {
            return originalXhrSend.apply(this, args);
        } catch (error) {
            endActivity(request);
            throw error;
        }
    };

    window.MyWealthyLoading = {
        show() {
            const activity = Symbol('manual');
            beginActivity(activity);
            return activity;
        },
        hide(activity) {
            endActivity(activity);
        },
    };

    window.addEventListener('pageshow', event => {
        if (event.persisted) clearActivities();
    });
}
