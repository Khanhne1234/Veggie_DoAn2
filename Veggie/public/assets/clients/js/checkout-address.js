(() => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const address = document.getElementById('list_address');
    const code = document.getElementById('discount-code');
    const submittedCode = document.getElementById('submitted-discount-code');
    const offersContainer = document.getElementById('discount-offers-container');
    const message = document.getElementById('quote-message');
    const legacyNotice = document.getElementById('legacy-address-notice');
    const legacyLink = document.getElementById('legacy-address-review');
    let quoteSequence = 0;
    const checkoutItems = document.querySelector('.checkout-summary__items');
    const money = value => Number(value).toLocaleString('vi-VN') + ' đ';
    const signature = items => JSON.stringify(items.map(item => [String(item.product_id), Number(item.quantity), Number(item.price)])
        .sort((a, b) => a[0].localeCompare(b[0])));
    let lastCartSignature = signature(Array.from(checkoutItems.querySelectorAll('[data-checkout-product]'), item => ({
        product_id: item.dataset.checkoutProduct, quantity: item.dataset.quantity, price: item.dataset.price,
    })));
    let lastAvailability = true;
    window.checkoutQuoteReady = false;
    async function quote() {
        const sequence = ++quoteSequence;
        window.checkoutQuoteReady = false;
        submittedCode.value = '';
        message.textContent = 'Đang cập nhật tổng tiền...';
        document.getElementById('shipping-fee').textContent = '—';
        document.getElementById('discount-amount').textContent = '—';
        document.querySelector('.totalPrice_Checkout').textContent = '—';
        if (!address.value) { message.textContent = 'Vui lòng chọn địa chỉ giao hàng.'; return; }
        try {
            const response = await fetch('/checkout/quote', {
                method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ address_id: address.value, discount_code: code.value.trim() }),
            });
            const data = await response.json();
            if (sequence !== quoteSequence) return;
            if (!response.ok) throw new Error(data.message || 'Không thể tính tổng tiền.');
            document.getElementById('shipping-fee').textContent = money(data.shipping_fee);
            document.getElementById('discount-amount').textContent = data.discount_amount > 0
                ? '-' + money(data.discount_amount)
                : money(0);
            const total = document.querySelector('.totalPrice_Checkout');
            total.textContent = money(data.total);
            total.dataset.totalVnd = data.total;
            window.jQuery(total).data('total-vnd', data.total);
            submittedCode.value = code.value.trim();
            message.textContent = data.message || (submittedCode.value ? 'Đã áp dụng mã ' + submittedCode.value.toUpperCase() + '.' : '');
            window.checkoutQuoteReady = true;
        } catch (exception) {
            if (sequence === quoteSequence) message.textContent = exception.message || 'Không thể tính tổng tiền. Vui lòng thử lại.';
        }
    }
    window.addEventListener('cart:live-update', event => {
        const cart = event.detail;
        if (!cart || !Array.isArray(cart.items)) return;
        const nextSignature = signature(cart.items);
        const available = cart.can_checkout === true;
        if (lastCartSignature === nextSignature && lastAvailability === available) return;
        lastCartSignature = nextSignature;
        lastAvailability = available;

        // Do not silently accept a changed amount for an in-progress payment.
        ++quoteSequence;
        window.checkoutQuoteReady = false;
        submittedCode.value = '';
        document.getElementById('shipping-fee').textContent = '—';
        document.getElementById('discount-amount').textContent = '—';
        document.querySelector('.totalPrice_Checkout').textContent = '—';
        const rows = document.createDocumentFragment();
        cart.items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'checkout-summary__product';
            const label = document.createElement('span');
            label.textContent = item.name + ' × ' + item.quantity;
            const amount = document.createElement('span');
            amount.textContent = money(item.subtotal);
            row.append(label, amount);
            rows.appendChild(row);
        });
        checkoutItems.replaceChildren(rows);
        document.getElementById('checkout-subtotal').textContent = money(cart.items.reduce((sum, item) => sum + Number(item.subtotal), 0));
        message.textContent = available
            ? 'Giỏ hàng hoặc giá đã thay đổi. Vui lòng kiểm tra và nhấn Áp dụng để cập nhật tổng tiền.'
            : 'Giỏ hàng đã thay đổi hoặc có sản phẩm không đủ hàng. Vui lòng kiểm tra giỏ hàng.';
    });
    address.addEventListener('change', () => {
        const selected = address.selectedOptions[0];
        const needsReview = selected?.dataset.needsReview === '1';
        legacyNotice.hidden = !needsReview;
        if (needsReview) legacyLink.href = selected.dataset.reviewUrl;
        document.querySelector('.ltn__checkout-payment-method input[name="address_id"]').value = address.value;
        quote();
    });
    document.getElementById('apply-discount').addEventListener('click', quote);
    code.addEventListener('input', () => {
        if (!code.value.trim()) {
            quote();
            return;
        }
        ++quoteSequence;
        window.checkoutQuoteReady = false;
        submittedCode.value = '';
        document.getElementById('discount-amount').textContent = '—';
        document.querySelector('.totalPrice_Checkout').textContent = '—';
        message.textContent = 'Nhấn Áp dụng để cập nhật tổng tiền.';
    });
    offersContainer?.addEventListener('click', event => {
        const offer = event.target.closest('[data-discount-code]');
        if (!offer || !offersContainer.contains(offer)) return;
        code.value = offer.dataset.discountCode;
        const details = offersContainer.querySelector('#discount-offers');
        if (details) details.open = false;
        quote();
    });
    let offersPending = false;
    let offersHtml = null;
    async function refreshOffers() {
        if (!offersContainer?.dataset.liveUrl || offersPending || document.hidden) return;
        offersPending = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(offersContainer.dataset.liveUrl, {
                headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal,
            });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const data = await response.json();
            if (typeof data.html !== 'string' || data.html === offersHtml) return;

            const previousOffers = Array.from(offersContainer.querySelectorAll('[data-discount-code]'));
            const applied = submittedCode.value.trim().toUpperCase();
            const hadApplied = applied && previousOffers.some(offer => offer.dataset.discountCode.toUpperCase() === applied);
            const wasOpen = offersContainer.querySelector('#discount-offers')?.open;
            const focusedCode = document.activeElement?.closest('[data-discount-code]')?.dataset.discountCode;
            offersContainer.innerHTML = data.html;
            offersHtml = data.html;
            const details = offersContainer.querySelector('#discount-offers');
            if (details) details.open = !!wasOpen;
            const nextOffers = Array.from(offersContainer.querySelectorAll('[data-discount-code]'));
            if (focusedCode) nextOffers.find(offer => offer.dataset.discountCode === focusedCode)?.focus({ preventScroll: true });
            if (hadApplied && !nextOffers.some(offer => offer.dataset.discountCode.toUpperCase() === applied)
                && code.value.trim().toUpperCase() === applied && window.checkoutQuoteReady) quote();
        } catch (_) {
            // Keep the last list on connection failure and retry later.
        } finally {
            clearTimeout(timeout);
            offersPending = false;
        }
    }
    if (offersContainer) {
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshOffers(); });
        window.setInterval(refreshOffers, 5000);
    }
    document.querySelector('.ltn__checkout-payment-method form').addEventListener('submit', event => {
        if (!window.checkoutQuoteReady) { event.preventDefault(); message.textContent = 'Vui lòng cập nhật tổng tiền trước khi đặt hàng.'; }
    });
    quote();
})();
