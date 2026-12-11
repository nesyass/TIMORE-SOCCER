(() => {
    const editor = document.getElementById('profile-photo-editor');
    if (!editor) return;

    const source = document.getElementById('profile-photo-source');
    const output = document.getElementById('profile-photo-output');
    const controls = document.getElementById('profile-photo-controls');
    const canvas = document.getElementById('profile-photo-canvas');
    const zoom = document.getElementById('profile-photo-zoom');
    const save = document.getElementById('profile-photo-save');
    const error = document.getElementById('profile-photo-error');
    const status = document.getElementById('profile-photo-status');
    const form = document.getElementById('profile-photo-form');
    const context = canvas.getContext('2d');
    const size = canvas.width;
    let image, opener, drag;
    let x = 0, y = 0, generation = 0;

    function showError(message) {
        error.textContent = message;
        error.hidden = !message;
        if (message) source.setAttribute('aria-invalid', 'true');
        else source.removeAttribute('aria-invalid');
    }

    function draw() {
        const scale = size / Math.min(image.naturalWidth, image.naturalHeight) * Number(zoom.value);
        const width = image.naturalWidth * scale;
        const height = image.naturalHeight * scale;
        const limitX = (width - size) / 2;
        const limitY = (height - size) / 2;
        x = Math.max(-limitX, Math.min(limitX, x));
        y = Math.max(-limitY, Math.min(limitY, y));
        context.fillStyle = '#fff';
        context.fillRect(0, 0, size, size);
        context.drawImage(image, (size - width) / 2 + x, (size - height) / 2 + y, width, height);
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-profile-photo-open]');
        if (!button) return;
        opener = button;
        editor.showModal();
    });
    document.getElementById('profile-photo-cancel').addEventListener('click', () => editor.close());
    editor.addEventListener('close', () => {
        generation++;
        source.value = '';
        output.value = '';
        image = drag = null;
        save.disabled = controls.hidden = true;
        showError('');
        status.textContent = '';
        opener?.focus();
    });

    source.addEventListener('change', async () => {
        const version = ++generation;
        const file = source.files[0];
        image = null;
        save.disabled = controls.hidden = true;
        showError('');
        status.textContent = '';
        if (!file) return;
        const sourceMb = Number(source.dataset.sourceMb);
        if (file.size > sourceMb * 1024 * 1024) {
            const size = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(file.size / 1048576);
            showError(`Ukuran foto ${size} MB. Batasnya ${sourceMb} MB. Kecilkan foto atau pilih yang lain.`);
            return;
        }
        if (file.type && !source.accept.split(',').includes(file.type)) {
            showError('Format file belum didukung. Pilih foto JPG, PNG, atau WebP.');
            return;
        }
        status.textContent = 'Menyiapkan pratinjau foto…';
        const url = URL.createObjectURL(file);
        try {
            const next = new Image();
            next.src = url;
            await next.decode();
            if (generation !== version) return;
            image = next;
            x = y = 0;
            zoom.value = '1';
            draw();
            save.disabled = controls.hidden = false;
            status.textContent = 'Pratinjau siap. Atur foto lalu simpan.';
        } catch {
            if (generation === version) {
                status.textContent = '';
                showError('Foto tidak bisa dibuka. Coba pilih file JPG, PNG, atau WebP lain.');
            }
        } finally {
            URL.revokeObjectURL(url);
        }
    });

    zoom.addEventListener('input', () => { if (image) draw(); });
    canvas.addEventListener('pointerdown', event => {
        if (!image || !event.isPrimary || event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        drag = {id: event.pointerId, x: event.clientX, y: event.clientY};
    });
    canvas.addEventListener('pointermove', event => {
        if (!image || drag?.id !== event.pointerId) return;
        const ratio = size / canvas.getBoundingClientRect().width;
        x += (event.clientX - drag.x) * ratio;
        y += (event.clientY - drag.y) * ratio;
        drag.x = event.clientX;
        drag.y = event.clientY;
        draw();
    });
    canvas.addEventListener('lostpointercapture', () => { drag = null; });
    canvas.addEventListener('keydown', event => {
        const movement = {ArrowUp: [0, -10], ArrowDown: [0, 10], ArrowLeft: [-10, 0], ArrowRight: [10, 0]}[event.key];
        if (!image || !movement) return;
        event.preventDefault();
        x += movement[0];
        y += movement[1];
        draw();
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!image || save.disabled) return;
        save.disabled = true;
        status.textContent = 'Menyiapkan dan mengunggah foto…';
        const version = generation;
        canvas.toBlob(blob => {
            if (version !== generation || !editor.open) return;
            try {
                if (!blob) throw new Error('Photo conversion failed');
                const files = new DataTransfer();
                files.items.add(new File([blob], 'foto-profil.jpg', {type: 'image/jpeg'}));
                output.files = files.files;
                form.submit();
            } catch {
                save.disabled = false;
                status.textContent = '';
                showError('Foto belum bisa disiapkan. Coba pilih ulang atau gunakan browser terbaru.');
            }
        }, 'image/jpeg', 0.88);
    });
})();
