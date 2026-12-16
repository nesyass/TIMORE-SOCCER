{{--
    Auto-update: checks the data fingerprint every few seconds. When admin data
    changes, the page is fetched again in the background and only elements marked
    data-live="..." are replaced. A section the visitor is typing in is skipped
    until they are done, so form input is never lost.
--}}
<script>
    (function () {
        const versionUrl = @js($liveVersionUrl ?? route('public.live-version'));
        const interval = {{ (int) ($liveInterval ?? 15) }} * 1000;
        let currentVersion = null;
        let pending = false;
        let timer = null;

        function isBusy(element) {
            if (element.contains(document.activeElement) && document.activeElement !== document.body) return true;
            const fields = element.matches('input, textarea, select')
                ? [element]
                : Array.from(element.querySelectorAll('input, textarea, select'));
            return fields.some(function (field) {
                if (field.type === 'file') return field.files && field.files.length > 0;
                if (field.type === 'checkbox' || field.type === 'radio') return field.checked !== field.defaultChecked;
                if (field.tagName === 'SELECT') {
                    const options = Array.from(field.options);
                    if (field.multiple) return options.some(option => option.selected !== option.defaultSelected);
                    const initial = options.findIndex(option => option.defaultSelected);
                    return field.selectedIndex !== (initial < 0 && options.length ? 0 : initial);
                }
                return field.value !== field.defaultValue;
            });
        }

        function swapSections(freshDocument) {
            let skipped = false;
            document.querySelectorAll('[data-live]').forEach(function (element) {
                const fresh = freshDocument.querySelector('[data-live="' + element.dataset.live + '"]');
                if (!fresh || fresh.innerHTML === element.innerHTML) return;
                if (isBusy(element)) { skipped = true; return; }
                if (element.dataset.live === 'hero-photo' && element.matches('.match-photo')) {
                    const next = fresh.querySelector('img');
                    const previous = element.querySelector('img');
                    if (!next || previous?.src === next.src) return;
                    element.append(next);
                    if (matchMedia('(prefers-reduced-motion: reduce)').matches) previous?.remove();
                    else setTimeout(() => previous?.remove(), 1600);
                    return;
                }
                element.innerHTML = fresh.innerHTML;
                if (fresh.hasAttribute('aria-label')) element.setAttribute('aria-label', fresh.getAttribute('aria-label'));
            });
            document.dispatchEvent(new CustomEvent('live:updated'));
            return !skipped;
        }

        async function refreshPage() {
            const response = await fetch(window.location.href, { headers: { 'X-Live-Refresh': '1' }, credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok) return false;
            const html = await response.text();
            const freshDocument = new DOMParser().parseFromString(html, 'text/html');
            if (!freshDocument.querySelector('[data-live]')) {
                // Session ended or account deactivated: let the server decide where to go.
                window.location.reload();
                return true;
            }
            const current = document.querySelector('.match-photo img');
            const next = freshDocument.querySelector('.match-photo img');
            if (current && next && current.src !== next.src) {
                const preload = new Image();
                preload.src = next.src;
                try {
                    await preload.decode();
                } catch {
                    next.src = current.src;
                    swapSections(freshDocument);
                    return false;
                }
            }
            return swapSections(freshDocument);
        }

        async function check() {
            if (pending || document.hidden) return;
            pending = true;
            try {
                const response = await fetch(versionUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (response.redirected || response.status === 401 || response.status === 403) {
                    window.location.reload();
                    return;
                }
                if (response.ok) {
                    const { version } = await response.json();
                    if (currentVersion === null) {
                        currentVersion = version;
                    } else if (version !== currentVersion && await refreshPage()) {
                        currentVersion = version;
                    }
                }
            } catch (error) {
                // Offline or server busy: try again on the next tick.
            } finally {
                pending = false;
            }
        }

        function start() {
            clearInterval(timer);
            if (document.hidden) return;
            check();
            timer = setInterval(check, interval);
        }

        document.addEventListener('visibilitychange', start);
        start();
    })();
</script>
