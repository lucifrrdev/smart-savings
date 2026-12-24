import './bootstrap';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const reverbConfig = window.reverbConfig || {};
const statusEl = document.getElementById('iot-live-status');
const messageEl = document.getElementById('iot-live-message');
const logEl = document.getElementById('iot-live-log');

function setStatus(text, ok) {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.className = ok
        ? 'px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400'
        : 'px-2.5 py-1 rounded-full text-xs font-semibold bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400';
}

function appendLog(text) {
    if (!logEl) return;
    const li = document.createElement('li');
    li.className = 'py-1 border-b border-zinc-100 dark:border-zinc-800 last:border-0';
    const now = new Date().toLocaleTimeString('id-ID');
    li.textContent = `[${now}] ${text}`;
    logEl.prepend(li);
    while (logEl.children.length > 8) {
        logEl.removeChild(logEl.lastChild);
    }
}

function initCalibrationPage(channel) {
    const page = document.getElementById('calibration-page');
    if (!page) return;

    const startUrl = page.dataset.startUrl;
    const cancelUrl = page.dataset.cancelUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const alertEl = document.getElementById('cal-alert');
    const sessionPanel = document.getElementById('cal-session-panel');
    const sessionNominalEl = document.getElementById('cal-session-nominal');
    const sessionStatusEl = document.getElementById('cal-session-status');
    const progressEl = document.getElementById('cal-session-progress');
    const cancelBtn = document.getElementById('cal-cancel-btn');
    const deviceBadge = document.getElementById('cal-device-status');
    const deviceStateEl = document.getElementById('cal-device-state');
    const deviceRssiEl = document.getElementById('cal-device-rssi');

    let deviceOnline = page.dataset.deviceOnline === '1';
    let activeSessionId = page.dataset.activeSession || '';
    let activeNominal = page.dataset.activeNominal || '';
    let activeSamples = Number(page.dataset.activeSamples || page.dataset.samples || 8);

    const startButtons = () => document.querySelectorAll('.cal-start-btn');
    const formatNominal = (n) => Number(n || 0).toLocaleString('id-ID');

    const setButtonsDisabled = () => {
        startButtons().forEach((btn) => {
            btn.disabled = !deviceOnline || !!activeSessionId;
        });
    };

    const showAlert = (message, ok = true) => {
        if (!alertEl) return;
        alertEl.textContent = message;
        alertEl.className = ok
            ? 'mb-6 px-4 py-3 rounded-xl text-sm font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-900/50'
            : 'mb-6 px-4 py-3 rounded-xl text-sm font-semibold border bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/30 dark:text-rose-400 dark:border-rose-900/50';
    };

    const setProgress = (percent) => {
        if (progressEl) progressEl.style.width = `${Math.max(0, Math.min(100, percent))}%`;
    };

    const showSession = (nominal, statusText) => {
        if (!sessionPanel) return;
        sessionPanel.classList.remove('hidden');
        if (sessionNominalEl) sessionNominalEl.textContent = formatNominal(nominal);
        if (sessionStatusEl) sessionStatusEl.textContent = statusText;
    };

    if (activeSessionId) {
        showSession(activeNominal, 'Menunggu data dari mesin...');
        setButtonsDisabled();
    }

    startButtons().forEach((btn) => {
        btn.addEventListener('click', async () => {
            const nominal = Number(btn.dataset.nominal);
            try {
                const res = await fetch(startUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ nominal }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'Gagal memulai kalibrasi.');

                activeSessionId = data.session?.session_id || activeSessionId;
                activeNominal = data.session?.nominal || nominal;
                activeSamples = Number(data.session?.samples_requested || activeSamples);
                showSession(activeNominal, 'Perintah dikirim. Letakkan uang di sensor...');
                setProgress(0);
                showAlert(
                    `Perintah kalibrasi Rp ${formatNominal(activeNominal)} dikirim. Letakkan uang di sensor TCS230.`,
                    true
                );
                setButtonsDisabled();
            } catch (err) {
                showAlert(err.message || 'Gagal memulai kalibrasi.', false);
                setButtonsDisabled();
            }
        });
    });

    if (cancelBtn) {
        cancelBtn.addEventListener('click', async () => {
            if (!activeSessionId) return;
            try {
                const res = await fetch(cancelUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ session_id: activeSessionId }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'Gagal membatalkan kalibrasi.');
                showAlert('Permintaan pembatalan dikirim...', true);
            } catch (err) {
                showAlert(err.message || 'Gagal membatalkan kalibrasi.', false);
            }
        });
    }

    channel
        .listen('.iot.calibration', (event) => {
            if (event.session_id && activeSessionId && event.session_id !== activeSessionId) return;
            if (!activeSessionId && event.session_id) activeSessionId = event.session_id;
            if (event.nominal) {
                activeNominal = event.nominal;
                activeSamples = Number(event.of || activeSamples || 8);
            }

            switch (event.action) {
                case 'started':
                    showSession(activeNominal, event.message || 'Menunggu data dari mesin...');
                    setProgress(0);
                    setButtonsDisabled();
                    break;
                case 'progress': {
                    const of = Number(event.of || activeSamples || 8);
                    const sample = Number(event.sample || 0);
                    showSession(activeNominal, event.message || `Membaca sampel ${sample}/${of}...`);
                    setProgress((sample / Math.max(1, of)) * 100);
                    break;
                }
                case 'completed':
                    showSession(activeNominal, event.message || 'Kalibrasi berhasil disimpan.');
                    setProgress(100);
                    showAlert(event.message || 'Kalibrasi berhasil disimpan.', true);
                    window.setTimeout(() => window.location.reload(), 1200);
                    break;
                case 'failed':
                    showAlert(event.message || 'Kalibrasi gagal.', false);
                    window.setTimeout(() => window.location.reload(), 2000);
                    break;
                case 'cancelled':
                    showAlert(event.message || 'Kalibrasi dibatalkan.', true);
                    window.setTimeout(() => window.location.reload(), 900);
                    break;
                default:
                    break;
            }
        })
        .listen('.iot.device', (event) => {
            if (!event || event.device_id !== page.dataset.deviceId) return;
            deviceOnline = !!event.online;
            if (deviceBadge) {
                deviceBadge.textContent = deviceOnline ? 'Online' : 'Offline';
                deviceBadge.className = deviceOnline
                    ? 'px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400'
                    : 'px-3 py-1 rounded-full text-xs font-bold bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400';
            }
            if (deviceStateEl && event.state) deviceStateEl.textContent = event.state;
            if (deviceRssiEl && event.rssi != null) deviceRssiEl.textContent = event.rssi;
            setButtonsDisabled();
        });
}

if (reverbConfig.key) {
    window.Pusher = Pusher;

    const pageHost = window.location.hostname || 'localhost';
    // Kalau REVERB_HOST di .env = localhost, pakai hostname halaman yang sedang dibuka
    // supaya tetap jalan saat dashboard diakses lewat http://192.168.x.x:8000.
    const wsHost = (reverbConfig.host && reverbConfig.host !== 'localhost')
        ? reverbConfig.host
        : pageHost;
    const wsPort = reverbConfig.port || 8085;
    const securePage = window.location.protocol === 'https:';

    if (!window.Echo) {
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: reverbConfig.key,
            wsHost: wsHost,
            wsPort: wsPort,
            wssPort: wsPort,
            forceTLS: securePage || reverbConfig.scheme === 'https',
            enabledTransports: ['ws', 'wss'],
        });
    }

    console.info(`[Reverb] connect ke ${securePage ? 'wss' : 'ws'}://${wsHost}:${wsPort}`);

    const connection = window.Echo.connector?.pusher?.connection;
    if (connection) {
        const updateStatus = (state) => {
            const connected = state === 'connected';
            setStatus(connected ? 'Terhubung' : state, connected);
        };
        connection.bind('state_change', (states) => updateStatus(states.current));
        updateStatus(connection.state);
    }

    const channel = window.Echo.channel('smart-savings');

    channel
        .listen('.iot.test', (event) => {
            if (messageEl) {
                messageEl.textContent = event.message ?? JSON.stringify(event);
            }
            appendLog(`Tes MQTT: ${event.message ?? ''}`);
        })
        .listen('.iot.deposit', (event) => {
            const nominal = Number(event.nominal_ditabung || 0).toLocaleString('id-ID');
            const text = `Setoran baru: ${event.nama ?? '-'} (${event.kelas ?? '-'}) +Rp ${nominal}`;
            if (messageEl) {
                messageEl.textContent = text;
            }
            appendLog(text);
            // Muat ulang dashboard supaya angka ringkasan ikut ter-update.
            window.setTimeout(() => window.location.reload(), 1500);
        });

    initCalibrationPage(channel);
} else {
    setStatus('Reverb belum dikonfigurasi', false);
}
