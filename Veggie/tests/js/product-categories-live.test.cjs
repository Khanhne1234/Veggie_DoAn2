const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/product-categories-live.js'), 'utf8');

class Element {
    constructor() { this.children = []; this.dataset = {}; this.className = ''; this.text = ''; }
    set textContent(value) { this.text = value; this.children = []; }
    get textContent() { return this.text + this.children.map(child => child.textContent).join(''); }
    appendChild(child) { this.children.push(child); }
}

function setup() {
    const state = { hover: false, focus: false, modal: false, requests: [] };
    const list = new Element();
    list.dataset.categoriesLiveUrl = '/products/categories-live';
    list.contains = () => state.focus;
    list.matches = () => state.hover;
    list.querySelector = () => list.children.map(item => item.children[0]).find(link => link.className.split(' ').includes('active')) || null;
    list.replaceChildren = fragment => { list.children = fragment.children; };
    const initialItem = new Element();
    const initialLink = new Element();
    initialLink.className = 'category-filter active';
    initialLink.dataset.id = '1';
    initialLink.textContent = 'Rau';
    initialItem.appendChild(initialLink);
    list.appendChild(initialItem);
    const document = {
        hidden: false, activeElement: null,
        querySelector(selector) { return selector === '.modal.show' ? (state.modal ? {} : null) : list; },
        createElement() { return new Element(); }, createDocumentFragment() { return new Element(); },
        addEventListener(type, callback) { state.visibility = callback; },
    };
    const window = { setInterval(callback) { state.poll = callback; } };
    const fetch = url => new Promise(resolve => state.requests.push({ url, resolve }));
    vm.runInNewContext(script, { document, window, fetch, Number, JSON, AbortController, setTimeout, clearTimeout });
    return { state, list, document };
}

async function respond(request, categories) {
    request.resolve({ ok: true, headers: { get: () => 'application/json' }, json: async () => ({ categories }) });
    await new Promise(resolve => setImmediate(resolve));
}

test('category updates preserve the active filter when added, renamed or removed', async () => {
    const { state, list } = setup();
    state.poll();
    await respond(state.requests.shift(), [{ id: 1, name: 'Rau sạch' }, { id: 3, name: 'Củ mới' }]);
    assert.equal(list.querySelector().dataset.id, '1');
    assert.equal(list.querySelector().textContent, 'Rau sạch');
    assert.equal(list.children.length, 2);

    state.poll();
    await respond(state.requests.shift(), [{ id: 3, name: 'Củ mới' }]);
    assert.equal(list.querySelector().dataset.id, '1');
    assert.equal(list.querySelector().textContent, 'Rau sạch (đã xóa)');

    list.querySelector().className = 'category-filter';
    list.children[0].children[0].className = 'category-filter active';
    state.poll();
    await respond(state.requests.shift(), [{ id: 3, name: 'Củ mới' }]);
    assert.equal(list.querySelector().dataset.id, '3');
    assert.equal(list.children.length, 1);
});

test('category menu is not replaced while a customer is interacting', async () => {
    const { state, list } = setup();
    state.hover = true;
    state.poll();
    state.hover = false;
    state.focus = true;
    state.poll();
    state.focus = false;
    state.modal = true;
    state.poll();
    assert.equal(state.requests.length, 0);
    state.modal = false;
    state.poll();
    const request = state.requests.shift();
    state.hover = true;
    await respond(request, [{ id: 2, name: 'Khác' }]);
    assert.equal(list.querySelector().textContent, 'Rau');
});
