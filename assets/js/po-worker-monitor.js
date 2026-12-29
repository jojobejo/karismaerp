(function () {
    'use strict';
    var panel = document.getElementById('poWorkerMonitor');
    if (!panel) return;
    var stopped = false;
    var labels = {IDLE:'Menunggu jadwal', PENDING:'Melanjutkan scan', RUNNING:'Sedang berjalan', WAITING:'Menunggu proses lain',
        RETRY:'Menunggu retry', DEGRADED:'Perlu pemeriksaan', PAUSED:'Perlu tindakan operator', DISABLED:'Nonaktif',
        STALLED:'Heartbeat terhenti', STALE:'Jadwal terlambat', UNINITIALIZED:'Belum berjalan', UNCONFIGURED:'Konfigurasi belum lengkap',
        SCHEMA_NOT_READY:'Migrasi belum siap', UNAVAILABLE:'Monitoring tidak tersedia'};
    function display(result) {
        panel.querySelectorAll('[data-worker-field]').forEach(function (node) {
            var field = node.getAttribute('data-worker-field');
            var value = field === 'job_state' ? (labels[result.job_state] || result.job_state) : result[field];
            node.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
        });
    }
    async function refresh() {
        try {
            if (!document.hidden) {
                var response = await fetch(panel.dataset.url, {method:'GET',credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
                if (response.redirected || response.status === 401 || response.status === 403) {
                    stopped = true;
                    display({job_state:'UNAVAILABLE',message:'Sesi atau izin monitoring tidak tersedia. Muat ulang setelah masuk.'});
                    return;
                }
                if (!response.ok) throw new Error('monitor-unavailable');
                display(await response.json());
            }
        } catch (error) {
            display({job_state:'UNAVAILABLE',message:'Status belum dapat diperbarui. Pemeriksaan akan dicoba lagi.'});
        } finally {
            if (!stopped) window.setTimeout(refresh, 30000);
        }
    }
    refresh();
}());
