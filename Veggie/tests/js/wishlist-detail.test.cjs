const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/clients/js/custom.js'), 'utf8');
const start = script.indexOf('    $(document).on("click", ".add-to-wishlist"');
const end = script.indexOf('    //Xóa sản phẩm khỏi wishlist', start);
assert.ok(start >= 0 && end > start, 'Không tìm thấy xử lý nút yêu thích');
const handlerSource = script.slice(start, end);

function setup() {
    const document = {};
    const shown = [];
    const alerts = [];
    let handler;
    let request;
    function $(target) {
        if (target === document) return { on(event, selector, callback) { handler = callback; } };
        if (target === 'meta[name="csrf-token"]') return { attr: () => 'csrf-token' };
        return { data: () => target.id };
    }
    $.ajaxSetup = () => {};
    $.ajax = options => { request = options; };
    vm.runInNewContext(handlerSource, {
        $, document, alert: message => alerts.push(message),
        hideClientModal() {}, showClientModal: selector => shown.push(selector),
    });
    handler.call({ id: 42 }, { preventDefault() {} });
    return { request, shown, alerts };
}

test('wishlist shows success only after the server confirms the add', () => {
    const state = setup();
    assert.equal(state.request.url, '/wishlist/add');
    assert.equal(state.request.data.product_id, 42);
    assert.equal(state.request.dataType, 'json');
    assert.deepEqual(state.shown, []);
    state.request.success({ status: true });
    assert.deepEqual(state.shown, ['#liton_wishlist_modal-42']);
});

test('wishlist never shows a success modal on failure or a login redirect', () => {
    const rejected = setup();
    rejected.request.success({ status: false, message: 'Không thể thêm' });
    assert.deepEqual(rejected.shown, []);
    assert.deepEqual(rejected.alerts, ['Không thể thêm']);

    const loggedOut = setup();
    loggedOut.request.error({ status: 200 }, 'parsererror');
    assert.deepEqual(loggedOut.shown, []);
    assert.match(loggedOut.alerts[0], /đăng nhập/);
});
