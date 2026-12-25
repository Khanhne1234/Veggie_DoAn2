(() => {
    const list = document.querySelector('[data-categories-live-url]');
    if (!list) return;
    let pending = false;
    let lastSignature = null;

    function busy() {
        return document.hidden || !!document.querySelector('.modal.show')
            || list.contains(document.activeElement) || list.matches(':hover');
    }

    async function refresh() {
        if (pending || busy()) return;
        pending = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(list.dataset.categoriesLiveUrl, {
                headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal,
            });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const data = await response.json();
            if (!Array.isArray(data.categories) || busy() || data.categories.some(category => !category
                || !Number.isSafeInteger(category.id) || category.id < 1 || typeof category.name !== 'string')) return;
            const categories = data.categories;
            const active = list.querySelector('.category-filter.active');
            const activeId = active?.dataset.id || '';
            const signature = JSON.stringify([categories, activeId]);
            if (signature === lastSignature) return;

            const fragment = document.createDocumentFragment();
            const addCategory = (id, name, removed = false) => {
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = '#';
                link.className = 'category-filter' + (String(id) === activeId ? ' active' : '');
                link.dataset.id = String(id);
                link.textContent = name + (removed ? ' (đã xóa)' : '');
                const iconContainer = document.createElement('span');
                const icon = document.createElement('i');
                icon.className = 'fas fa-long-arrow-alt-right';
                iconContainer.appendChild(icon);
                link.appendChild(iconContainer);
                item.appendChild(link);
                fragment.appendChild(item);
            };
            categories.forEach(category => addCategory(category.id, category.name));
            if (activeId && !categories.some(category => String(category.id) === activeId)) {
                const name = active?.textContent.replace(/ \(đã xóa\)$/, '').trim() || 'Danh mục';
                addCategory(activeId, name, true);
            }
            list.replaceChildren(fragment);
            lastSignature = signature;
        } catch (_) {
            // Keep the current menu and retry on the next poll.
        } finally {
            clearTimeout(timeout);
            pending = false;
        }
    }
    window.setInterval(refresh, 5000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
