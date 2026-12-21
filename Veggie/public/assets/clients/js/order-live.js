document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('[data-order-status-url]');
    if (!page) return;

    const statusValue = page.querySelector('[data-order-status]');
    const cancel = page.querySelector('[data-order-cancel]');
    const received = page.querySelector('[data-order-received]');
    const review = page.querySelector('[data-order-review]');
    const refund = page.querySelector('[data-refund-status]');
    const states = {
        pending: ['Đang chờ xử lý', 'bg-warning'],
        processing: ['Đang xử lý', 'bg-info'],
        completed: ['Hoàn thành', 'bg-success'],
        cancelled: ['Đã hủy', 'bg-danger'],
        canceled: ['Đã hủy', 'bg-danger'],
    };
    let inFlight = false;
    let submitting = false;
    let stopped = false;

    function render(data) {
        if (!Object.prototype.hasOwnProperty.call(states, data.status)) return;

        const badge = document.createElement('span');
        badge.className = 'badge ' + states[data.status][1];
        badge.textContent = states[data.status][0];
        statusValue.replaceChildren(badge);
        cancel.hidden = data.status !== 'pending';
        received.hidden = data.status !== 'processing';
        review.hidden = data.status !== 'completed';

        refund.hidden = !data.refund_status;
        if (data.refund_status) {
            const title = refund.querySelector('[data-refund-title]');
            const description = refund.querySelector('[data-refund-description]');
            if (data.refund_status === 'completed') {
                title.textContent = 'Đã hoàn tiền';
                description.textContent = 'PayPal đã xác nhận hoàn tiền cho giao dịch này.';
            } else if (['failed', 'unknown'].includes(data.refund_status)) {
                title.textContent = 'Đang kiểm tra hoàn tiền';
                description.textContent = 'Trạng thái hoàn tiền cần được cửa hàng kiểm tra. Vui lòng liên hệ cửa hàng nếu cần hỗ trợ.';
            } else {
                title.textContent = 'Đang xử lý hoàn tiền';
                description.textContent = 'Cửa hàng đã ghi nhận yêu cầu hoàn tiền. Vui lòng kiểm tra lại sau hoặc liên hệ cửa hàng để được hỗ trợ.';
            }
        }
    }

    async function refresh() {
        if (inFlight || submitting || stopped || document.hidden) return;
        inFlight = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(page.dataset.orderStatusUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });
            if (response.redirected || [401, 403, 404, 419].includes(response.status)) {
                stopped = true;
                return;
            }
            if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const data = await response.json();
            if (!submitting) render(data);
        } catch (error) {
            // Keep the last known state on connection failures; the next poll retries.
        } finally {
            clearTimeout(timeout);
            inFlight = false;
        }
    }

    page.querySelectorAll('.cancel-order-form, .received-order-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!event.defaultPrevented) submitting = true;
        });
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refresh();
    });
    setInterval(refresh, 5000);
    refresh();
});
