const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/chat.js'), 'utf8');
const tick = () => new Promise(resolve => setImmediate(resolve));

function deferred() {
    let resolve;
    let reject;
    const promise = new Promise((yes, no) => { resolve = yes; reject = no; });
    return { promise, resolve, reject };
}

function setup() {
    const elements = new Map();
    class Element {
        constructor(id = '') {
            this.id = id;
            this.dataset = {};
            this.listeners = {};
            this.children = [];
            this.attributes = {};
            this.value = '';
            this.disabled = false;
            this.classes = new Set();
            this.classList = {
                contains: name => this.classes.has(name),
                toggle: (name, on) => on ? this.classes.add(name) : this.classes.delete(name),
            };
            if (id) elements.set(id, this);
        }
        addEventListener(type, callback) { this.listeners[type] = callback; }
        setAttribute(name, value) { this.attributes[name] = value; }
        appendChild(child) { this.children.push(child); child.parent = this; return child; }
        replaceChildren(...children) { this.children = children; }
        querySelector(selector) { return selector === '.chat-message' ? this.children.find(child => child.className?.includes('chat-message')) : null; }
        focus() {}
        remove() {
            if (this.parent) this.parent.children = this.parent.children.filter(child => child !== this);
            if (this.id) elements.delete(this.id);
        }
        dispatch(type, event = {}) { return this.listeners[type]?.(event); }
    }
    const ids = ['chat-widget', 'chat-toggle', 'chat-box', 'chat-close', 'chat-messages', 'chat-suggestions', 'message-input', 'send-btn'];
    ids.forEach(id => new Element(id));
    elements.get('chat-messages').appendChild(elements.get('chat-suggestions'));
    const widget = elements.get('chat-widget');
    widget.dataset = { historyUrl: '/chat/history', sendUrl: '/chat/send' };
    const suggestion = new Element();
    suggestion.dataset.chatSuggestion = 'Cách đặt hàng như thế nào?';
    widget.querySelectorAll = () => [suggestion];
    elements.get('chat-box').classes.add('hidden');
    const history = deferred();
    const post = deferred();
    const requests = [];
    const document = {
        hidden: false,
        getElementById(id) { return elements.get(id) || null; },
        createElement() {
            const element = new Element();
            Object.defineProperty(element, 'id', {
                get() { return this._id; },
                set(id) { this._id = id; elements.set(id, this); },
            });
            return element;
        },
        querySelector(selector) { return selector === 'meta[name="csrf-token"]' ? { content: 'test-token' } : null; },
        addEventListener(type, callback) { if (type === 'DOMContentLoaded') callback(); },
    };
    const fetch = (url, options) => {
        requests.push({ url: String(url), options });
        return options?.method === 'POST' ? post.promise : history.promise;
    };
    vm.runInNewContext(script, {
        document, fetch, URL, AbortController,
        window: { location: { origin: 'http://localhost' }, setInterval() {}, setTimeout, clearTimeout },
        console: { warn() {}, error() {} },
    });
    return { elements, suggestion, history, post, requests };
}

test('suggestion waits for history, preserves draft and blocks duplicate sends', async () => {
    const state = setup();
    const input = state.elements.get('message-input');
    input.value = 'Tôi đang gõ dở';
    state.suggestion.dispatch('click');
    state.suggestion.dispatch('click');
    assert.equal(input.value, 'Tôi đang gõ dở');
    assert.equal(state.suggestion.disabled, true);
    assert.equal(state.elements.get('send-btn').disabled, true);
    assert.equal(state.requests.length, 1);
    state.history.resolve({ ok: true, json: async () => ({ status: 'success', messages: [] }) });
    await tick();
    assert.equal(state.elements.get('chat-messages').children[1], state.elements.get('chat-suggestions'));
    assert.equal(state.requests.length, 2);
    assert.deepEqual(JSON.parse(state.requests[1].options.body), { message: 'Cách đặt hàng như thế nào?' });
    state.post.resolve({ ok: true, text: async () => JSON.stringify({
        status: 'success', user_message: { id: 1 }, bot_message: { id: 2, message: 'Thêm vào giỏ hàng.' },
    }) });
    await tick();
    assert.equal(state.suggestion.disabled, false);
    assert.equal(input.value, 'Tôi đang gõ dở');
    const messages = state.elements.get('chat-messages').children.map(child => child.textContent);
    assert.deepEqual(messages.slice(-2), ['Cách đặt hàng như thế nào?', 'Thêm vào giỏ hàng.']);
});

test('suggestions remain in the conversation after existing history is loaded', async () => {
    const state = setup();
    state.elements.get('chat-toggle').dispatch('click');
    state.history.resolve({ ok: true, json: async () => ({
        status: 'success', messages: [{ id: 10, sender: 'user', message: 'Tin nhắn trước' }],
    }) });
    await tick();
    const children = state.elements.get('chat-messages').children;
    assert.equal(children[0].textContent, 'Tin nhắn trước');
    assert.equal(children[1], state.elements.get('chat-suggestions'));
    assert.equal(state.requests.length, 1);
});

test('a failed suggestion restores controls and preserves the unsent draft', async () => {
    const state = setup();
    const input = state.elements.get('message-input');
    input.value = 'Nội dung đang nhập';
    state.suggestion.dispatch('click');
    state.history.resolve({ ok: true, json: async () => ({ status: 'success', messages: [] }) });
    await tick();
    state.post.reject(new Error('network'));
    await tick();
    assert.equal(input.value, 'Nội dung đang nhập');
    assert.equal(state.suggestion.disabled, false);
    assert.equal(state.elements.get('send-btn').disabled, false);
    assert.match(state.elements.get('chat-messages').children.at(-1).textContent, /Không thể kết nối/);
});

test('ordinary send button still sends the typed text', async () => {
    const state = setup();
    state.elements.get('message-input').value = 'Xin chào';
    state.elements.get('send-btn').dispatch('click', { type: 'click' });
    state.history.resolve({ ok: true, json: async () => ({ status: 'success', messages: [] }) });
    await tick();
    assert.deepEqual(JSON.parse(state.requests[1].options.body), { message: 'Xin chào' });
    assert.equal(state.elements.get('message-input').value, '');
    state.post.resolve({ ok: true, text: async () => JSON.stringify({ status: 'success', bot_message: 'Chào bạn' }) });
    await tick();
});
