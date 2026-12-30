(function () {
    'use strict';
    var panel = document.getElementById('poRefreshData');
    if (!panel) return;
    var button = document.getElementById('poRefreshDataButton');
    var note = document.getElementById('poRefreshDataNote');
    var failure = 'Sinkronisasi PO belum berhasil. Silakan hubungi admin.';
    var running = false;

    function show(message, ok) {
        note.hidden = false;
        note.className = 'alert ' + (ok ? 'alert-info' : 'alert-warning') + ' mt-2 mb-0';
        note.textContent = message;
    }

    button.addEventListener('click', async function () {
        if (running) return;
        running = true;
        button.disabled = true;
        panel.setAttribute('aria-busy', 'true');
        show('Sinkronisasi PO sedang berjalan…', true);
        try {
            // Lanjutkan checkpoint hanya setelah permintaan sebelumnya selesai.
            for (var batch = 0; batch < 100; batch++) {
                var body = new URLSearchParams();
                body.set(panel.dataset.csrfName, panel.dataset.csrfHash);
                var response = await fetch(panel.dataset.url, {
                    method: 'POST', credentials: 'same-origin', body: body,
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                });
                var result = await response.json();
                if (result.csrf_hash) panel.dataset.csrfHash = result.csrf_hash;
                if (result.csrf_name) panel.dataset.csrfName = result.csrf_name;
                // Perbarui token form lain pada halaman yang sama setelah rotasi CSRF.
                Array.prototype.forEach.call(document.getElementsByName(panel.dataset.csrfName), function (input) {
                    if (input.tagName === 'INPUT') input.value = panel.dataset.csrfHash;
                });
                if (!response.ok || !result.status) {
                    show(failure, false);
                    return;
                }
                if (!result.pending) {
                    window.location.reload();
                    return;
                }
            }
            show(failure, false);
        } catch (error) {
            show(failure, false);
        } finally {
            running = false;
            button.disabled = false;
            panel.removeAttribute('aria-busy');
        }
    });
})();
