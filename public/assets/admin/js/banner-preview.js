(() => {
    const preview = document.querySelector('.banner-preview');
    const title = document.getElementById('hero-title');
    const description = document.getElementById('hero-description');
    const source = document.querySelector('.club-editor .upload-preview');
    const photo = preview.querySelector('img');
    const reset = document.querySelector('[name="remove_photo"]');
    const hint = document.querySelector('[data-photo-unavailable]');

    function showPhotoState() {
        const failed = photo.complete && !photo.naturalWidth;
        photo.hidden = failed;
        hint.hidden = !failed;
        source.hidden = failed || source.src !== photo.src;
    }

    function updatePhoto() {
        const useDefault = reset?.checked && !document.getElementById('hero-photo').files.length;
        const url = useDefault ? preview.dataset.defaultPhoto : source.src;
        if (photo.src !== url) photo.src = url;
        showPhotoState();
    }

    title.addEventListener('input', () => preview.querySelector('h2').textContent = title.value);
    description.addEventListener('input', () => preview.querySelector('p').textContent = description.value);
    photo.addEventListener('error', showPhotoState);
    photo.addEventListener('load', showPhotoState);
    reset?.addEventListener('change', updatePhoto);
    new MutationObserver(updatePhoto).observe(source, {attributes: true, attributeFilter: ['src']});
    updatePhoto();
})();
