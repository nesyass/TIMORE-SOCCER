(() => {
    const root = new URL(document.querySelector('.brand').href).pathname.replace(/\/$/, '');
    const destinations = {
        '': 'Beranda', dashboard: 'Beranda', settings: 'Pengaturan', students: 'Siswa',
        registrations: 'Pendaftaran', schedules: 'Latihan', dues: 'Pembayaran', tournaments: 'Turnamen',
        'payment-instructions': 'Instruksi pembayaran', 'payment-settings': 'Metode pembayaran'
    };
    function previousPage() {
        const nav = window.navigation;
        const source = nav?.currentEntry
            ? nav.entries()[nav.currentEntry.index - 1]?.url
            : document.referrer;
        if (!source || source === location.href) return null;
        const url = new URL(source);
        if (url.origin !== location.origin || url.pathname === root + '/login' || url.pathname === location.pathname) return null;
        return url.pathname === root || url.pathname.startsWith(root + '/') ? url : null;
    }

    function refresh() {
        const previous = previousPage();
        const home = document.querySelector('[data-home-back]');
        if (home) home.hidden = !previous;
        document.querySelectorAll('.page-return-button, [data-admin-back]').forEach(link => {
            link.dataset.fallback ??= link.href;
            link.href = previous?.href ?? link.dataset.fallback;
            if (link.classList.contains('page-return-button')) {
                const path = link.pathname.slice(root.length + 1);
                const leaf = path.split('/').pop();
                const name = path === 'students' && previous && /\/(details|attendance|history)$/.test(location.pathname)
                    ? 'Profil siswa' : /^tournaments\/\d+$/.test(path) ? 'Detail turnamen' : destinations[leaf];
                const label = link.querySelector('span') ?? link.appendChild(document.createElement('span'));
                label.textContent = name ?? 'Sebelumnya';
                link.title = name ? 'Kembali ke ' + name : 'Kembali ke halaman sebelumnya';
                link.setAttribute('aria-label', link.title);
            }
        });
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank') return;
        if (link.matches('.page-return-button, [data-admin-back]')) {
            const canReturn = window.navigation?.canGoBack ?? (history.length > 1);
            if (previousPage() && canReturn) {
                event.preventDefault();
                history.back();
            }
            return;
        }
        const dialog = link.closest('dialog.student-drawer[open]');
        if (dialog) history.replaceState({...history.state, studentDrawer: dialog.id, studentLink: link.href}, '', location.href);
    });

    window.addEventListener('pageshow', event => {
        refresh();
        const id = history.state?.studentDrawer;
        if (!id) return;
        const {studentDrawer, studentLink, ...rest} = history.state;
        history.replaceState(rest, '', location.href);
        if (event.persisted || performance.getEntriesByType('navigation')[0]?.type === 'back_forward') {
            const drawer = document.getElementById(id);
            if (!drawer?.matches('dialog.student-drawer')) return;
            if (!drawer.open) drawer.showModal();
            Array.from(drawer.querySelectorAll('a[href]')).find(link => link.href === studentLink)?.focus();
        }
    });
    document.addEventListener('admin:content-updated', refresh);
    refresh();
})();
