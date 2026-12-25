(() => {
    const list = document.querySelector('[data-live-contacts]');
    if (!list) return;

    let busy = false;
    let stopped = false;
    const createItem = (contact) => {
        const item = document.createElement('a');
        item.href = 'javascript:void(0)';
        item.className = 'contact-item';
        const row = document.createElement('div');
        row.className = 'mail_list';
        const left = document.createElement('div');
        left.className = 'left';
        const dot = document.createElement('i');
        dot.className = 'fa fa-circle';
        left.appendChild(dot);
        const right = document.createElement('div');
        right.className = 'right';
        const heading = document.createElement('h3');
        heading.append(document.createTextNode(contact.name));
        const date = document.createElement('small');
        date.textContent = contact.created_at;
        heading.appendChild(date);
        const preview = document.createElement('p');
        preview.textContent = contact.message.length > 50 ? contact.message.slice(0, 50) + '...' : contact.message;
        right.append(heading, preview);
        row.append(left, right);
        item.appendChild(row);
        return item;
    };

    async function refresh() {
        if (busy || stopped || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(list.dataset.liveContacts, {
                headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store'
            });
            if (response.status === 401 || response.status === 403 || response.redirected) {
                stopped = true;
                return;
            }
            if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const data = await response.json();
            if (!Array.isArray(data.contacts)) return;
            const existing = new Map(Array.from(list.querySelectorAll('.contact-item'), el => [el.dataset.id, el]));
            let lastItem = null;
            for (const contact of data.contacts) {
                const id = String(contact.id);
                let item = existing.get(id);
                if (!item) {
                    item = createItem(contact);
                }
                if (lastItem) lastItem.after(item);
                else {
                    const first = list.querySelector('.contact-item');
                    if (first && first !== item) first.before(item);
                    else if (!first) list.appendChild(item);
                }
                lastItem = item;
                item.dataset.id = id;
                item.dataset.name = contact.name;
                item.dataset.email = contact.email;
                item.dataset.message = contact.message;
                item.dataset.is_replied = contact.is_replied ? '1' : '0';
                // jQuery caches .data(), so update its cache too.
                if (window.jQuery) window.jQuery(item).data({ id: contact.id, name: contact.name, email: contact.email, message: contact.message, is_replied: contact.is_replied ? 1 : 0 });
                item.querySelector('.fa-circle')?.style.setProperty('color', contact.is_replied ? 'green' : 'red', 'important');
                const selected = document.querySelector('.mail_view');
                if (selected && selected.dataset.selectedContactId === id) {
                    document.querySelectorAll('[data-live-contact-replied]').forEach(notice => { notice.hidden = !contact.is_replied; });
                    const compose = document.querySelector('#compose');
                    if (compose) {
                        compose.hidden = contact.is_replied;
                        compose.style.display = contact.is_replied ? 'none' : '';
                    }
                    const send = document.querySelector('.send-reply-contact');
                    if (send) {
                        send.dataset.contactReplied = contact.is_replied ? '1' : '0';
                        send.disabled = contact.is_replied || send.getAttribute('aria-busy') === 'true';
                    }
                }
            }
        } catch (_) {
            // Keep the current list and retry after a temporary network error.
        } finally {
            busy = false;
        }
    }
    window.setInterval(refresh, 5000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    refresh();
})();
