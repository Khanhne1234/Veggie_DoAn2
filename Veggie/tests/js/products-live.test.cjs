const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/custom.js'), 'utf8');
const start = source.indexOf('    // Pagination and background refresh share');
const end = source.indexOf('    /**********************************\n     * *PAGE DETAIL PRODUCT', start);
assert.ok(start >= 0 && end > start, 'product listing block must exist');
const script = source.slice(start, end);

function setup(pathname = '/products') {
    const state = { category: '', sort: 'default', min: 0, max: 300000, hover: false, modal: false, requests: [], grid: '', pagination: '' };
    const grid = { contains: element => element === 'grid-focus' };
    const document = {
        hidden: false, activeElement: null,
        getElementById: () => grid,
        querySelector: () => state.modal ? {} : null,
        addEventListener(type, callback) { state.visibility = callback; },
    };
    const window = {
        location: { href: 'http://localhost' + pathname + '?page=2', pathname, search: '?page=2' },
        setInterval(callback) { state.poll = callback; },
    };
    const elements = {
        '#liton_product_grid': { length: 1, html(value) { state.grid = value; }, hide() {}, show() {} },
        '#loading-spinner': { show() {}, hide() {} },
        '.ltn__pagination': { html(value) { state.pagination = value; } },
        '.category-filter.active': { data() { return state.category; } },
        '.category-filter': { click(callback) { state.categoryClick = callback; }, removeClass() { state.category = ''; } },
        '#sort-by': { val() { return state.sort; }, change(callback) { state.sortChange = callback; } },
        '.slider-range': { slider(arg, index) { if (typeof arg === 'object') { state.slider = arg; return this; } return index === 0 ? state.min : state.max; } },
        '.amount': { val() {} },
        '[data-live-price-notice]': { prop() {} },
    };
    function $(selector) {
        if (selector === document) return { on(type, target, callback) {
            if (target === '.pagination-link') state.pageClick = callback;
            if (target === '.category-filter') state.categoryClick = callback;
        } };
        if (selector === grid) return { is() { return state.hover; } };
        if (typeof selector === 'object') return selector;
        return elements[selector];
    }
    $.ajax = options => {
        options.beforeSend();
        const request = {
            options,
            respond(value) { options.success(value); options.complete(); },
            abort() { options.error(null, 'abort', ''); options.complete(); },
        };
        state.requests.push(request);
        return request;
    };
    class DOMParser {
        parseFromString(value) {
            const data = JSON.parse(value);
            return { querySelector(selector) { return { innerHTML: selector === '#liton_product_grid' ? data.products : data.pagination }; } };
        }
    }
    vm.runInNewContext(script, { document, window, $, URL, URLSearchParams, DOMParser, JSON, alert() {} });
    return { state, document };
}

test('initial polling preserves the unfiltered page rather than applying the slider limits', () => {
    const { state } = setup();
    state.poll();
    const request = state.requests.shift();
    assert.equal(request.options.url, '/products/live-list');
    assert.equal(request.options.data.page, 2);
    assert.equal(request.options.data.max_price, undefined);
    request.respond(JSON.stringify({ products: 'initial nine-item listing', pagination: 'page two' }));
    assert.equal(state.grid, 'initial nine-item listing');
    assert.equal(state.pagination, 'page two');
});

test('polling preserves active category, price range, sort and page after filtering', () => {
    const { state } = setup();
    state.category = 7;
    state.sort = 'price_low_high';
    state.min = 20000;
    state.max = 80000;
    state.sortChange();
    let request = state.requests.shift();
    assert.equal(request.options.url, '/products/filter');
    request.respond({ products: 'filtered page 1', pagination: 'pagination' });
    state.pageClick.call({ attr() { return '/products/filter?page=2'; } }, { preventDefault() {} });
    request = state.requests.shift();
    request.respond({ products: 'filtered page 2', pagination: 'pagination' });
    state.poll();
    request = state.requests.shift();
    assert.equal(request.options.url, '/products/filter-live');
    assert.equal(request.options.data.page, 2);
    assert.equal(request.options.data.category_id, 7);
    assert.equal(request.options.data.min_price, 20000);
    assert.equal(request.options.data.max_price, 80000);
    assert.equal(request.options.data.sort_by, 'price_low_high');
    request.respond({ products: 'updated page 2', pagination: 'pagination' });
    assert.equal(state.grid, 'updated page 2');
});

test('background refresh waits while a customer uses the grid or a modal', () => {
    const { state, document } = setup();
    state.hover = true;
    state.poll();
    state.hover = false;
    document.activeElement = 'grid-focus';
    state.poll();
    document.activeElement = null;
    state.modal = true;
    state.poll();
    state.modal = false;
    document.hidden = true;
    state.poll();
    assert.equal(state.requests.length, 0);
});

test('search pages never poll or intercept their own pagination despite sharing the grid id', () => {
    const { state } = setup('/search');
    assert.equal(state.poll, undefined);
    let prevented = false;
    state.pageClick.call({ attr() { return '/search?keyword=ca&page=2'; } }, { preventDefault() { prevented = true; } });
    assert.equal(prevented, false);
    assert.equal(state.requests.length, 0);
});

test('a dynamically added category can be selected through the delegated handler', () => {
    const { state } = setup();
    let prevented = false;
    state.categoryClick.call({ addClass() { state.category = 9; } }, { preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    const request = state.requests.shift();
    assert.equal(request.options.url, '/products/filter');
    assert.equal(request.options.data.category_id, 9);
    assert.equal(request.options.data.page, 1);
});
