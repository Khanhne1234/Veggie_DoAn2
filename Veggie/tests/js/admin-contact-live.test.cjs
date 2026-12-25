const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('an externally replied contact disables sending but preserves the draft', async () => {
    let replied = false;
    let interval;
    let sending = false;
    const editor = { value: 'Nội dung đang soạn', setData(value) { this.value = value; } };
    const item = {
        dataset: { id: '8' },
        querySelector: () => ({ style: { setProperty() {} } }),
    };
    const list = {
        dataset: { liveContacts: '/admin/contacts/live' },
        querySelectorAll: () => [item], querySelector: () => item,
    };
    const selected = { dataset: { selectedContactId: '8' } };
    const compose = { hidden: false, style: { display: 'inline-block' } };
    const send = { dataset: {}, disabled: false, getAttribute: () => sending ? 'true' : null };
    const notices = [{ hidden: true }, { hidden: true }];
    const document = {
        hidden: false,
        querySelector: selector => ({
            '[data-live-contacts]': list, '.mail_view': selected,
            '#compose': compose, '.send-reply-contact': send,
        }[selector]),
        querySelectorAll: () => notices,
        addEventListener() {},
    };
    const window = { setInterval: callback => { interval = callback; }, CKEDITOR: { instances: { 'editor-contact': editor } } };
    const fetch = async () => ({
        ok: true, redirected: false, headers: { get: () => 'application/json' },
        json: async () => ({ contacts: [{ id: 8, name: 'Khách', email: 'a@example.test',
            message: 'Xin chào', is_replied: replied }] }),
    });
    const source = fs.readFileSync(path.join(__dirname, '../../public/assets/admin/js/contact-live.js'), 'utf8');
    vm.runInNewContext(source, { document, window, fetch });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(send.disabled, false);

    replied = true;
    await interval();
    assert.equal(send.disabled, true);
    assert.equal(send.dataset.contactReplied, '1');
    assert.equal(compose.hidden, true);
    assert.equal(compose.style.display, 'none');
    assert.equal(notices.every(notice => !notice.hidden), true);
    assert.equal(editor.value, 'Nội dung đang soạn');

    replied = false;
    sending = true;
    await interval();
    assert.equal(send.disabled, true, 'a request already in flight must stay disabled');
    assert.equal(compose.style.display, '');
    assert.equal(editor.value, 'Nội dung đang soạn');
});
