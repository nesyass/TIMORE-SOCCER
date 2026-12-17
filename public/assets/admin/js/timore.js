(() => {
    document.addEventListener('DOMContentLoaded', () => {
        function initializeContent(scope) {
            scope.querySelectorAll('[data-attendance-search]').forEach((section) => {
                const form = section.querySelector('[data-attendance-search-form]');
                const input = form.querySelector('input');
                const rows = section.querySelectorAll('[data-attendance-row]');
                form.hidden = false;
                function filterRows() {
                    const term = input.value.trim().toLocaleLowerCase('id');
                    let count = 0;
                    rows.forEach((row) => {
                        row.hidden = !row.querySelector('[data-attendance-name]').textContent.toLocaleLowerCase('id').includes(term);
                        if (!row.hidden) count++;
                    });
                    section.querySelector('[data-attendance-empty]').hidden = count !== 0;
                    section.querySelector('[data-attendance-results]').textContent = count + ' siswa ditemukan.';
                }
                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    filterRows();
                });
                input.addEventListener('input', filterRows);
            });

            const classNav = scope.querySelector('.student-class-nav');
            const selectedClass = classNav?.querySelector('[aria-current="page"]');
            if (selectedClass) {
                const navBounds = classNav.getBoundingClientRect();
                const tabBounds = selectedClass.getBoundingClientRect();
                if (tabBounds.right > navBounds.right) classNav.scrollLeft += tabBounds.right - navBounds.right;
            }

            initializeUploads(scope);
            initializeGroupPayment(scope);
        }

        const readyUploads = new WeakSet();
        function initializeUploads(scope) {
            scope.querySelectorAll('[data-upload]').forEach((area) => {
                if (readyUploads.has(area) || area.closest('dialog:not([open]):not([data-restore-form])')) return;
                readyUploads.add(area);
                const input = area.querySelector('input[type="file"]');
                const image = area.querySelector('img');
                const error = area.querySelector('[data-upload-error]');
                const original = image.getAttribute('src');
                const remove = area.querySelector('input[type="checkbox"]');
                const clear = area.querySelector('[data-upload-clear]');
                const acceptedTypes = input.accept.split(',');
                const fileTypeLabel = acceptedTypes.includes('application/pdf') ? 'JPG, PNG, WebP, atau PDF' : 'JPG, PNG, atau WebP';
                const storedLimit = Number(area.dataset.uploadStoredKb ?? 2048) * 1024;
                const sourceMb = Number(area.dataset.uploadSourceMb ?? 2);
                const edge = Number(area.dataset.uploadEdge ?? 0);
                const sizeLabel = bytes => new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(bytes / 1048576) + ' MB';
                const statusId = input.id + '-upload-feedback';
                error.id = statusId;
                input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), statusId].filter(Boolean).join(' '));
                let preview;
                let selected = 0;

                function renderPreview(file, message = '', state = 'error') {
                    if (preview) URL.revokeObjectURL(preview);
                    input.setCustomValidity(state === 'ready' ? '' : message);
                    if (message && state === 'error') input.setAttribute('aria-invalid', 'true');
                    else input.removeAttribute('aria-invalid');
                    error.classList.toggle('field-error', state === 'error');
                    error.classList.toggle('meta-count', state !== 'error');
                    error.textContent = message;
                    clear.hidden = !input.files.length;
                    preview = file?.type.startsWith('image/') ? URL.createObjectURL(file) : null;
                    if (preview && remove) remove.checked = false;
                    const source = preview ?? original;
                    if (source) image.src = source;
                    else image.removeAttribute('src');
                    image.hidden = !source;
                }

                async function updatePreview() {
                    const version = ++selected;
                    let file = input.files[0];
                    if (!file) { renderPreview(null); return; }
                    if (file.type && !acceptedTypes.includes(file.type)) {
                        renderPreview(null, `Format file belum didukung. Pilih ${fileTypeLabel}.`);
                        return;
                    }
                    if (file.size > sourceMb * 1024 * 1024) {
                        renderPreview(null, `Ukuran file ${sizeLabel(file.size)}. Batasnya ${sourceMb} MB. Kecilkan file atau pilih yang lain.`);
                        return;
                    }
                    if (!edge) { renderPreview(file, `File siap disimpan (${sizeLabel(file.size)}).`, 'ready'); return; }

                    const sourceSize = file.size;
                    renderPreview(null, `Menyiapkan foto ${sizeLabel(sourceSize)}. Tunggu sampai foto siap disimpan.`, 'processing');
                    const url = URL.createObjectURL(file);
                    try {
                        const photo = new Image();
                        photo.src = url;
                        await photo.decode();
                        if (version !== selected) return;
                        const longest = Math.max(photo.naturalWidth, photo.naturalHeight);
                        if (longest > edge || file.size > storedLimit) {
                            const canvas = document.createElement('canvas');
                            const scale = Math.min(1, edge / longest);
                            canvas.width = Math.max(1, Math.round(photo.naturalWidth * scale));
                            canvas.height = Math.max(1, Math.round(photo.naturalHeight * scale));
                            const context = canvas.getContext('2d');
                            context.drawImage(photo, 0, 0, canvas.width, canvas.height);
                            const encode = (type, quality) => new Promise(resolve => canvas.toBlob(resolve, type, quality));
                            let mime = 'image/webp';
                            let resized;
                            for (const quality of [0.86, 0.72, 0.55]) {
                                resized = await encode(mime, quality);
                                if (version !== selected) return;
                                if (mime === 'image/webp' && resized?.type !== mime) {
                                    mime = 'image/jpeg';
                                    context.globalCompositeOperation = 'destination-over';
                                    context.fillStyle = '#fff';
                                    context.fillRect(0, 0, canvas.width, canvas.height);
                                    resized = await encode(mime, quality);
                                }
                                if (version !== selected) return;
                                if (resized?.type === mime && resized.size <= storedLimit) break;
                            }
                            if (!resized || resized.type !== mime || resized.size > storedLimit) {
                                throw new Error('Unable to compress photo');
                            }
                            file = new File([resized], mime === 'image/webp' ? 'foto.webp' : 'foto.jpg', {type: mime});
                            const transfer = new DataTransfer();
                            transfer.items.add(file);
                            input.files = transfer.files;
                        }
                        const message = file.size !== sourceSize
                            ? `Foto siap disimpan. Ukuran diperkecil dari ${sizeLabel(sourceSize)} menjadi ${sizeLabel(file.size)}.`
                            : `Foto siap disimpan (${sizeLabel(file.size)}).`;
                        renderPreview(file, message, 'ready');
                    } catch {
                        if (version === selected) renderPreview(null, 'Foto tidak bisa disiapkan. Coba foto lain atau pilih JPG, PNG, atau WebP maksimal 2 MB.');
                    } finally {
                        URL.revokeObjectURL(url);
                    }
                }

                input.addEventListener('change', updatePreview);
                clear.addEventListener('click', () => {
                    input.value = '';
                    updatePreview();
                    input.focus();
                });
                area.addEventListener('dragover', (event) => {
                    if (!event.dataTransfer.types.includes('Files')) return;
                    event.preventDefault();
                    area.classList.add('drag-over');
                });
                area.addEventListener('dragleave', (event) => {
                    if (!area.contains(event.relatedTarget)) area.classList.remove('drag-over');
                });
                area.addEventListener('drop', (event) => {
                    event.preventDefault();
                    area.classList.remove('drag-over');
                    if (event.dataTransfer.files.length !== 1) {
                        error.textContent = 'Seret satu file saja.';
                        return;
                    }
                    input.files = event.dataTransfer.files;
                    updatePreview();
                });
            });

        }

        function initializeGroupPayment(scope) {
            const groupPayment = scope.querySelector('[data-dues-group]');
            if (groupPayment) {
                const total = groupPayment.querySelector('[data-dues-total]');
                const updateTotal = () => {
                    const cents = [...groupPayment.querySelectorAll('[data-dues-amount]:checked')]
                        .reduce((sum, input) => sum + Number(input.dataset.duesAmount), 0);
                    total.textContent = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', minimumFractionDigits: 0}).format(cents / 100);
                };
                groupPayment.addEventListener('change', updateTotal);
                updateTotal();
            }

        }

        initializeContent(document);
        document.addEventListener('admin:content-updated', (event) => initializeContent(event.detail));

        if (document.querySelector('[data-admin-content]')) {
            let openMenu;
            const gap = 8;
            function positionMenu() {
                const panel = openMenu?.querySelector('.action-menu-panel');
                if (!panel || !openMenu.isConnected) return;
                const trigger = openMenu.querySelector('summary').getBoundingClientRect();
                const viewport = document.documentElement;
                const table = openMenu.closest('.table-wrap')?.getBoundingClientRect();
                if (trigger.bottom <= Math.max(0, table?.top ?? 0) ||
                    trigger.top >= Math.min(viewport.clientHeight, table?.bottom ?? Infinity) ||
                    trigger.right <= Math.max(0, table?.left ?? 0) ||
                    trigger.left >= Math.min(viewport.clientWidth, table?.right ?? Infinity)) {
                    openMenu.open = false;
                    return;
                }
                panel.classList.add('is-positioned');
                const above = Math.max(0, trigger.top - gap * 2);
                const below = Math.max(0, viewport.clientHeight - trigger.bottom - gap * 2);
                const naturalHeight = panel.scrollHeight + panel.offsetHeight - panel.clientHeight;
                const opensUp = naturalHeight > below && above > below;
                const height = opensUp ? above : below;
                const left = Math.max(gap, Math.min(trigger.right - panel.offsetWidth, viewport.clientWidth - panel.offsetWidth - gap));
                panel.style.setProperty('--menu-height', `${height}px`);
                panel.style.setProperty('--menu-left', `${left}px`);
                panel.style.setProperty('--menu-top', `${opensUp ? trigger.top - gap - panel.offsetHeight : trigger.bottom + gap}px`);
            }

            document.addEventListener('toggle', (event) => {
                const menu = event.target;
                if (!menu.matches('[data-admin-menu]')) return;
                const panel = menu.querySelector('.action-menu-panel');
                // Keep the dropdown above scrolling tables and transformed rows.
                if (panel?.showPopover && menu.isConnected) {
                    panel.popover = 'manual';
                    if (menu.open) panel.showPopover();
                    else panel.hidePopover();
                }
                if (menu.open) {
                    if (openMenu && openMenu !== menu) openMenu.open = false;
                    openMenu = menu;
                    positionMenu();
                } else {
                    panel?.classList.remove('is-positioned');
                    if (openMenu === menu) openMenu = undefined;
                }
            }, true);
            document.addEventListener('click', (event) => {
                if (!openMenu?.open) return;
                if (!openMenu.contains(event.target) || event.target.closest('.action-menu-panel :is(a,button)')) {
                    openMenu.open = false;
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                const dialog = event.target.closest('dialog');
                const menu = openMenu?.open && openMenu.closest('dialog') === dialog ? openMenu : null;
                if (!menu) return;
                if (menu.contains(event.target)) menu.querySelector('summary').focus();
                menu.open = false;
                event.preventDefault();
            });
            let frame;
            function schedulePosition() {
                if (!openMenu?.open || frame) return;
                frame = requestAnimationFrame(() => {
                    frame = null;
                    positionMenu();
                });
            }
            window.addEventListener('resize', schedulePosition);
            document.addEventListener('scroll', schedulePosition, { capture: true, passive: true });
        }

        let pendingForm = null;
        const submitStatus = document.createElement('div');
        submitStatus.className = 'sr-only';
        submitStatus.setAttribute('role', 'status');
        document.body.append(submitStatus);

        document.addEventListener('click', async (event) => {
            const finishAccess = event.target.closest('[data-finish-student-access]');
            if (finishAccess) {
                finishAccess.closest('[data-student-access]')?.remove();
                document.getElementById('main-content')?.focus();
                return;
            }
            if (event.target.closest('[data-close-dialog]')) event.target.closest('dialog')?.close();
            const opener = event.target.closest('[data-open-dialog]');
            if (opener) {
                const dialog = document.getElementById(opener.dataset.openDialog);
                if (dialog) {
                    dialog.showModal();
                    initializeUploads(dialog);
                }
            }
            const repeatButton = event.target.closest('[data-add-repeat], [data-remove-repeat]');
            if (repeatButton) {
                const field = repeatButton.closest('[data-repeat]');
                const items = field.querySelector('[data-repeat-items]');
                const add = field.querySelector('[data-add-repeat]');
                const status = field.querySelector('[data-repeat-feedback]');
                if (repeatButton === add) {
                    if (items.children.length >= 10) return;
                    const row = field.querySelector('template').content.cloneNode(true);
                    const next = Number(field.dataset.next);
                    field.dataset.next = String(next + 1);
                    row.querySelectorAll('[id], [for], [name]').forEach((element) => {
                        for (const attribute of ['id', 'for', 'name']) {
                            const value = element.getAttribute(attribute);
                            if (value?.includes('__ROW__')) element.setAttribute(attribute, value.replace('__ROW__', String(next)));
                        }
                    });
                    const firstInput = row.querySelector('input, select');
                    items.append(row);
                    firstInput.focus();
                    status.textContent = 'Baris ditambahkan.';
                } else {
                    const current = repeatButton.closest('[data-repeat-item]');
                    const next = current.nextElementSibling ?? current.previousElementSibling;
                    current.remove();
                    add.disabled = false;
                    (next?.querySelector('input, select') ?? add).focus();
                    status.textContent = 'Baris dihapus.';
                }
                [...items.children].forEach((row, index) => {
                    row.querySelectorAll('[data-repeat-ordinal]').forEach((label) => { label.textContent = index + 1; });
                });
                add.disabled = items.children.length >= 10;
            }
            const copy = event.target.closest('[data-copy-text]');
            if (copy) {
                const field = document.getElementById(copy.dataset.copyText);
                const feedback = copy.parentElement.querySelector('[data-copy-status]');
                if (!field || !feedback) return;
                try {
                    await navigator.clipboard.writeText(field.value);
                    feedback.textContent = copy.dataset.copyFeedback || 'Akses disalin.';
                } catch {
                    field.classList.remove('sr-only');
                    field.focus();
                    field.select();
                    feedback.textContent = 'Teks dipilih. Salin dari perangkatmu.';
                }
            }
        });

        document.querySelector('dialog[data-restore-form]')?.showModal();

        document.querySelector('dialog[open] [aria-invalid="true"]')?.focus();

        document.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            const form = event.target;
            if (form.dataset.submitting !== undefined) {
                event.preventDefault();
                return;
            }
            const confirmation = document.querySelector('#confirm-action');
            if (confirmation && form.hasAttribute('data-confirm-title') && form !== pendingForm) {
                event.preventDefault();
                const button = document.querySelector('#confirm-button');
                document.querySelector('#confirm-title').textContent = form.dataset.confirmTitle;
                document.querySelector('#confirm-description').textContent = form.dataset.confirmText;
                button.textContent = form.dataset.confirmAction;
                button.className = form.hasAttribute('data-confirm-danger') ? 'btn danger' : 'btn primary';
                pendingForm = form;
                confirmation.returnValue = '';
                confirmation.showModal();
                return;
            }

            if (!form.matches('.data-form, .login-card, .filters, .inline-filter, [data-confirm-title], .account-menu form, [data-submit-once]')) return;
            form.dataset.submitting = '';
            form.setAttribute('aria-busy', 'true');
            const button = event.submitter ?? form.querySelector('button[type="submit"]');
            if (button && !button.disabled && !button.name) {
                button.dataset.pendingSubmit = '';
                button.disabled = true;
                // Keep the label visible for fast responses.
                window.setTimeout(() => {
                    if (button.isConnected && button.disabled && form.hasAttribute('data-submitting')) {
                        button.dataset.submitting = '';
                    }
                }, 220);
            }
            submitStatus.textContent = form.method === 'get' ? 'Memuat hasil…' : 'Memproses…';
        });

        document.addEventListener('close', (event) => {
            if (event.target.id !== 'confirm-action') return;
            if (event.target.returnValue === 'confirm') pendingForm?.requestSubmit(pendingForm.querySelector('button[type="submit"]'));
            pendingForm = null;
        }, true);

        window.addEventListener('pageshow', () => {
            submitStatus.textContent = '';
        });

        // Toast notifications: auto-dismiss after a few seconds.
        document.addEventListener('click', event => {
            const close = event.target.closest('[data-toast-close]');
            if (!close) return;
            close.closest('[data-toast]')?.remove();
            document.getElementById('main-content')?.focus({ preventScroll: true });
        });
    });

    let destination;
    function clearDestination() {
        if (destination) destination.removeAttribute('data-navigating');
        destination = null;
    }
    window.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('.admin-nav a, .account-menu a, .settings-groups a, .page-heading a, .tabs a');
        if (!link || link.target || link.hasAttribute('download') || link.origin !== location.origin || link.hash) return;
        clearDestination();
        destination = link;
        link.dataset.navigating = '';
        window.setTimeout(() => {
            if (destination === link) clearDestination();
        }, 8000);
    });
    window.addEventListener('pageshow', clearDestination);
    window.addEventListener('pagehide', () => {
        clearDestination();
        document.querySelector('[data-student-access]')?.remove();
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-submitting]').forEach((element) => {
            if (element instanceof HTMLButtonElement) element.disabled = false;
            if (element instanceof HTMLFormElement) {
                element.querySelectorAll('[data-pending-submit]').forEach(button => {
                    button.disabled = false;
                    delete button.dataset.pendingSubmit;
                });
            }
            element.removeAttribute('aria-busy');
            delete element.dataset.submitting;
        });
    });

    document.addEventListener('DOMContentLoaded', () => {
        const drawer = document.querySelector('#navigation-drawer');
        const launcher = document.querySelector('#navigation-launcher');
        if (!drawer || !launcher) return;
        const breakpoint = window.matchMedia('(min-width: 1024px)');
        launcher.addEventListener('click', () => {
            drawer.showModal();
            launcher.setAttribute('aria-expanded', 'true');
            document.body.classList.add('drawer-open');
        });
        drawer.addEventListener('click', (event) => {
            if (event.target === drawer || event.target.closest('a[href]')) drawer.close();
        });
        drawer.addEventListener('close', () => {
            launcher.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('drawer-open');
            launcher.focus();
        });
        breakpoint.addEventListener('change', () => { if (breakpoint.matches) drawer.close(); });
    });
})();
