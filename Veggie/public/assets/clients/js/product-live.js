document.addEventListener('DOMContentLoaded', function () {
    const endpoint = document.body.dataset.productLiveUrl;
    if (!endpoint) return;
    let inFlight = false;

    function render(product, root) {
        const available = product && product.available === true;
        if (product && typeof product.name === 'string') {
            root.querySelectorAll('[data-live-name]').forEach(function (name) { name.textContent = product.name; });
            root.querySelectorAll('img[alt]').forEach(function (image) { image.alt = product.name; });
            root.querySelectorAll('.cart-plus-minus-box').forEach(function (input) {
                input.dataset.name = product.name;
                if (window.jQuery) window.jQuery(input).data('name', product.name);
            });
        }
        root.querySelectorAll('[data-live-price]').forEach(function (price) {
            if (!product) return;
            const oldPrice = Number(price.textContent.replace(/[^0-9]/g, ''));
            const newPrice = Math.round(Number(product.price));
            const notice = document.querySelector('[data-live-price-notice]');
            if (notice && oldPrice !== newPrice) notice.hidden = false;
            price.textContent = new Intl.NumberFormat('vi-VN').format(newPrice) + ' VNĐ';
        });
        root.querySelectorAll('[data-live-stock]').forEach(function (label) {
            label.textContent = product ? (available ? 'Còn ' + product.stock : 'Hết hàng') : 'Sản phẩm không còn kinh doanh';
        });
        root.querySelectorAll('.product-img').forEach(function (image) {
            image.classList.toggle('product-out-of-stock', !available);
        });
        root.querySelectorAll('.add-to-cart-btn').forEach(function (button) {
            button.classList.toggle('product-add-disabled', !available);
            button.setAttribute('aria-disabled', String(!available));
        });
        root.querySelectorAll('.cart-plus-minus-box').forEach(function (input) {
            const stock = available ? product.stock : 0;
            input.dataset.max = String(stock);
            if (window.jQuery) window.jQuery(input).data('max', stock);
        });
    }

    async function refresh() {
        if (inFlight || document.hidden) return;
        const ids = [...new Set(Array.from(document.querySelectorAll('[data-live-product]'))
            .map(element => element.dataset.liveProduct).filter(id => /^\d+$/.test(id)))];
        if (!ids.length) return;
        inFlight = true;
        try {
            for (let offset = 0; offset < ids.length; offset += 100) {
                const group = ids.slice(offset, offset + 100);
                const url = new URL(endpoint, location.origin);
                group.forEach(id => url.searchParams.append('ids[]', id));
                const controller = new AbortController();
                const timeout = setTimeout(() => controller.abort(), 8000);
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal });
                    if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) continue;
                    const data = await response.json();
                    if (!Array.isArray(data.products)) continue;
                    const products = new Map(data.products.map(product => [String(product.id), product]));
                    document.querySelectorAll('[data-live-product]').forEach(function (root) {
                        if (group.includes(root.dataset.liveProduct)) render(products.get(root.dataset.liveProduct), root);
                    });
                } finally {
                    clearTimeout(timeout);
                }
            }
        } catch (error) {
            // Preserve the displayed values and retry on the next poll.
        } finally {
            inFlight = false;
        }
    }

    document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
    setInterval(refresh, 5000);
    refresh();
});
