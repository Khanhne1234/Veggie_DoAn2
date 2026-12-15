(() => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const address = document.getElementById('list_address');
    const code = document.getElementById('discount-code');
    const submittedCode = document.getElementById('submitted-discount-code');
    const availableDiscounts = document.getElementById('available-discounts');
    const message = document.getElementById('quote-message');
    const legacyNotice = document.getElementById('legacy-address-notice');
    const legacyLink = document.getElementById('legacy-address-review');
    let quoteSequence = 0;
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
            const money = value => Number(value).toLocaleString('vi-VN') + ' đ';
            document.getElementById('shipping-fee').textContent = money(data.shipping_fee);
            document.getElementById('discount-amount').textContent = data.discount_amount > 0
                ? '-' + money(data.discount_amount)
                : money(0);
            const total = document.querySelector('.totalPrice_Checkout');
            total.textContent = money(data.total);
            total.dataset.totalVnd = data.total;
            window.jQuery(total).data('total-vnd', data.total);
            submittedCode.value = code.value.trim();
            message.textContent = data.message || '';
            window.checkoutQuoteReady = true;
        } catch (exception) {
            if (sequence === quoteSequence) message.textContent = exception.message || 'Không thể tính tổng tiền. Vui lòng thử lại.';
        }
    }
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
        if (availableDiscounts && availableDiscounts.value !== code.value.trim()) {
            availableDiscounts.value = '';
        }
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
    availableDiscounts?.addEventListener('change', event => {
        code.value = event.target.value;
        quote();
    });
    document.querySelector('.ltn__checkout-payment-method form').addEventListener('submit', event => {
        if (!window.checkoutQuoteReady) { event.preventDefault(); message.textContent = 'Vui lòng cập nhật tổng tiền trước khi đặt hàng.'; }
    });
    quote();
})();
