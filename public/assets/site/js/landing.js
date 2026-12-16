(() => {
    if (!('IntersectionObserver' in window)) return;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const selector = '.training-slot, .cup-ticket, .coach-profile, .award-story';
    const seen = new WeakSet();
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            seen.add(entry.target);
            // Skip cards already in the reading area after an anchor jump.
            if (entry.boundingClientRect.top >= (entry.rootBounds?.height ?? window.innerHeight) * .6) {
                entry.target.classList.add('match-enter');
            }
        }
    });

    function observeSections() {
        observer.disconnect();
        if (reducedMotion.matches) return;
        document.querySelectorAll(selector).forEach(card => {
            if (!seen.has(card)) observer.observe(card);
        });
    }
    observeSections();
    reducedMotion.addEventListener('change', observeSections);
    document.addEventListener('live:updated', observeSections);
})();
(() => {
    const frame = document.querySelector('.match-photo');
    if (!frame) return;
    frame.addEventListener('error', event => {
        if (event.target instanceof HTMLImageElement) event.target.hidden = true;
    }, true);
    const photo = frame.querySelector('img');
    if (photo?.complete && !photo.naturalWidth) photo.hidden = true;
})();
