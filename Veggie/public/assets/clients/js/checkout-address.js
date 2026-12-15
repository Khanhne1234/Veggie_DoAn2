(() => {
    const form = document.getElementById('new-checkout-address');
    if (!form) return;

    const province = document.getElementById('new-province');
    const ward = document.getElementById('new-ward');
    const error = document.getElementById('address-error');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const api = 'https://provinces.open-api.vn/api/v2';
    let provinceRequest = 0;

    function options(select, items, placeholder) {
        select.replaceChildren(new Option(placeholder, ''));
        items.forEach(item => select.add(new Option(item.name, item.code)));
    }

    async function loadProvinces() {
        error.textContent = '';
        try {
            const response = await fetch(`${api}/p/`);
            if (!response.ok) throw new Error();
            options(province, await response.json(), 'Chọn tỉnh / thành phố');
        } catch {
            options(province, [], 'Không tải được danh sách');
            error.textContent = 'Không tải được địa phương. Đóng và mở lại biểu mẫu để thử lại.';
        }
    }

    document.getElementById('show-checkout-address').addEventListener('click', event => {
        event.preventDefault();
        form.hidden = false;
        loadProvinces();
    });
    document.getElementById('cancel-checkout-address').addEventListener('click', () => { form.hidden = true; });
    province.addEventListener('change', async () => {
        const request = ++provinceRequest;
        ward.disabled = true;
        options(ward, [], 'Đang tải phường / xã...');
        if (!province.value) return options(ward, [], 'Chọn tỉnh / thành phố trước');
        try {
            const response = await fetch(`${api}/p/${encodeURIComponent(province.value)}?depth=2`);
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request !== provinceRequest) return;
            options(ward, data.wards || [], 'Chọn phường / xã');
            ward.disabled = false;
            error.textContent = '';
        } catch {
            if (request !== provinceRequest) return;
            options(ward, [], 'Không tải được phường / xã');
            error.textContent = 'Không tải được phường / xã. Vui lòng chọn lại tỉnh để thử lại.';
        }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!province.value || !ward.value) return;
        const button = form.querySelector('[type="submit"]');
        button.disabled = true;
        error.textContent = '';
        try {
            const response = await fetch('/account/addresses', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    full_name: document.getElementById('new-name').value,
                    phone: document.getElementById('new-phone').value,
                    address: `${document.getElementById('new-street').value}, ${ward.selectedOptions[0].text}`,
                    city: province.selectedOptions[0].text,
                    return_to: 'checkout',
                }),
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Không thể lưu địa chỉ.');
            window.location.href = data.redirect_url;
        } catch (exception) {
            error.textContent = exception.message || 'Không thể lưu địa chỉ. Vui lòng thử lại.';
            button.disabled = false;
        }
    });

    const address = document.getElementById('list_address');
    const code = document.getElementById('discount-code');
    const submittedCode = document.getElementById('submitted-discount-code');
    const message = document.getElementById('quote-message');
    let quoteSequence = 0;
    window.checkoutQuoteReady = false;
    async function quote() {
        const sequence = ++quoteSequence;
        window.checkoutQuoteReady = false;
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
            document.getElementById('discount-amount').textContent = '-' + money(data.discount_amount);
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
        document.querySelector('.ltn__checkout-payment-method input[name="address_id"]').value = address.value;
        quote();
    });
    document.getElementById('apply-discount').addEventListener('click', quote);
    code.addEventListener('input', () => { ++quoteSequence; window.checkoutQuoteReady = false; message.textContent = 'Nhấn Áp dụng để cập nhật tổng tiền.'; });
    document.getElementById('available-discounts')?.addEventListener('change', event => {
        code.value = event.target.value;
        code.dispatchEvent(new Event('input'));
        if (code.value) quote();
    });
    document.querySelector('.ltn__checkout-payment-method form').addEventListener('submit', event => {
        if (!window.checkoutQuoteReady) { event.preventDefault(); message.textContent = 'Vui lòng cập nhật tổng tiền trước khi đặt hàng.'; }
    });
    quote();
})();
