(() => {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const script = document.currentScript;
    if (!zone || zone === script.dataset.zone) return;
    document.cookie = 'admin_timezone=' + encodeURIComponent(zone) + '; Path=/; SameSite=Lax' +
        (location.protocol === 'https:' ? '; Secure' : '');
    if (script.dataset.calendar === '1' && document.cookie.split('; ').includes('admin_timezone=' + encodeURIComponent(zone))) {
        location.reload();
    }
})();
