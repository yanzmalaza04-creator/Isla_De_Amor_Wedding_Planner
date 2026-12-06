(() => {
    const script = document.currentScript;
    const choice = document.querySelector('[data-analytics-choice]');
    if (!choice || !script) return;
    const panel = choice.querySelector('dialog');
    const settings = choice.querySelector('[data-settings]');
    const protectedBrowser = navigator.globalPrivacyControl === true || navigator.doNotTrack === '1';
    let allowed = script.dataset.choice === 'accept' && !protectedBrowser;
    const send = (key, value, keepalive = false) => fetch(script.dataset.endpoint, {
        method: 'POST', credentials: 'same-origin', keepalive,
        headers: {'X-CSRF-Token': script.dataset.token}, body: new URLSearchParams({[key]: value})
    });
    const record = event => { if (allowed && event) send('event', event, true).catch(() => {}); };
    settings.addEventListener('click', () => { if (panel.open) panel.close(); panel.showModal(); });
    choice.querySelectorAll('[data-value]').forEach(button => button.addEventListener('click', async () => {
        const value = button.dataset.value;
        const wasAllowed = allowed;
        allowed = false;
        try {
            const response = await send('consent', value);
            if (!response.ok) throw Error();
            allowed = value === 'accept' && !protectedBrowser;
            panel.close();
            if (!wasAllowed) record(script.dataset.event);
        } catch { choice.querySelector('[role=status]').textContent = 'Could not save your choice. Please try again.'; }
    }));
    if (!script.dataset.choice && !protectedBrowser) panel.show();
    record(script.dataset.event);
    document.addEventListener('click', e => {
        if (e.target.closest('a[href*="Book_Now.php"], #confirmBooking')) record('booking_click');
    });
    document.addEventListener('isla:booking-saved', () => record('booking_saved'));
    document.addEventListener('isla:inquiry-sent', () => record('inquiry_sent'));
})();
