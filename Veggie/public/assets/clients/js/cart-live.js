document.addEventListener('DOMContentLoaded', function () {
    const mutationPaths = new Set(['/cart/add', '/cart/remove', '/cart/update', '/cart/remove-cart']);
    const broadcastKey = 'veggie.cart.changed';
    let inFlight = null;
    let mutationCount = 0;
    let revision = 0;
    let lastInteraction = 0;
    let retryTimer = null;

    function isCartMutation(settings) {
        if ((settings.type || 'GET').toUpperCase() !== 'POST') return false;
        try {
            return mutationPaths.has(new URL(settings.url, window.location.href).pathname);
        } catch (_) {
            return false;
        }
    }

    function interactivelyBusy(element) {
        const active = document.activeElement;
        const editing = active && element?.contains(active)
            && active.matches('input:not([readonly]):not([disabled]), textarea:not([readonly]):not([disabled]), select:not([disabled]), [contenteditable="true"]');
        return !!element && (editing || Date.now() - lastInteraction < 1200);
    }

    function scheduleRefresh(delay) {
        window.clearTimeout(retryTimer);
        retryTimer = window.setTimeout(refreshCart, delay);
    }

    function applyCart(data) {
        let deferred = false;
        const page = document.getElementById('cart-page-content');
        if (page && typeof data.cart_html === 'string') {
            const template = document.createElement('template');
            template.innerHTML = data.cart_html.trim();
            const next = template.content.firstElementChild;
            if (next && page.outerHTML !== next.outerHTML) {
                if (interactivelyBusy(page)) deferred = true;
                else page.replaceWith(next);
            }
        }
        const mini = document.querySelector('#ltn__utilize-cart-menu .ltn__utilize-menu-inner');
        if (mini && typeof data.mini_cart_html === 'string') {
            const container = document.createElement('div');
            container.innerHTML = data.mini_cart_html;
            if (mini.innerHTML !== container.innerHTML) {
                if (interactivelyBusy(mini)) deferred = true;
                else {
                    const scrollTop = mini.querySelector('.mini-cart-product-area')?.scrollTop || 0;
                    mini.innerHTML = data.mini_cart_html;
                    const productArea = mini.querySelector('.mini-cart-product-area');
                    if (productArea) productArea.scrollTop = scrollTop;
                }
            }
        }
        const count = document.getElementById('cart_count');
        if (count && Number.isInteger(data.cart_count)) count.textContent = String(data.cart_count);
        if (deferred) scheduleRefresh(1500);
    }

    async function refreshCart() {
        if (document.hidden || mutationCount || inFlight) return;
        const controller = new AbortController();
        inFlight = controller;
        const startRevision = revision;
        const timeout = window.setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch('/mini-cart', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin', cache: 'no-store', signal: controller.signal
            });
            if (!response.ok || response.redirected) return;
            const data = await response.json();
            if (startRevision === revision && mutationCount === 0 && data.status === true) {
                applyCart(data);
                window.dispatchEvent(new CustomEvent('cart:live-update', { detail: data }));
            }
        } catch (_) {
            // Network or session errors leave the current cart intact; retry later.
        } finally {
            window.clearTimeout(timeout);
            if (inFlight === controller) inFlight = null;
        }
    }

    document.addEventListener('pointerdown', function (event) {
        if (event.target.closest('#cart-page-content, #ltn__utilize-cart-menu')) lastInteraction = Date.now();
    });
    document.addEventListener('focusout', function (event) {
        if (event.target.closest('#cart-page-content, #ltn__utilize-cart-menu')) scheduleRefresh(150);
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) scheduleRefresh(0);
    });
    window.addEventListener('cart-refresh-requested', function () { scheduleRefresh(0); });
    window.addEventListener('storage', function (event) {
        if (event.key !== broadcastKey) return;
        revision += 1;
        if (inFlight) inFlight.abort();
        scheduleRefresh(0);
    });
    if (window.jQuery) {
        window.jQuery(document).ajaxSend(function (_event, _xhr, settings) {
            if (!isCartMutation(settings)) return;
            mutationCount += 1;
            revision += 1;
            if (inFlight) inFlight.abort();
        }).ajaxComplete(function (_event, _xhr, settings) {
            if (!isCartMutation(settings)) return;
            mutationCount = Math.max(0, mutationCount - 1);
            revision += 1;
            try { localStorage.setItem(broadcastKey, Date.now() + '-' + Math.random()); } catch (_) { /* polling still works */ }
            if (!mutationCount) scheduleRefresh(0);
        });
    }
    refreshCart();
    window.setInterval(refreshCart, 5000);
});
