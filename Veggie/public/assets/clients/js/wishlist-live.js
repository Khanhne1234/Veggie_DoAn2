document.addEventListener('DOMContentLoaded', function () {
    const root = document.querySelector('[data-wishlist-live-url]');
    if (!root) return;
    const rows = root.querySelector('[data-wishlist-rows]');
    let inFlight = false;
    let stopped = false;
    let mutationEpoch = 0;
    let activeMutations = 0;

    function isWishlistMutation(settings) {
        const url = new URL(settings.url, location.origin);
        return url.origin === location.origin && ['POST', 'PUT', 'DELETE'].includes((settings.type || 'GET').toUpperCase())
            && ['/wishlist/add', '/wishlist/remove'].includes(url.pathname);
    }
    if (window.jQuery) {
        window.jQuery(document).ajaxSend(function (event, xhr, settings) {
            if (isWishlistMutation(settings)) { activeMutations++; mutationEpoch++; }
        }).ajaxComplete(function (event, xhr, settings) {
            if (isWishlistMutation(settings)) { activeMutations = Math.max(0, activeMutations - 1); mutationEpoch++; }
        });
    }

    function makeRow(item) {
        const row = document.createElement('tr');
        row.dataset.wishlistProduct = String(item.id);
        row.style.verticalAlign = 'middle';
        const remove = document.createElement('td');
        remove.className = 'wishlist-product-remove';
        remove.dataset.id = String(item.id);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ltn__utilize-closecla';
        button.setAttribute('aria-label', 'Xóa khỏi danh sách yêu thích');
        button.textContent = '×';
        remove.append(button);
        const imageCell = document.createElement('td');
        imageCell.className = 'cart-product-image';
        const imageLink = document.createElement('a');
        imageLink.append(document.createElement('img'));
        imageCell.append(imageLink);
        const nameCell = document.createElement('td');
        nameCell.className = 'cart-product-info';
        const heading = document.createElement('h4');
        heading.append(document.createElement('a'));
        nameCell.append(heading);
        const price = document.createElement('td');
        price.className = 'cart-product-price';
        price.dataset.wishlistPrice = '';
        const stock = document.createElement('td');
        stock.className = 'cart-product-stock';
        stock.dataset.wishlistStock = '';
        const action = document.createElement('td');
        const link = document.createElement('a');
        link.className = 'submit-button-1';
        link.title = 'Xem sản phẩm';
        link.textContent = 'Xem sản phẩm';
        action.append(link);
        row.append(remove, imageCell, nameCell, price, stock, action);
        return row;
    }

    function render(items) {
        const existing = new Map(Array.from(rows.querySelectorAll('[data-wishlist-product]'))
            .map(row => [row.dataset.wishlistProduct, row]));
        const seen = new Set();
        items.forEach(function (item) {
            const id = String(item.id);
            seen.add(id);
            let row = existing.get(id);
            if (!row) { row = makeRow(item); rows.append(row); }
            row.querySelectorAll('a').forEach(link => { link.href = item.url; });
            const image = row.querySelector('img');
            if (image.getAttribute('src') !== item.image) image.src = item.image;
            image.alt = item.name;
            row.querySelector('.cart-product-info a').textContent = item.name;
            row.querySelector('[data-wishlist-price]').textContent = new Intl.NumberFormat('vi-VN').format(Math.round(Number(item.price))) + ' VNĐ';
            row.querySelector('[data-wishlist-stock]').textContent = item.available ? 'Còn ' + item.stock : 'Hết hàng';
        });
        existing.forEach(function (row, id) { if (!seen.has(id)) row.remove(); });
        rows.querySelectorAll('[data-wishlist-empty]').forEach(row => row.remove());
        // The server-rendered empty placeholder has no product ID.
        Array.from(rows.children).filter(row => !row.hasAttribute('data-wishlist-product')).forEach(row => row.remove());
        if (!items.length) {
            const row = document.createElement('tr');
            row.dataset.wishlistEmpty = '';
            const cell = document.createElement('td');
            cell.colSpan = 6;
            cell.className = 'text-center';
            cell.textContent = 'Danh sách yêu thích của bạn đang trống';
            row.append(cell);
            rows.append(row);
        }
    }

    async function refresh() {
        if (stopped || inFlight || activeMutations || document.hidden) return;
        inFlight = true;
        const epoch = mutationEpoch;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(root.dataset.wishlistLiveUrl, {
                headers: { Accept: 'application/json' }, credentials: 'same-origin',
                cache: 'no-store', signal: controller.signal,
            });
            if (response.redirected || [401, 403, 404, 419].includes(response.status)) { stopped = true; return; }
            if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const data = await response.json();
            if (!activeMutations && epoch === mutationEpoch && Array.isArray(data.items)) render(data.items);
        } catch (error) {
            // Keep the current list until the connection recovers.
        } finally {
            clearTimeout(timeout);
            inFlight = false;
        }
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
    setInterval(refresh, 5000);
    refresh();
});
