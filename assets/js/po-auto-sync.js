(function () {
    'use strict';
    var panel = document.getElementById('poAutoSync');
    if (!panel) return;
    // Semua permintaan sinkronisasi memakai antrean yang sama agar rotasi CSRF tidak bertabrakan.
    window.poSyncFetch = function (url, options) {
        var request = (window.poSyncQueue || Promise.resolve()).then(async function () {
            options.body.set(panel.dataset.csrfName, panel.dataset.csrfHash);
            var response = await fetch(url, options);
            if (response.headers.get('content-type') && response.headers.get('content-type').indexOf('application/json') !== -1) {
                var result = await response.clone().json();
                if (result.csrf_hash) panel.dataset.csrfHash = result.csrf_hash;
                if (result.csrf_name) panel.dataset.csrfName = result.csrf_name;
            }
            return response;
        });
        window.poSyncQueue = request.then(function () {}, function () {});
        return request;
    };
    var timer;
    var stopped = false;

    function schedule(delay) {
        clearTimeout(timer);
        if (!stopped) timer = setTimeout(poll, delay);
    }

    async function poll() {
        try {
            var body = new URLSearchParams();
            body.set(panel.dataset.csrfName, panel.dataset.csrfHash);
            var response = await window.poSyncFetch(panel.dataset.url, {
                method: 'POST', credentials: 'same-origin', body: body,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            if (response.status === 401 || response.status === 403) {
                panel.className = 'alert alert-warning';
                panel.textContent = 'Sesi atau izin pemeriksaan PO tidak tersedia. Silakan login ulang.';
                stopped = true;
                return;
            }
            var result = await response.json();
            if (result.csrf_hash) panel.dataset.csrfHash = result.csrf_hash;
            if (result.csrf_name) panel.dataset.csrfName = result.csrf_name;
            panel.className = result.status ? 'alert alert-info' : 'alert alert-warning';
            panel.textContent = result.message || 'Pemeriksaan PO belum berhasil.';
            if (result.status && !result.pending && result.run_id && String(result.run_id) !== panel.dataset.runId
                && ((result.inserted || 0) + (result.updated || 0) > 0)) {
                // Muat ulang sesudah satu scan selesai agar seluruh tab membaca salinan terbaru.
                window.location.reload();
                return;
            }
            if (result.status && !result.pending && result.run_id) panel.dataset.runId = String(result.run_id);
            schedule(result.pending ? 1000 : (response.status === 409 ? 5000 : 60000));
        } catch (error) {
            panel.className = 'alert alert-warning';
            panel.textContent = 'Hasil sinkronisasi belum dapat dibaca. Pemeriksaan diulang otomatis; lihat riwayat atau log hosting jika masalah berlanjut.';
            schedule(60000);
        }
    }

    window.addEventListener('pagehide', function () { stopped = true; clearTimeout(timer); });
    poll();
})();
