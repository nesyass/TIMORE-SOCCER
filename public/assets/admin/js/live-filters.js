(() => {
    const root = document.querySelector('[data-admin-content]');
    const filterSelector = 'form[data-auto-filter]';
    if (!root?.querySelector(filterSelector + ', .pagination[data-live-filter-links]')) return;
    const resultsSelector = root.querySelector(filterSelector) ? filterSelector : '.pagination[data-live-filter-links]';

    const status = document.createElement('div');
    status.className = 'sr-only';
    status.setAttribute('role', 'status');
    root.before(status);

    let displayedUrl = new URL(location.href);
    let timer;
    let pending;

    function cancelPending() {
        clearTimeout(timer);
        pending?.abort();
        pending = null;
        root.removeAttribute('aria-busy');
    }

    function filterUrl(form) {
        const url = new URL(form.action);
        const forms = Array.from(root.querySelectorAll(filterSelector)).filter((item) => item.action === form.action);

        // Hidden fields carry context for ordinary GET requests. Visible controls take precedence
        // when two filter forms share an endpoint, such as the month and the status filters.
        forms.forEach((item) => {
            Array.from(item.elements).filter((field) => field.type === 'hidden' && field.name && field.value)
                .forEach((field) => url.searchParams.set(field.name, field.value));
        });
        forms.forEach((item) => {
            const data = new FormData(item);
            Array.from(item.elements).filter((field) => field.type !== 'hidden' && field.name)
                .forEach((field) => {
                    const value = data.get(field.name)?.trim();
                    if (value) url.searchParams.set(field.name, value);
                    else url.searchParams.delete(field.name);
                });
        });

        return url;
    }

    function restoreFilters() {
        root.querySelectorAll(filterSelector).forEach((form) => form.reset());
    }

    function restoreFocus(active) {
        if (!active?.id) return;
        const next = document.getElementById(active.id);
        if (!next) return;

        if (active.type === 'search' && next.value === active.value.trim()) {
            next.value = active.value;
            next.setSelectionRange(active.selectionStart, active.selectionEnd);
        }
        next.focus({ preventScroll: true });
    }

    async function update(url, fromHistory = false, sourceLink = null) {
        if (!fromHistory && pending?.url === url.href) return;
        cancelPending();
        if (!fromHistory && url.href === displayedUrl.href) {
            if (sourceLink) restoreFilters();
            status.textContent = '';
            return;
        }
        const controller = new AbortController();
        controller.url = url.href;
        pending = controller;
        root.setAttribute('aria-busy', 'true');
        status.className = 'sr-only';
        status.textContent = 'Memuat hasil filter.';

        try {
            const response = await fetch(url, {
                signal: controller.signal, cache: 'no-store', headers: { 'X-Admin-Filter': '1' }
            });
            if (!response.ok) throw new Error('Filter request failed');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = html.querySelector('[data-admin-content]');
            if (controller.signal.aborted) return;

            const changedAttendance = Array.from(root.querySelectorAll('[data-attendance-entry] input[type="radio"]'))
                .some((field) => field.checked !== field.defaultChecked);
            if (root.querySelector('dialog[open]') || (changedAttendance &&
                !window.confirm('Perubahan presensi belum disimpan. Lanjutkan mengganti filter?'))) {
                restoreFilters();
                if (fromHistory) history.pushState(null, '', displayedUrl);
                status.textContent = 'Filter belum diubah.';
                return;
            }

            if (response.redirected || !fresh?.querySelector(resultsSelector)) {
                location.assign(response.url || url);
                return;
            }
            const active = document.activeElement;
            const filterLink = sourceLink ?? active?.closest('[data-live-filter-links] a');
            const pagination = filterLink?.closest('.pagination');
            const tabs = filterLink?.closest('[data-live-filter-links]');
            const scrollLeft = tabs?.scrollLeft;
            root.replaceChildren(...fresh.childNodes);
            if (!fromHistory && url.href !== displayedUrl.href) history.pushState(null, '', url);
            displayedUrl = url;
            document.dispatchEvent(new CustomEvent('admin:content-updated', { detail: root }));

            if (filterLink) {
                const link = Array.from(root.querySelectorAll('[data-live-filter-links] a')).find((item) => item.href === filterLink.href);
                if (link) {
                    link.focus({ preventScroll: true });
                    if (scrollLeft) link.closest('[data-live-filter-links]').scrollLeft = scrollLeft;
                }
                else root.closest('main').focus({ preventScroll: true });
            } else {
                restoreFocus(active);
            }
            if (pagination) root.scrollIntoView({ block: 'start', behavior: 'instant' });
            status.textContent = 'Hasil filter diperbarui.';
        } catch {
            if (!controller.signal.aborted) {
                restoreFilters();
                if (fromHistory) history.pushState(null, '', displayedUrl);
                status.className = 'alert error';
                status.textContent = 'Hasil filter gagal dimuat. Coba pilih kembali.';
            }
        } finally {
            if (pending === controller) {
                pending = null;
                root.removeAttribute('aria-busy');
            }
        }
    }

    function apply(form) {
        if (!form.checkValidity()) return;
        const url = filterUrl(form);
        if (form.dataset.autoFilter === 'navigate') {
            location.assign(url);
        } else {
            update(url);
        }
    }

    function search(event) {
        const field = event.target;
        const form = field.closest(filterSelector);
        if (field.type !== 'search' || !form || event.isComposing) return;
        cancelPending();
        if (field.value.trim()) timer = setTimeout(() => apply(form), 200);
        else apply(form);
    }

    root.addEventListener('input', search);
    root.addEventListener('compositionend', search);
    root.addEventListener('change', (event) => {
        const field = event.target;
        const form = field.closest(filterSelector);
        if (form && field.type !== 'search') {
            cancelPending();
            apply(form);
        }
    });
    root.addEventListener('submit', (event) => {
        if (!event.target.matches(filterSelector)) return;
        event.preventDefault();
        event.stopPropagation();
        cancelPending();
        apply(event.target);
    });
    root.addEventListener('click', (event) => {
        const link = event.target.closest('[data-live-filter-links] a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || url.pathname !== displayedUrl.pathname || url.hash) return;

        if (!link.closest('.pagination')) {
            const term = root.querySelector('form[data-auto-filter] input[name="q"]')?.value.trim();
            if (term) url.searchParams.set('q', term);
            else url.searchParams.delete('q');
        }
        event.preventDefault();
        update(url, false, link);
    });
    window.addEventListener('popstate', () => {
        const url = new URL(location.href);
        if (url.pathname === displayedUrl.pathname) update(url, true);
    });
})();
