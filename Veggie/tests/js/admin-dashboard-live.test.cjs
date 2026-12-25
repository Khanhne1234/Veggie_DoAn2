const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('dashboard destroys old charts and creates charts for refreshed data', () => {
    const handlers = {};
    const charts = [];
    const canvas = values => ({
        getAttribute: name => JSON.stringify(values[name] || []),
        getContext: () => ({}),
    });
    const nodes = {
        dashboardRevenueChart: canvas({ 'data-labels': ['2026-12'], 'data-values': [100] }),
        dashboardCategoryChart: canvas({ 'data-labels': ['Rau'], 'data-counts': [1] }),
    };
    const document = { readyState: 'complete', getElementById: id => nodes[id] || null };
    const window = { addEventListener: (event, handler) => { handlers[event] = handler; } };
    function Chart(context, config) {
        this.config = config;
        this.destroyed = false;
        this.destroy = () => { this.destroyed = true; };
        charts.push(this);
    }
    const source = fs.readFileSync(path.join(__dirname, '../../public/assets/admin/js/dashboard.js'), 'utf8');
    vm.runInNewContext(source, { document, window, Chart });
    assert.equal(charts.length, 2);
    handlers['admin-dashboard-before-refresh']();
    assert.equal(charts[0].destroyed, true);
    assert.equal(charts[1].destroyed, true);
    nodes.dashboardRevenueChart = canvas({ 'data-labels': ['2026-12'], 'data-values': [250] });
    handlers['admin-dashboard-refreshed']();
    assert.equal(charts.length, 4);
    assert.equal(charts[2].config.data.datasets[0].data[0], 250);
});

test('dashboard polling updates only changed content and preserves an active filter', async () => {
    let content = 'first';
    let interval;
    let replacements = 0;
    const events = [];
    const current = {
        dataset: { adminLiveRegion: 'dashboard' },
        contains: node => node === document.activeElement,
        replaceChildren() { replacements++; },
    };
    const document = {
        body: { dataset: { adminLiveFragmentUrl: '/admin/live/dashboard?revenue_period=day' } },
        hidden: false, activeElement: null,
        querySelector: selector => selector === '[data-admin-live-region]' ? current : null,
        addEventListener() {}, importNode: node => node,
    };
    const window = {
        addEventListener() {}, setInterval: callback => { interval = callback; },
        dispatchEvent: event => events.push(event.type),
    };
    const $ = callback => callback();
    $.active = 0;
    const fetch = async () => ({
        ok: true, redirected: false, headers: { get: () => 'application/json' },
        json: async () => ({ content }),
    });
    class DOMParser {
        parseFromString(source) {
            const fresh = { innerHTML: source, childNodes: [], querySelectorAll: () => [] };
            return { querySelector: selector => selector === '[data-admin-live-region]' ? fresh : null };
        }
    }
    class Event { constructor(type) { this.type = type; } }
    const source = fs.readFileSync(path.join(__dirname, '../../public/assets/admin/js/live-lists.js'), 'utf8');
    vm.runInNewContext(source, { document, window, $, fetch, DOMParser, Event, Date });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(replacements, 1);
    assert.deepEqual(events, ['admin-dashboard-before-refresh', 'admin-dashboard-refreshed']);
    await interval();
    assert.equal(replacements, 1);
    content = 'updated';
    document.activeElement = { tagName: 'SELECT' };
    await interval();
    assert.equal(replacements, 1);
    document.activeElement = null;
    await interval();
    assert.equal(replacements, 2);
});
