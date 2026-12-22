const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/checkout-address.js'), 'utf8');

class Element {
    constructor(value = '') {
        this.value = value;
        this.textContent = '';
        this.dataset = {};
        this.handlers = {};
        this.hidden = false;
    }

    addEventListener(type, callback) {
        this.handlers[type] = callback;
    }

    trigger(type) {
        const event = { target: this, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
        this.handlers[type](event);
        return event;
    }
}

function setup() {
    const ids = Object.fromEntries([
        'list_address', 'discount-code', 'submitted-discount-code', 'discount-offers',
        'quote-message', 'legacy-address-notice', 'legacy-address-review',
        'shipping-fee', 'discount-amount', 'apply-discount',
    ].map(id => [id, new Element()]));
    const offer = new Element();
    offer.dataset.discountCode = 'SAVE10';
    ids['discount-offers'].querySelectorAll = () => [offer];
    ids['discount-offers'].open = true;
    const total = new Element();
    const checkoutItems = { querySelectorAll: () => [] };
    const paymentForm = new Element();
    const paymentAddress = new Element();
    const pending = [];
    ids.list_address.value = '1';
    ids.list_address.selectedOptions = [{ dataset: { needsReview: '0' } }];

    const document = {
        getElementById: id => ids[id],
        querySelector(selector) {
            if (selector.startsWith('meta[')) return { content: 'test-token' };
            if (selector === '.totalPrice_Checkout') return total;
            if (selector === '.checkout-summary__items') return checkoutItems;
            if (selector === '.ltn__checkout-payment-method form') return paymentForm;
            if (selector.startsWith('.ltn__checkout-payment-method input')) return paymentAddress;
            throw new Error(`Unexpected selector: ${selector}`);
        },
    };
    const window = { jQuery: () => ({ data() {} }), addEventListener() {} };
    const fetch = (url, options) => new Promise(resolve => {
        pending.push({ payload: JSON.parse(options.body), resolve });
    });
    vm.runInNewContext(script, { document, window, fetch, Number });
    return { ids, offer, total, paymentForm, pending, window };
}

async function resolveQuote(request, { total, discount }) {
    request.resolve({ ok: true, json: async () => ({ shipping_fee: 15000, discount_amount: discount, total }) });
    await new Promise(resolve => setImmediate(resolve));
}

test('selecting an offer applies it and clearing the input requotes without it', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });

    state.offer.trigger('click');
    assert.equal(state.ids['discount-code'].value, 'SAVE10');
    assert.equal(state.ids['discount-offers'].open, false);
    await resolveQuote(state.pending.shift(), { total: 78000, discount: 7000 });
    assert.equal(state.ids['submitted-discount-code'].value, 'SAVE10');

    state.ids['discount-code'].value = '';
    state.ids['discount-code'].trigger('input');
    const request = state.pending.shift();
    assert.equal(request.payload.discount_code, '');
    assert.equal(state.window.checkoutQuoteReady, false);
    assert.equal(state.ids['submitted-discount-code'].value, '');
    await resolveQuote(request, { total: 85000, discount: 0 });
    assert.equal(state.ids['discount-amount'].textContent, '0 đ');
    assert.equal(state.total.textContent, '85.000 đ');
    assert.equal(state.window.checkoutQuoteReady, true);
});

test('editing a code invalidates the displayed total and clearing it recalculates', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.offer.trigger('click');
    await resolveQuote(state.pending.shift(), { total: 78000, discount: 7000 });

    state.ids['discount-code'].value = 'OTHER';
    state.ids['discount-code'].trigger('input');
    assert.equal(state.total.textContent, '—');
    assert.equal(state.ids['discount-amount'].textContent, '—');
    assert.equal(state.paymentForm.trigger('submit').defaultPrevented, true);
    assert.equal(state.pending.length, 0);

    state.ids['discount-code'].value = '';
    state.ids['discount-code'].trigger('input');
    const request = state.pending.shift();
    assert.equal(request.payload.discount_code, '');
    await resolveQuote(request, { total: 85000, discount: 0 });
    assert.equal(state.total.textContent, '85.000 đ');
    assert.equal(state.ids['submitted-discount-code'].value, '');
});

test('a late discounted response cannot overwrite the newer undiscounted quote', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.offer.trigger('click');
    const oldRequest = state.pending.shift();
    state.ids['discount-code'].value = '';
    state.ids['discount-code'].trigger('input');
    const newRequest = state.pending.shift();

    await resolveQuote(newRequest, { total: 85000, discount: 0 });
    await resolveQuote(oldRequest, { total: 78000, discount: 7000 });
    assert.equal(state.total.textContent, '85.000 đ');
    assert.equal(state.ids['discount-amount'].textContent, '0 đ');
    assert.equal(state.ids['submitted-discount-code'].value, '');
    assert.equal(state.window.checkoutQuoteReady, true);
});

test('a typed code is sent only when the user applies it', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.ids['discount-code'].value = ' manual ';
    state.ids['discount-code'].trigger('input');
    assert.equal(state.pending.length, 0);
    state.ids['apply-discount'].trigger('click');
    const request = state.pending.shift();
    assert.equal(request.payload.discount_code, 'manual');
    await resolveQuote(request, { total: 80000, discount: 5000 });
    assert.equal(state.ids['submitted-discount-code'].value, 'manual');
    assert.match(state.ids['quote-message'].textContent, /MANUAL/);
});
