(() => {
    const grid = document.querySelector('[data-search-live-url]');
    if (!grid) return;
    let pending = false;
    let lastHtml = null;

    function busy() {
        return document.hidden || !!document.querySelector('.modal.show')
            || grid.contains(document.activeElement) || grid.matches(':hover');
    }

    async function refresh() {
        if (pending || busy()) return;
        pending = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const url = new URL(grid.dataset.searchLiveUrl, window.location.origin);
            url.searchParams.set('keyword', grid.dataset.searchKeyword);
            url.searchParams.set('page', grid.dataset.searchPage);
            const response = await fetch(url, { cache: 'no-store', signal: controller.signal });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('text/html')) return;
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-search-live-url]');
            if (!next || busy()) return;
            const html = next.innerHTML;
            if (html === lastHtml) return;
            grid.innerHTML = html;
            lastHtml = html;
        } catch (_) {
            // Keep the current results and retry when the connection returns.
        } finally {
            clearTimeout(timeout);
            pending = false;
        }
    }
    window.setInterval(refresh, 5000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
