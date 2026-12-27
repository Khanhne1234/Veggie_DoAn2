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
        'list_address', 'discount-code', 'submitted-discount-code', 'discount-offers', 'discount-offers-container',
        'quote-message', 'legacy-address-notice', 'legacy-address-review',
        'shipping-fee', 'discount-amount', 'apply-discount',
    ].map(id => [id, new Element()]));
    const offer = new Element();
    offer.dataset.discountCode = 'SAVE10';
    offer.closest = () => offer;
    let offers = [offer];
    let details = ids['discount-offers'];
    const container = ids['discount-offers-container'];
    container.dataset.liveUrl = '/checkout/discount-offers';
    container.contains = element => offers.includes(element);
    container.querySelectorAll = () => offers;
    container.querySelector = () => details;
    offer.handlers.click = () => container.handlers.click({ target: offer });
    Object.defineProperty(container, 'innerHTML', {
        set(html) {
            offers = Array.from(html.matchAll(/data-discount-code="([^"]+)"/g), match => {
                const item = new Element();
                item.dataset.discountCode = match[1];
                item.closest = () => item;
                item.handlers.click = () => container.handlers.click({ target: item });
                return item;
            });
            details = offers.length ? new Element() : null;
        },
    });
    ids['discount-offers'].open = true;
    const total = new Element();
    const checkoutItems = { querySelectorAll: () => [] };
    const paymentForm = new Element();
    const paymentAddress = new Element();
    const pending = [];
    const pendingOffers = [];
    const windowHandlers = {};
    let interval;
    ids.list_address.value = '1';
    ids.list_address.selectedOptions = [{ dataset: { needsReview: '0' } }];
    ids.list_address.options = [];
    ids.list_address.querySelector = () => null;
    ids.list_address.add = option => ids.list_address.options.push(option);
    ids.list_address.dispatchEvent = event => ids.list_address.handlers[event.type](event);

    const document = {
        getElementById: id => ids[id],
        addEventListener() {},
        querySelector(selector) {
            if (selector.startsWith('meta[')) return { content: 'test-token' };
            if (selector === '.totalPrice_Checkout') return total;
            if (selector === '.checkout-summary__items') return checkoutItems;
            if (selector === '.ltn__checkout-payment-method form') return paymentForm;
            if (selector.startsWith('.ltn__checkout-payment-method input')) return paymentAddress;
            throw new Error(`Unexpected selector: ${selector}`);
        },
    };
    const window = { jQuery: () => ({ data() {} }), addEventListener(name, handler) { windowHandlers[name] = handler; }, setInterval(callback) { interval = callback; } };
    const fetch = (url, options) => new Promise(resolve => {
        if (url === '/checkout/discount-offers') {
            pendingOffers.push({ resolve });
            return;
        }
        pending.push({ payload: JSON.parse(options.body), resolve });
    });
    class Option { constructor(label, value) { this.textContent = label; this.value = value; this.dataset = {}; } }
    class Event { constructor(type) { this.type = type; } }
    vm.runInNewContext(script, { document, window, fetch, Number, AbortController, setTimeout, clearTimeout, Option, Event });
    return { ids, offer, total, paymentForm, paymentAddress, pending, pendingOffers, window, windowHandlers, poll: () => interval(), offers: () => offers, details: () => details };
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

test('a newer quote waits for the earlier request and ignores its displayed result', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.offer.trigger('click');
    const oldRequest = state.pending.shift();
    state.ids['discount-code'].value = '';
    state.ids['discount-code'].trigger('input');
    assert.equal(state.pending.length, 0);
    await resolveQuote(oldRequest, { total: 78000, discount: 7000 });
    assert.equal(state.total.textContent, '—');
    const newRequest = state.pending.shift();
    await resolveQuote(newRequest, { total: 85000, discount: 0 });
    assert.equal(state.total.textContent, '85.000 đ');
    assert.equal(state.ids['discount-amount'].textContent, '0 đ');
    assert.equal(state.ids['submitted-discount-code'].value, '');
    assert.equal(state.window.checkoutQuoteReady, true);
});

test('changing addresses serializes quotes and keeps the newest fee and discount', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.offer.trigger('click');
    await resolveQuote(state.pending.shift(), { total: 78000, discount: 7000 });

    state.ids.list_address.value = '2';
    state.ids.list_address.trigger('change');
    const oldRequest = state.pending.shift();
    state.ids.list_address.value = '3';
    state.ids.list_address.trigger('change');
    assert.equal(state.pending.length, 0);
    assert.equal(state.ids['shipping-fee'].textContent, 'Đang tính...');
    assert.equal(state.paymentForm.trigger('submit').defaultPrevented, true);

    await resolveQuote(oldRequest, { total: 88000, discount: 7000 });
    assert.equal(state.total.textContent, '—');
    const newRequest = state.pending.shift();
    assert.equal(newRequest.payload.discount_code, 'SAVE10');
    newRequest.resolve({ ok: true, json: async () => ({ shipping_fee: 35000, discount_amount: 7000, total: 98000 }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(state.ids['shipping-fee'].textContent, '35.000 đ');
    assert.equal(state.total.textContent, '98.000 đ');
    assert.equal(state.paymentAddress.value, '3');
    assert.equal(state.window.checkoutQuoteReady, true);
});

test('failed address quote clears the loading state and prevents placing an order', async () => {
    const state = setup();
    state.pending.shift().resolve({ ok: false, json: async () => ({ message: 'Vui lòng xác nhận địa chỉ.' }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(state.ids['shipping-fee'].textContent, '—');
    assert.match(state.ids['quote-message'].textContent, /xác nhận địa chỉ/);
    assert.equal(state.window.checkoutQuoteReady, false);
    assert.equal(state.paymentForm.trigger('submit').defaultPrevented, true);
});

test('a newly saved address is selected and quoted without reloading', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.windowHandlers['checkout:address-added']({ detail: { id: 7, full_name: 'Nguyen A', city: 'Hà Nội' } });

    assert.equal(state.ids.list_address.value, '7');
    assert.equal(state.ids.list_address.options[0].textContent, 'Nguyen A - Hà Nội');
    const request = state.pending.shift();
    assert.equal(request.payload.address_id, '7');
    await resolveQuote(request, { total: 105000, discount: 0 });
    assert.equal(state.total.textContent, '105.000 đ');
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

test('updated offers keep the typed code and open state, and new offers can be selected', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.ids['discount-code'].value = 'TYPING';
    state.poll();
    state.pendingOffers.shift().resolve({
        ok: true, headers: { get: () => 'application/json' },
        json: async () => ({ html: '<button data-discount-code="NEW20">new</button>' }),
    });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(state.ids['discount-code'].value, 'TYPING');
    assert.equal(state.details().open, true);
    state.offers()[0].trigger('click');
    assert.equal(state.ids['discount-code'].value, 'NEW20');
    assert.equal(state.details().open, false);
    const request = state.pending.shift();
    assert.equal(request.payload.discount_code, 'NEW20');
    await resolveQuote(request, { total: 78000, discount: 7000 });
});

test('an applied offer removed by the shop is revalidated without clearing the code', async () => {
    const state = setup();
    await resolveQuote(state.pending.shift(), { total: 85000, discount: 0 });
    state.offer.trigger('click');
    await resolveQuote(state.pending.shift(), { total: 78000, discount: 7000 });
    state.poll();
    state.pendingOffers.shift().resolve({
        ok: true, headers: { get: () => 'application/json' },
        json: async () => ({ html: '<p>No offers</p>' }),
    });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(state.ids['discount-code'].value, 'SAVE10');
    assert.equal(state.window.checkoutQuoteReady, false);
    const request = state.pending.shift();
    assert.equal(request.payload.discount_code, 'SAVE10');
    await resolveQuote(request, { total: 78000, discount: 7000 });
});
