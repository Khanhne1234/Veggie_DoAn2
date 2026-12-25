/* Read-only list refresh. Forms, open menus and unsaved category edits stay intact. */
$(function () {
    const endpoint = document.body.dataset.adminLiveFragmentUrl;
    if (!endpoint) return;
    let checking = false;
    let submittingUntil = 0;
    let dashboardContent = null;

    document.addEventListener('submit', () => { submittingUntil = Date.now() + 10000; }, true);
    document.addEventListener('input', markCategoryDirty, true);
    document.addEventListener('change', markCategoryDirty, true);
    function markCategoryDirty(event) {
        const modal = event.target.closest && event.target.closest('.modal[id^="modalUpdate-"]');
        if (modal) modal.dataset.liveDirty = '1';
    }

    function hasActiveEditor(element) {
        const focused = document.activeElement;
        return focused && element.contains(focused) && /^(INPUT|TEXTAREA|SELECT)$/.test(focused.tagName);
    }

    function syncNavigation(source) {
        const parsed = new DOMParser().parseFromString(source, 'text/html');
        for (const name of ['contacts', 'notifications']) {
            const current = document.querySelector('[data-admin-nav-live="' + name + '"]');
            const incoming = parsed.querySelector('[data-admin-nav-live="' + name + '"]');
            if (!current || !incoming) continue;
            const badge = current.querySelector('.badge');
            const freshBadge = incoming.querySelector('.badge');
            if (badge && freshBadge) badge.textContent = freshBadge.textContent;
            const toggle = current.querySelector('[data-toggle="dropdown"]');
            const menu = current.querySelector('.dropdown-menu');
            const freshMenu = incoming.querySelector('.dropdown-menu');
            if (menu && freshMenu && !menu.classList.contains('show') && toggle?.getAttribute('aria-expanded') !== 'true'
                && !current.contains(document.activeElement) && menu.innerHTML !== freshMenu.innerHTML) {
                menu.replaceChildren(...Array.from(freshMenu.childNodes, node => document.importNode(node, true)));
            }
        }
    }

    function rewritePagination(region) {
        region.querySelectorAll('.pagination a[href]').forEach(link => {
            const url = new URL(link.href, window.location.origin);
            url.pathname = window.location.pathname;
            link.href = url.toString();
        });
    }

    function syncRegion(parsed) {
        const current = document.querySelector('[data-admin-live-region]');
        const fresh = parsed.querySelector('[data-admin-live-region]');
        if (!current || !fresh || hasActiveEditor(current)) return;
        rewritePagination(fresh);
        if (current.dataset.adminLiveRegion === 'dashboard') {
            const content = fresh.innerHTML;
            if (dashboardContent === content) return;
            dashboardContent = content;
            window.dispatchEvent(new Event('admin-dashboard-before-refresh'));
            current.replaceChildren(...Array.from(fresh.childNodes, node => document.importNode(node, true)));
            window.dispatchEvent(new Event('admin-dashboard-refreshed'));
            return;
        }
        if (current.innerHTML !== fresh.innerHTML) {
            current.replaceChildren(...Array.from(fresh.childNodes, node => document.importNode(node, true)));
        }
    }

    function syncCategoryModal(parsed, id) {
        const modalId = 'modalUpdate-' + id.replace('category-row-', '');
        const incoming = parsed.getElementById(modalId);
        if (!incoming) return;
        const existing = document.getElementById(modalId);
        if (!existing) {
            document.body.appendChild(document.importNode(incoming, true));
        } else if (!existing.classList.contains('show') && existing.dataset.liveDirty !== '1'
            && !hasActiveEditor(existing) && existing.outerHTML !== incoming.outerHTML) {
            existing.replaceWith(document.importNode(incoming, true));
        }
    }

    function syncTable(parsed) {
        const table = document.querySelector('[data-admin-live-table]');
        const source = parsed.querySelector('[data-admin-live-table]');
        if (!table || !source || hasActiveEditor(table) || document.querySelector('.modal.show')) return;
        const api = $.fn.DataTable && $.fn.DataTable.isDataTable(table) ? $(table).DataTable() : null;
        const nodes = api ? api.rows().nodes().toArray() : Array.from(table.querySelectorAll('tbody tr[id]'));
        const current = new Map(nodes.filter(row => row.id).map(row => [row.id, row]));
        const incoming = new Map(Array.from(source.querySelectorAll('tbody tr[id]'), row => [row.id, row]));
        let changed = false;
        for (const [id, row] of incoming) {
            const old = current.get(id);
            if (!old) {
                const imported = document.importNode(row, true);
                if (api) api.row.add(imported); else table.tBodies[0].appendChild(imported);
                changed = true;
            } else {
                Array.from(row.cells).forEach((cell, index) => {
                    if (!old.cells[index] || old.cells[index].innerHTML.trim() === cell.innerHTML.trim()) return;
                    if (api) api.cell(old, index).data(cell.innerHTML); else old.cells[index].innerHTML = cell.innerHTML;
                    changed = true;
                });
            }
            if (table.dataset.adminLiveTable === 'categories') syncCategoryModal(parsed, id);
        }
        for (const [id, row] of current) {
            if (incoming.has(id)) continue;
            if (api) api.row(row).remove(); else row.remove();
            if (table.dataset.adminLiveTable === 'categories') {
                const modal = document.getElementById('modalUpdate-' + id.replace('category-row-', ''));
                if (modal && modal.dataset.liveDirty !== '1' && !modal.classList.contains('show')) modal.remove();
            }
            changed = true;
        }
        if (api && changed) api.draw(false);
    }

    async function poll() {
        if (checking || window.adminLivePolling || document.hidden || Date.now() < submittingUntil || $.active) return;
        checking = true;
        window.adminLivePolling = true;
        try {
            const response = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!response.ok || response.redirected || !(response.headers.get('content-type') || '').includes('application/json')) return;
            const data = await response.json();
            if (typeof data.navigation === 'string') syncNavigation(data.navigation);
            if (typeof data.content === 'string' && Date.now() >= submittingUntil && !$.active) {
                const parsed = new DOMParser().parseFromString(data.content, 'text/html');
                syncRegion(parsed);
                syncTable(parsed);
            }
        } catch (_) {
            // Keep existing content on connection or session errors.
        } finally {
            checking = false;
            window.adminLivePolling = false;
        }
    }

    window.addEventListener('admin-list-changed', poll);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    window.setInterval(poll, 10000);
    poll();
});
