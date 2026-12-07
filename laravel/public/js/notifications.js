(() => {
    const bell = document.querySelector('[data-notification-status]');
    if (!bell) return;

    const count = bell.querySelector('[data-notification-count]');
    const inbox = document.querySelector('[data-notification-inbox]');
    const soundButton = inbox?.querySelector('[data-notification-sound]');
    const newNotice = inbox?.querySelector('[data-notification-new]');
    const stockSummary = inbox?.querySelector('[data-low-stock-summary]');
    const stockCount = stockSummary?.querySelector('[data-low-stock-count]');
    const stockUnit = stockSummary?.querySelector('[data-low-stock-unit]');
    const Audio = window.AudioContext || window.webkitAudioContext;
    const storageKey = inbox ? 'notificaciones:' + inbox.dataset.notificationUser : null;
    const loaded = Number(inbox?.dataset.latestNotification || 0);
    const stored = key => {
        try { return localStorage.getItem(storageKey + ':' + key); }
        catch { return null; }
    };
    const save = (key, value) => {
        try { localStorage.setItem(storageKey + ':' + key, String(value)); }
        catch { /* The current tab keeps its own state. */ }
    };
    let enabled = Boolean(soundButton && Audio && stored('sonido') === '1');
    let cursor = Number(stored('ultimo')) || loaded;
    let latest = loaded;
    let audio;
    let polling = false;

    function remember(id) {
        cursor = Math.max(cursor, Number(stored('ultimo')) || 0, id);
        save('ultimo', cursor);
    }

    function announceNew() {
        if (!inbox || document.hidden) return;
        newNotice.hidden = latest <= loaded;

        if (!enabled) {
            remember(latest);
            return;
        }
        if (audio?.state !== 'running' || latest <= Math.max(cursor, Number(stored('ultimo')) || 0)) return;

        const start = audio.currentTime;
        const gain = audio.createGain();
        gain.gain.setValueAtTime(.001, start);
        gain.gain.exponentialRampToValueAtTime(.08, start + .035);
        gain.gain.exponentialRampToValueAtTime(.001, start + .24);
        gain.connect(audio.destination);
        const note = audio.createOscillator();
        note.frequency.setValueAtTime(660, start);
        note.frequency.setValueAtTime(880, start + .10);
        note.connect(gain);
        note.onended = () => { note.disconnect(); gain.disconnect(); };
        note.start(start);
        note.stop(start + .25);
        remember(latest);
    }

    function showSoundPreference() {
        soundButton.ariaPressed = String(enabled);
        soundButton.textContent = enabled ? 'Desactivar sonido' : 'Activar sonido';
    }

    async function unlock() {
        try {
            audio ??= new Audio();
            await audio.resume();
            announceNew();
        } catch {
            enabled = false;
            save('sonido', 0);
            showSoundPreference();
        }
    }

    if (soundButton && Audio) {
        soundButton.hidden = false;
        showSoundPreference();
        if (!stored('ultimo')) remember(loaded);
        document.addEventListener('click', event => {
            if (enabled && !soundButton.contains(event.target) && audio?.state !== 'running') unlock();
        });
        document.addEventListener('keydown', event => {
            if (enabled && !soundButton.contains(event.target) && audio?.state !== 'running') unlock();
        });
        soundButton.addEventListener('click', () => {
            enabled = !enabled;
            save('sonido', Number(enabled));
            showSoundPreference();
            if (enabled) unlock();
            else remember(latest);
        });
    }

    async function refresh() {
        if (polling || document.hidden) return;
        polling = true;
        try {
            const response = await fetch(bell.dataset.notificationStatus, {
                cache: 'no-store',
                headers: {Accept: 'application/json'},
            });
            if (!response.ok) return;
            const data = await response.json();
            count.textContent = String(data.unread);
            count.hidden = data.unread === 0;
            bell.setAttribute('aria-label', 'Notificaciones: ' + data.unread);
            if (stockSummary && Number.isFinite(Number(data.low_stock))) {
                const lowStockCount = Number(data.low_stock);
                stockCount.textContent = lowStockCount.toLocaleString('es-PE');
                stockUnit.textContent = lowStockCount === 1 ? 'producto' : 'productos';
                stockSummary.hidden = lowStockCount === 0;
            }
            latest = Number(data.latest);
            announceNew();
        } catch {
            // Keep the last count if the connection is interrupted.
        } finally {
            polling = false;
        }
    }

    window.setInterval(refresh, 25000);
    document.addEventListener('visibilitychange', refresh);
})();
