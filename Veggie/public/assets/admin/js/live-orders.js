/* Keep order status in sync without replacing the page or editor contents. */
$(function () {
    const table = document.querySelector('[data-orders-fragment-url]');
    const detail = document.querySelector('[data-live-order-id]');
    const root = table || detail;
    if (!root) return;

    const endpoint = new URL(root.dataset.liveOrdersUrl, window.location.origin);
    if (detail) endpoint.searchParams.set('order_id', detail.dataset.liveOrderId);
    let checking = false;
    const orderLabels = {
        pending: ['Chờ xử lý', 'warning'], processing: ['Đang xử lý', 'info'],
        completed: ['Hoàn thành', 'success'], cancelled: ['Đã hủy', 'danger'], canceled: ['Đã hủy', 'danger']
    };
    const previous = new Map();

    function orderLabel(status) {
        return orderLabels[status] || ['Không xác định', 'secondary'];
    }

    function paymentLabel(order) {
        if (order.refund_status === 'completed') return ['Đã hoàn tiền', 'success'];
        if (['failed', 'unknown'].includes(order.refund_status)) return ['Cần kiểm tra hoàn tiền', 'danger'];
        if (order.refund_status) return ['Đang hoàn tiền', 'warning'];
        if (['cancelled', 'canceled'].includes(order.status) && order.payment_status !== 'completed') return ['Không cần thanh toán', 'secondary'];
        return order.payment_status === 'completed' ? ['Đã thanh toán', 'success'] : ['Chờ thanh toán', 'warning'];
    }

    function badge(label) {
        return '<span class="custom-badge badge badge-' + label[1] + '">' + label[0] + '</span>';
    }

    function allRows(api) {
        return api ? api.rows().nodes().toArray() : Array.from(table.querySelectorAll('tbody tr[data-order-id]'));
    }

    async function addNewRows(api, newIds) {
        if (!newIds.length) return;
        const url = new URL(table.dataset.ordersFragmentUrl, window.location.origin);
        newIds = newIds.slice(0, 100);
        newIds.forEach(id => url.searchParams.append('ids[]', id));
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
        if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) return;
        const payload = await response.json();
        if (typeof payload.content !== 'string') return;
        if ($.active || document.querySelector('.modal.show, .dropdown-menu.show')) return;
        const parsed = new DOMParser().parseFromString(payload.content, 'text/html');
        for (const id of newIds) {
            const row = parsed.querySelector('tr[data-order-id="' + id + '"]');
            if (!row) continue;
            const imported = document.importNode(row, true);
            if (api) api.row.add(imported); else table.tBodies[0].appendChild(imported);
            for (const prefix of ['addressShippingModal-', 'orderItemsModal-']) {
                const modal = parsed.getElementById(prefix + id);
                if (modal && !document.getElementById(prefix + id)) {
                    document.getElementById('live-order-modals').appendChild(document.importNode(modal, true));
                }
            }
        }
    }

    async function updateList(orders) {
        const api = $.fn.DataTable && $.fn.DataTable.isDataTable(table) ? $(table).DataTable() : null;
        const rows = new Map(allRows(api).map(row => [String(row.dataset.orderId), row]));
        const newIds = orders.map(order => String(order.id)).filter(id => /^\d+$/.test(id) && !rows.has(id));
        await addNewRows(api, newIds);
        if ($.active || document.querySelector('.modal.show, .dropdown-menu.show')) return;
        let changed = newIds.length > 0;
        const latestRows = new Map(allRows(api).map(row => [String(row.dataset.orderId), row]));
        for (const order of orders) {
            const id = String(order.id);
            const row = latestRows.get(id);
            if (!row) continue;
            const version = JSON.stringify([order.status, order.payment_status, order.refund_status]);
            if (previous.get(id) === version) continue;
            previous.set(id, version);
            const statusHtml = badge(orderLabel(order.status));
            const paymentHtml = badge(paymentLabel(order));
            if (api) {
                api.cell(row, 4).data(statusHtml);
                api.cell(row, 5).data(paymentHtml);
            } else {
                row.querySelector('.status-order').innerHTML = statusHtml;
                row.querySelector('.status-payment').innerHTML = paymentHtml;
            }
            $(row).find('.confirm-order').toggle(order.status === 'pending');
            changed = true;
        }
        if (api && changed) api.draw(false);
    }

    function updateDetail(order) {
        const label = root.querySelector('[data-live-order-status]');
        if (label) label.textContent = orderLabel(order.status)[0];
        const cancelled = ['cancelled', 'canceled'].includes(order.status);
        root.querySelectorAll('[data-live-active-order]').forEach(el => { el.hidden = cancelled; });
        const cancelledLabel = root.querySelector('[data-live-cancelled]');
        if (cancelledLabel) cancelledLabel.hidden = !cancelled;
        const cancelButton = root.querySelector('.cancel-order');
        if (cancelButton) {
            cancelButton.hidden = !['pending', 'processing'].includes(order.status);
            $(cancelButton).attr('data-processing', order.status === 'processing' ? '1' : '0').data('processing', order.status === 'processing' ? 1 : 0);
        }
        const cashStatus = root.querySelector('[data-live-cash-status]');
        if (cashStatus) cashStatus.textContent = order.payment_status === 'completed' ? 'Đã xác nhận thu' : 'Chưa xác nhận thu';
        const cashForm = root.querySelector('[data-live-cash-form]');
        if (cashForm) cashForm.hidden = !(order.status === 'completed' && order.payment_status === 'pending');
        const refund = root.querySelector('[data-live-refund]');
        if (refund) {
            refund.hidden = !order.refund_status;
            const labels = { completed: 'Đã hoàn tiền', failed: 'Hoàn tiền thất bại, cần kiểm tra', unknown: 'Chưa xác định kết quả, cần đối soát với PayPal' };
            refund.querySelector('[data-live-refund-status]').textContent = labels[order.refund_status] || 'Đang xử lý hoàn tiền';
            const refundId = refund.querySelector('[data-live-refund-id]');
            refundId.hidden = !order.refund_id;
            refundId.textContent = 'Mã hoàn tiền: ' + (order.refund_id || '');
            refund.querySelector('[data-live-refund-retry]').hidden = !order.refund_status || order.refund_status === 'completed';
        }
    }

    async function poll() {
        if (checking || window.adminLivePolling || document.hidden || $.active || (table && document.querySelector('.modal.show, .dropdown-menu.show'))) return;
        checking = true;
        window.adminLivePolling = true;
        try {
            const response = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const payload = await response.json();
            if (!Array.isArray(payload.orders)) return;
            if (table) await updateList(payload.orders);
            if (detail) {
                const order = payload.orders.find(item => String(item.id) === detail.dataset.liveOrderId);
                if (order) updateDetail(order);
            }
        } catch (_) {
            // Keep the existing screen intact; the next poll retries.
        } finally {
            checking = false;
            window.adminLivePolling = false;
        }
    }

    window.setInterval(poll, 5000);
    window.addEventListener('admin-order-state-changed', poll);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    poll();
});
