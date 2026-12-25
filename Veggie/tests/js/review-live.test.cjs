const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('live reviews update without replacing an unchanged review form', async () => {
    const script = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/product-live.js'), 'utf8');
    const root = { dataset: { liveProduct: '7', liveReviewProduct: '7' }, querySelectorAll: () => [] };
    const rating = { innerHTML: 'old rating' };
    const list = { innerHTML: 'old reviews' };
    const form = { dataset: { state: 'allowed' }, innerHTML: 'typed draft' };
    let timer;
    let response = { id: 7, state: 'allowed', rating: 'new rating', list: 'new reviews', form: 'empty form' };
    const document = {
        body: { dataset: { productLiveUrl: '/products/live' } },
        hidden: false,
        addEventListener(event, handler) { if (event === 'DOMContentLoaded') handler(); },
        querySelector(selector) {
            return { '[data-live-review-product]': root, '[data-live-review-list]': list, '[data-live-review-form]': form }[selector];
        },
        querySelectorAll(selector) {
            return { '[data-live-product]': [root], '[data-live-review-rating]': [rating] }[selector] || [];
        },
    };
    vm.runInNewContext(script, {
        document, location: { origin: 'http://localhost' }, URL, AbortController,
        setTimeout, clearTimeout, setInterval(callback) { timer = callback; },
        fetch: async url => {
            assert.equal(url.searchParams.get('review_product'), '7');
            return { ok: true, headers: { get: () => 'application/json' }, json: async () => ({ products: [], review: response }) };
        },
    });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(rating.innerHTML, 'new rating');
    assert.equal(list.innerHTML, 'new reviews');
    assert.equal(form.innerHTML, 'typed draft');

    response = { id: 7, state: 'reviewed', rating: 'new rating', list: 'new reviews', form: 'already reviewed' };
    await timer();
    assert.equal(form.innerHTML, 'already reviewed');
    assert.equal(form.dataset.state, 'reviewed');
});
