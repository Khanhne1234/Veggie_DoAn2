document.addEventListener('DOMContentLoaded', function () {
    const pane = document.getElementById('liton_tab_orders');
    if (!pane || !pane.dataset.ordersStatusUrl) return;

    const labels = {
        pending: ['Đang chờ xử lý', 'bg-warning'],
        processing: ['Đang xử lý', 'bg-info'],
        completed: ['Hoàn thành', 'bg-success'],
        cancelled: ['Đã hủy', 'bg-danger'],
        canceled: ['Đã hủy', 'bg-danger']
    };
    let pending = false;

    function addOrderRow(order) {
        const tableBody = pane.querySelector('[data-account-orders]');
        if (!tableBody || !Number.isSafeInteger(order.id) || order.id < 1
            || typeof order.date !== 'string' || typeof order.total !== 'string'
            || typeof order.detail_url !== 'string') return;
        let url;
        try {
            url = new URL(order.detail_url, window.location.origin);
        } catch (_) {
            return;
        }
        if (url.origin !== window.location.origin) return;

        const row = document.createElement('tr');
        row.dataset.orderRowId = String(order.id);
        const number = document.createElement('td');
        number.textContent = '#' + order.id;
        const date = document.createElement('td');
        date.textContent = order.date;
        const status = document.createElement('td');
        status.dataset.orderStatusId = String(order.id);
        const badge = document.createElement('span');
        badge.className = 'badge bg-secondary';
        badge.textContent = 'Không xác định';
        status.appendChild(badge);
        const total = document.createElement('td');
        total.textContent = order.total;
        const action = document.createElement('td');
        const link = document.createElement('a');
        link.href = url.href;
        link.className = 'btn btn-sm btn-primary';
        link.textContent = 'Xem chi tiết';
        action.appendChild(link);
        row.append(number, date, status, total, action);
        tableBody.prepend(row);
    }

    async function updateOrderStatuses() {
        if (pending || document.hidden) return;
        pending = true;
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(pane.dataset.ordersStatusUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal
            });
            if (!response.ok || response.redirected) return;
            const data = await response.json();
            if (!Array.isArray(data.orders)) return;
            const tableBody = pane.querySelector('[data-account-orders]');
            const known = new Set(Array.from(pane.querySelectorAll('[data-order-row-id]'),
                row => row.dataset.orderRowId));
            const scrollContainer = tableBody?.closest('.table-responsive');
            const scrollTop = scrollContainer?.scrollTop || 0;
            const scrollHeight = scrollContainer?.scrollHeight || 0;
            // The response is newest first; prepend in reverse to retain that order.
            data.orders.slice().reverse().forEach(order => {
                if (!known.has(String(order.id))) {
                    addOrderRow(order);
                    known.add(String(order.id));
                }
            });
            if (scrollContainer && scrollTop > 0) {
                scrollContainer.scrollTop = scrollTop + scrollContainer.scrollHeight - scrollHeight;
            }
            const statuses = new Map(data.orders.map(order => [String(order.id), order.status]));
            pane.querySelectorAll('[data-order-status-id]').forEach(cell => {
                const item = labels[statuses.get(cell.dataset.orderStatusId)];
                if (!item) return;
                const badge = cell.querySelector('.badge');
                if (!badge) return;
                badge.textContent = item[0];
                badge.className = 'badge ' + item[1];
            });
        } catch (_) {
            // A later poll will retry; never change the displayed status on error.
        } finally {
            window.clearTimeout(timeout);
            pending = false;
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) updateOrderStatuses();
    });
    document.querySelector('a[href="#liton_tab_orders"]')?.addEventListener('click', updateOrderStatuses);
    updateOrderStatuses();
    window.setInterval(updateOrderStatuses, 5000);
});
