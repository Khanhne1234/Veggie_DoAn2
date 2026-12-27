const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');

test('checkout shows changed cart and invalidates the previous quote', async () => {
    const handlers = {};
    const element = () => ({
        value: '', textContent: '', dataset: {}, hidden: false, children: [],
        addEventListener() {}, append(...nodes) { this.children.push(...nodes); },
        appendChild(node) { this.children.push(node); },
        replaceChildren(...nodes) { this.children = nodes; },
    });
    const ids = {};
    for (const name of ['discount-code', 'submitted-discount-code', 'quote-message', 'legacy-address-notice',
        'legacy-address-review', 'shipping-fee', 'discount-amount',
        'checkout-subtotal', 'apply-discount']) ids[name] = element();
    ids.list_address = { ...element(), value: '1', selectedOptions: [] };
    const total = element();
    const items = element();
    items.querySelectorAll = () => [{ dataset: { checkoutProduct: '1', quantity: '1', price: '10000' } }];
    const form = element();
    const document = {
        getElementById: id => ids[id] || null,
        querySelector: selector => ({
            'meta[name="csrf-token"]': { content: 'token' },
            '.checkout-summary__items': items,
            '.totalPrice_Checkout': total,
            '.ltn__checkout-payment-method form': form,
        }[selector]),
        createElement: element,
        createDocumentFragment: element,
    };
    const window = {
        jQuery: () => ({ data() {} }),
        addEventListener: (name, handler) => { handlers[name] = handler; },
    };
    const fetch = async () => ({ ok: true, json: async () => ({
        total: 25000, shipping_fee: 15000, discount_amount: 0,
        paypal_sandbox_usd: '1.09', paypal_sandbox_rate: 23000,
    }) });
    const source = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/checkout-address.js'), 'utf8');
    vm.runInNewContext(source, { document, window, fetch, Intl, Number, JSON, AbortController, setTimeout, clearTimeout });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(window.checkoutQuoteReady, true);

    handlers['cart:live-update']({ detail: { can_checkout: true, items: [
        { product_id: 1, name: 'Cà chua', quantity: 1, price: 12000, subtotal: 12000 },
    ] } });
    assert.equal(window.checkoutQuoteReady, false);
    assert.equal(ids['checkout-subtotal'].textContent, '12.000 đ');
    assert.match(ids['quote-message'].textContent, /thay đổi/);
    assert.equal(total.textContent, '—');
});
