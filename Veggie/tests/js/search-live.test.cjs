const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/search-live.js'), 'utf8');

function setup() {
    const state = { hover: false, modal: false, focus: false, requests: [] };
    const grid = {
        dataset: { searchLiveUrl: '/search/live', searchKeyword: 'Cà chua & rau', searchPage: '2' },
        innerHTML: 'old results',
        contains: () => state.focus,
        matches: () => state.hover,
    };
    const document = {
        hidden: false, activeElement: null,
        querySelector(selector) { return selector === '.modal.show' ? (state.modal ? {} : null) : grid; },
        addEventListener(type, callback) { state.visibility = callback; },
    };
    const window = { location: { origin: 'http://localhost' }, setInterval(callback) { state.poll = callback; } };
    const fetch = url => new Promise(resolve => state.requests.push({ url, resolve }));
    class DOMParser {
        parseFromString(html) { return { querySelector: () => ({ innerHTML: html }) }; }
    }
    vm.runInNewContext(script, { document, window, fetch, URL, DOMParser, AbortController, setTimeout, clearTimeout });
    return { state, grid, document };
}

async function respond(request, html) {
    request.resolve({ ok: true, headers: { get: () => 'text/html' }, text: async () => html });
    await new Promise(resolve => setImmediate(resolve));
}

test('search refresh retains the exact keyword and page and updates only the grid', async () => {
    const { state, grid } = setup();
    state.poll();
    const request = state.requests.shift();
    assert.equal(request.url.pathname, '/search/live');
    assert.equal(request.url.searchParams.get('keyword'), 'Cà chua & rau');
    assert.equal(request.url.searchParams.get('page'), '2');
    await respond(request, 'updated results');
    assert.equal(grid.innerHTML, 'updated results');
});

test('search refresh does not replace the grid during interaction, even if it began while waiting', async () => {
    const { state, grid, document } = setup();
    state.hover = true;
    state.poll();
    state.hover = false;
    state.focus = true;
    state.poll();
    state.focus = false;
    state.modal = true;
    state.poll();
    state.modal = false;
    document.hidden = true;
    state.poll();
    assert.equal(state.requests.length, 0);
    document.hidden = false;
    state.poll();
    const request = state.requests.shift();
    state.modal = true;
    await respond(request, 'updated results');
    assert.equal(grid.innerHTML, 'old results');
    state.modal = false;
    state.poll();
    await respond(state.requests.shift(), 'updated results');
    assert.equal(grid.innerHTML, 'updated results');
});
