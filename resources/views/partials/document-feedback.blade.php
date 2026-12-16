<script>
document.addEventListener('change', event => {
    const input = event.target;
    if (!input.matches('[data-registration-document]')) return;
    const file = input.files[0];
    let message = '';
    if (file?.type && !input.accept.split(',').includes(file.type)) {
        message = 'Pilih file PDF, JPG, PNG, atau WebP.';
    } else if (file?.size > {{ \App\Support\UploadLimits::STORED_KB }} * 1024) {
        const size = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2}).format(file.size / 1048576);
        message = `Ukuran file ${size} MB. Batasnya 2 MB. Kecilkan dokumen atau pilih file lain.`;
    }
    input.setCustomValidity(message);
    if (message) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
    document.getElementById(input.id + '-feedback').textContent = message;
});

</script>
