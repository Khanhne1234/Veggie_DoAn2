const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');

test('admin confirmation exposes customer receipt action without completing the order', async () => {
    const ready = [];
    const status = { children: [], replaceChildren(node) { this.children = [node]; } };
    const cancel = { hidden: false };
    const received = { hidden: true };
    const review = { hidden: true };
    const refund = { hidden: true, querySelector() { return { textContent: '' }; } };
    const elements = {
        '[data-order-status]': status, '[data-order-cancel]': cancel,
        '[data-order-received]': received, '[data-order-review]': review,
        '[data-refund-status]': refund,
    };
    const page = {
        dataset: { orderStatusUrl: '/order/1/status' },
        querySelector: selector => elements[selector],
        querySelectorAll: () => [],
    };
    const document = {
        hidden: false,
        querySelector: () => page,
        createElement: () => ({ className: '', textContent: '' }),
        addEventListener: (name, callback) => { if (name === 'DOMContentLoaded') ready.push(callback); },
    };
    const fetch = async () => ({ ok: true, redirected: false, status: 200,
        headers: { get: () => 'application/json' },
        json: async () => ({ status: 'processing', refund_status: null }) });
    const source = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/order-live.js'), 'utf8');
    vm.runInNewContext(source, { document, fetch, setInterval() {}, setTimeout, clearTimeout, AbortController });
    ready.forEach(callback => callback());
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(status.children[0].textContent, 'Đang xử lý');
    assert.equal(cancel.hidden, true);
    assert.equal(received.hidden, false);
    assert.equal(review.hidden, true);
});
