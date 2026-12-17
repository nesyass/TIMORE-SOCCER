<script>
(() => {
    const MAX_BYTES = {{ \App\Support\UploadLimits::STORED_KB }} * 1024;
    const REQUIRED_LABELS = {
        nama_siswa: 'Isi nama lengkap siswa.',
        tanggal_lahir: 'Isi tanggal lahir siswa.',
        program_usia: 'Pilih kelas usia.',
        nama_wali: 'Isi nama orang tua atau wali.',
        no_whatsapp: 'Isi nomor WhatsApp aktif.',
        nik: 'Isi NIK siswa (16 digit angka).',
        nomor_kk: 'Isi nomor kartu keluarga (16 digit angka).',
        tempat_lahir: 'Isi tempat lahir siswa.',
        asal_sekolah: 'Isi sekolah asal siswa.',
        nama_ayah: 'Isi nama lengkap ayah.',
        nama_ibu: 'Isi nama lengkap ibu.',
        hubungan_wali: 'Pilih hubungan kontak WhatsApp dengan siswa.',
        alamat: 'Isi alamat domisili lengkap.',
        dokumen_kk: 'Unggah kartu keluarga (wajib).',
        dokumen_akta: 'Unggah akta kelahiran (wajib).',
        receipt: 'Unggah bukti pembayaran (wajib).',
    };

    function normalizeWhatsApp(raw) {
        const value = raw.trim();
        if (!/^\+?[0-9][0-9 ()-]{7,20}$/.test(value)) return null;
        let digits = value.replace(/\D+/g, '');
        if (!digits) return null;
        if (!value.startsWith('+')) {
            if (digits.startsWith('00')) digits = digits.slice(2);
            else if (digits.startsWith('0')) digits = '62' + digits.slice(1);
            else if (digits.startsWith('8')) digits = '62' + digits;
        }
        return /^[1-9]\d{9,14}$/.test(digits) ? digits : null;
    }

    function validateField(input, form) {
        const name = input.name;
        if (!name) return '';

        if (input.type === 'file') {
            const file = input.files?.[0];
            if (!file) {
                return input.required ? (REQUIRED_LABELS[name] || 'Unggah dokumen yang wajib diisi.') : '';
            }
            const allowed = (input.accept || '').split(',').map(v => v.trim()).filter(Boolean);
            if (file.type && allowed.length && !allowed.includes(file.type)) {
                return 'Format file tidak didukung. Pilih file PDF, JPG, PNG, atau WebP.';
            }
            if (file.size > MAX_BYTES) {
                const size = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(file.size / 1048576);
                return `Ukuran file ${size} MB melebihi batas 2 MB. Kecilkan ukuran file atau pilih file lain.`;
            }
            return '';
        }

        const value = (input.value || '').trim();
        if (input.required && !value) {
            return REQUIRED_LABELS[name] || 'Kolom ini wajib diisi.';
        }
        if (!value) return '';

        if (name === 'nik' || name === 'nomor_kk') {
            const label = name === 'nik' ? 'NIK siswa' : 'Nomor kartu keluarga';
            if (/[^0-9]/.test(value)) {
                return `${label} hanya boleh berisi angka tanpa spasi atau tanda baca.`;
            }
            if (value.length !== 16) {
                return `${label} harus tepat 16 digit (saat ini ${value.length} digit).`;
            }
            const other = form?.querySelector(`[name="${name === 'nik' ? 'nomor_kk' : 'nik'}"]`);
            const otherValue = (other?.value || '').trim();
            if (name === 'nik' && otherValue.length === 16 && value === otherValue) {
                return 'NIK siswa harus berbeda dari nomor kartu keluarga.';
            }
        }

        if (name === 'no_whatsapp' && !normalizeWhatsApp(value)) {
            return 'Format nomor WhatsApp tidak valid. Contoh: 0812-3456-7890 atau +6281234567890.';
        }

        if (name === 'tanggal_lahir') {
            if (input.min && value < input.min) return 'Periksa kembali tahun lahir siswa (minimal tahun 1995).';
            if (input.max && value > input.max) return 'Tanggal lahir siswa harus sebelum hari ini.';
        }

        return '';
    }

    function showFieldError(input, message) {
        const feedback = input.closest('[data-enrollment-validation]')?.querySelector(`#${CSS.escape(input.id)}-feedback`);
        if (feedback) feedback.textContent = message;
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    }

    function initEnrollmentForm(wrapper) {
        const form = wrapper.closest('form');
        if (!form || form.dataset.enrollmentBound === '1') return;
        form.dataset.enrollmentBound = '1';
        form.setAttribute('novalidate', 'novalidate');

        const summary = wrapper.querySelector('[data-enrollment-summary]');
        const summaryList = wrapper.querySelector('[data-enrollment-summary-list]');

        const checkAndDisplay = (input) => {
            const message = validateField(input, form);
            showFieldError(input, message);
            if (input.name === 'nomor_kk') {
                const nikInput = form.querySelector('[name="nik"]');
                if (nikInput && (nikInput.value || '').trim()) {
                    showFieldError(nikInput, validateField(nikInput, form));
                }
            }
            return message;
        };

        wrapper.addEventListener('change', event => {
            const target = event.target;
            if (target.matches('input, select, textarea')) checkAndDisplay(target);
        });

        wrapper.addEventListener('input', event => {
            const target = event.target;
            if (!target.matches('input, textarea')) return;
            if (target.getAttribute('aria-invalid') === 'true' || target.name === 'nik' || target.name === 'nomor_kk') {
                checkAndDisplay(target);
            }
        });

        form.addEventListener('submit', event => {
            const fields = Array.from(wrapper.querySelectorAll('input, select, textarea'));
            const errors = [];
            let firstInvalid = null;

            for (const field of fields) {
                if (field.disabled || field.type === 'hidden') continue;
                const message = validateField(field, form);
                showFieldError(field, message);
                if (message) {
                    errors.push(message);
                    if (!firstInvalid) firstInvalid = field;
                }
            }

            if (errors.length > 0) {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                if (summary && summaryList) {
                    summaryList.innerHTML = '';
                    errors.forEach(msg => {
                        const li = document.createElement('li');
                        li.textContent = msg;
                        summaryList.appendChild(li);
                    });
                    summary.hidden = false;
                }
                firstInvalid?.focus({ preventScroll: false });
                firstInvalid?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else if (summary) {
                summary.hidden = true;
            }
        }, true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-enrollment-validation]').forEach(initEnrollmentForm);
    });
    document.addEventListener('admin:content-updated', event => {
        event.detail?.querySelectorAll('[data-enrollment-validation]').forEach(initEnrollmentForm);
    });
})();
</script>
