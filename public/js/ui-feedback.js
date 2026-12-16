// Every click gets a visible reaction, so nothing on the site ever feels frozen:
// - a submit button greys out and shows "Please wait…" with a spinner, and can't be double-clicked;
// - following a link shows a thin progress bar at the top of the page, and if the page is slow,
//   a small "Loading…" pill that says what is happening (updating results, opening payment, …);
// - filters and page numbers fade the current results while the new ones load;
// - background requests started by a click (chat send, save, like) show the bar and mark the button;
// - images shimmer until they arrive.
// Forms whose own script cancels the submit (AJAX forms, validation) are left alone.
(function () {
    var root = document.documentElement;
    var lastClicked = null;
    var lastGesture = 0;
    var slowTimer = null;
    var giveUpTimer = null;
    var pill = null;

    function showPill(text) {
        if (!pill) {
            pill = document.createElement('div');
            pill.className = 'sk-loader-pill';
            pill.setAttribute('role', 'status');
            pill.setAttribute('aria-live', 'polite');
            document.body.appendChild(pill);
        }
        pill.innerHTML = '<span class="sk-spinner" aria-hidden="true"></span>' + text;
        root.classList.add('sk-slow');
    }

    // url: where we are going; method: GET or POST. Picks a message that matches the action.
    function startNavigation(url, method) {
        var target;
        try { target = new URL(url, window.location.href); } catch (err) { target = null; }
        var external = target && target.origin !== window.location.origin;
        var samePage = target && !external && target.pathname === window.location.pathname;
        var text = 'Loading…';
        // Fee checkouts: /platform-fees/checkout, /get-verified/pay, /boost/create/pay, /boost/extend/{id}, /pass, /{product}/purchase.
        if (method === 'POST' && target && /(checkout|\/pay|\/purchase|\/pass|\/extend\/\d+)$/.test(target.pathname)) text = 'Opening secure payment…';
        else if (method === 'POST') text = 'Working on it…';
        else if (samePage) text = 'Updating results…';

        root.classList.add('sk-navigating');
        if (samePage && method === 'GET') root.classList.add('sk-refreshing');
        clearTimeout(slowTimer);
        clearTimeout(giveUpTimer);
        slowTimer = setTimeout(function () { showPill(text); }, method === 'POST' ? 400 : 900);
        // A link that turns out to be a file download never leaves the page: don't spin forever.
        giveUpTimer = setTimeout(resetNavigation, 20000);
    }

    function resetNavigation() {
        clearTimeout(slowTimer);
        root.classList.remove('sk-navigating', 'sk-refreshing', 'sk-slow');
    }

    function markBusy(button) {
        if (!button || button.dataset.busy) return;
        button.dataset.busy = '1';
        button.dataset.label = button.tagName === 'INPUT' ? button.value : button.innerHTML;
        button.classList.add('sk-busy');
        button.setAttribute('aria-busy', 'true');
        if (button.tagName === 'INPUT') button.value = 'Please wait…';
        else button.innerHTML = '<span class="sk-spinner" aria-hidden="true"></span> Please wait…';
        button.disabled = true;
    }

    ['pointerdown', 'keydown'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            if (type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
            lastGesture = Date.now();
        }, true);
    });

    document.addEventListener('click', function (e) {
        var button = e.target.closest && e.target.closest('button, input[type=submit]');
        if (button && button.form && (button.type === 'submit' || button.tagName === 'INPUT')) lastClicked = button;

        var link = e.target.closest && e.target.closest('a[href]');
        if (!link) return;
        // Run after the page's own click handlers, so links they take over are left alone.
        setTimeout(function () {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var href = link.getAttribute('href') || '';
            if (link.target === '_blank' || link.hasAttribute('download') || href.charAt(0) === '#' || /^(mailto|tel|javascript|whatsapp|sms):/i.test(href)) return;
            if (link.origin !== window.location.origin) return;
            if (link.pathname === window.location.pathname && link.search === window.location.search && link.hash) return;
            startNavigation(link.href, 'GET');
        }, 0);
    });

    function formSubmitted(form, submitter) {
        if (form.hasAttribute('data-no-busy') || form.target === '_blank') return;
        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        startNavigation(form.action || window.location.href, method === 'GET' ? 'GET' : 'POST');
        markBusy(submitter || (lastClicked && lastClicked.form === form ? lastClicked
            : form.querySelector('button[type=submit], button:not([type]), input[type=submit]')));
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        var submitter = e.submitter;
        // Let the page's own scripts decide first; only react once the submit really goes ahead.
        setTimeout(function () {
            if (!e.defaultPrevented) formSubmitted(form, submitter);
        }, 0);
    });

    // form.submit() (e.g. a filter <select onchange="this.form.submit()">) fires no submit event.
    var nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        // A select or checkbox that submits its form has no button to mark busy.
        try { formSubmitted(this, this.contains(document.activeElement) && document.activeElement.type === 'submit' ? document.activeElement : null); } catch (err) {}
        return nativeSubmit.apply(this, arguments);
    };

    // Background requests: only those started by the visitor (within 1.5 s of a click or key),
    // so chat and notification polling never flash the loader.
    var pending = 0;
    var fetchTimer = null;
    var pendingButton = null;
    function requestStarted() {
        if (Date.now() - lastGesture > 1500) return null;
        pending++;
        if (pending === 1) {
            var active = document.activeElement;
            pendingButton = active && active.closest ? active.closest('button, [role=button], a') : null;
            fetchTimer = setTimeout(function () {
                root.classList.add('sk-fetching');
                if (pendingButton) pendingButton.classList.add('sk-pending');
            }, 200);
        }
        var done = false;
        return function () {
            if (done) return;
            done = true;
            pending = Math.max(0, pending - 1);
            if (pending === 0) {
                clearTimeout(fetchTimer);
                root.classList.remove('sk-fetching');
                if (pendingButton) pendingButton.classList.remove('sk-pending');
                pendingButton = null;
            }
        };
    }
    // A page left open a while (or restored with Back) holds an expired security token, and its
    // form gets "419 Page expired". Fetch a fresh token, put it in the page, and retry once,
    // so members never see "CSRF token mismatch".
    function refreshToken(fetcher) {
        return fetcher('/csrf-token', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', data.token);
                document.querySelectorAll('input[name="_token"]').forEach(function (input) { input.value = data.token; });
                return data.token;
            });
    }
    if (window.fetch) {
        var nativeFetch = window.fetch;
        window.fetch = function (input, init) {
            var finish = requestStarted();
            var request = nativeFetch.apply(this, arguments).then(function (response) {
                if (response.status !== 419 || (init && init.skRetried) || typeof input !== 'string') return response;
                return refreshToken(nativeFetch).then(function (token) {
                    var retry = Object.assign({}, init || {}, { skRetried: true });
                    var headers = new Headers(retry.headers || {});
                    if (headers.has('X-CSRF-TOKEN')) headers.set('X-CSRF-TOKEN', token);
                    retry.headers = headers;
                    if (typeof FormData !== 'undefined' && retry.body instanceof FormData && retry.body.has('_token')) retry.body.set('_token', token);
                    return nativeFetch(input, retry);
                }, function () { return response; });
            });
            if (finish) request.then(finish, finish);
            return request;
        };
    }
    var nativeSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.send = function () {
        var finish = requestStarted();
        if (finish) this.addEventListener('loadend', finish);
        return nativeSend.apply(this, arguments);
    };

    // Images shimmer until they load (or fail), then show normally.
    function watchImage(img) {
        if (img.complete || img.classList.contains('no-skeleton')) return;
        img.classList.add('sk-img-wait');
        var clear = function () { img.classList.remove('sk-img-wait'); };
        img.addEventListener('load', clear, { once: true });
        img.addEventListener('error', clear, { once: true });
    }
    function watchImages() { document.querySelectorAll('img').forEach(watchImage); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watchImages); else watchImages();

    // Coming back with the browser's Back button shows the page as it was left: reset everything.
    window.addEventListener('pageshow', function (event) {
        // Restored from the Back/Forward cache: its token may be stale (e.g. after logging out).
        if (event.persisted && window.fetch && document.querySelector('input[name="_token"], meta[name="csrf-token"]')) {
            refreshToken(nativeFetch || window.fetch).catch(function () {});
        }
        clearTimeout(giveUpTimer);
        resetNavigation();
        root.classList.remove('sk-fetching');
        document.querySelectorAll('[data-busy]').forEach(function (button) {
            if (button.tagName === 'INPUT') button.value = button.dataset.label; else button.innerHTML = button.dataset.label;
            button.disabled = false;
            button.classList.remove('sk-busy');
            button.removeAttribute('aria-busy');
            delete button.dataset.busy;
        });
    });
})();
