(() => {
    const root = new URL(document.querySelector('.brand').href).pathname.replace(/\/$/, '');
    function previousPage() {
        const nav = window.navigation;
        const source = nav?.currentEntry
            ? nav.entries()[nav.currentEntry.index - 1]?.url
            : document.referrer;
        if (!source || source === location.href) return null;
        const url = new URL(source);
        if (url.origin !== location.origin || url.pathname === root + '/login') return null;
        return url.pathname === root || url.pathname.startsWith(root + '/') ? url : null;
    }

    function refresh() {
        const previous = previousPage();
        const home = document.querySelector('[data-home-back]');
        if (home) home.hidden = !previous;
        document.querySelectorAll('.page-return-button, [data-admin-back]').forEach(link => {
            link.dataset.fallback ??= link.href;
            link.href = previous?.href ?? link.dataset.fallback;
            if (link.classList.contains('page-return-button') && previous) {
                link.title = 'Kembali ke halaman sebelumnya';
                link.setAttribute('aria-label', link.title);
            }
        });
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank') return;
        if (link.matches('.page-return-button, [data-admin-back]')) {
            if (previousPage() && window.navigation?.canGoBack) {
                event.preventDefault();
                history.back();
            }
            return;
        }
        const dialog = link.closest('dialog.student-drawer[open]');
        if (dialog) history.replaceState({...history.state, studentDrawer: dialog.id}, '', location.href);
    });

    window.addEventListener('pageshow', event => {
        refresh();
        const id = history.state?.studentDrawer;
        if (!id) return;
        const {studentDrawer, ...rest} = history.state;
        history.replaceState(rest, '', location.href);
        if (event.persisted || performance.getEntriesByType('navigation')[0]?.type === 'back_forward') {
            const drawer = document.getElementById(id);
            if (drawer?.matches('dialog.student-drawer:not([open])')) drawer.showModal();
        }
    });
    document.addEventListener('admin:content-updated', refresh);
    refresh();
})();
