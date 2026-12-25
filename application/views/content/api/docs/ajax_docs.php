<script>
    $(function() {
        const envProfiles = <?= json_encode(isset($env_profiles) ? $env_profiles : []) ?>;
        let activeEnv = <?= json_encode(isset($active_env) ? $active_env : 'local') ?>;
        let apiBaseUrl = <?= json_encode(isset($api_base_url) ? $api_base_url : rtrim(base_url('api/v1'), '/')) ?>;
        const docsBaseUrl = <?= json_encode(rtrim(base_url('api_docs'), '/')) ?>;
        const endpointsCatalog = <?= json_encode(isset($endpoint_groups) ? $endpoint_groups : []) ?>;
        const canManageKeys = <?= !empty($can_manage_keys) ? 'true' : 'false' ?>;
        const ENV_STORAGE_KEY = 'karisma_api_docs_env';

        const endpointIndex = {};
        endpointsCatalog.forEach(function(g) {
            (g.endpoints || []).forEach(function(ep) {
                endpointIndex[ep.id] = ep;
            });
        });

        function esc(value) {
            return $('<div>').text(value === null || typeof value === 'undefined' ? '' : String(value)).html();
        }

        function notify(icon, title, text) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: icon, title: title, text: text });
            } else {
                alert((title ? title + ': ' : '') + text);
            }
        }

        function currentApiKey() {
            return ($('#globalTestApiKey').val() || '').trim() || 'MASUKKAN_API_KEY_ANDA';
        }

        function currentActorName() {
            return ($('#globalTestActorName').val() || '').trim() || 'Integrasi Sistem';
        }

        function currentActorId() {
            return ($('#globalTestActorId').val() || '').trim();
        }

        function copyText(text) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    notify('success', 'Disalin', 'Teks berhasil disalin ke clipboard.');
                });
            } else {
                const $tmp = $('<textarea>').val(text).appendTo('body').select();
                document.execCommand('copy');
                $tmp.remove();
                notify('success', 'Disalin', 'Teks berhasil disalin ke clipboard.');
            }
        }

        $(document).on('click', '.btn-copy-text', function() {
            copyText($(this).attr('data-copy') || '');
        });

        function applyEnvironment(envKey, persistToServer) {
            if (!envProfiles || !envProfiles[envKey]) {
                return;
            }
            const profile = envProfiles[envKey];
            activeEnv = envKey;
            apiBaseUrl = profile.base_url;

            // Perbarui UI Hero Banner & tombol switch
            $('.env-switch-btn').removeClass('active');
            $('.env-switch-btn[data-env="' + envKey + '"]').addClass('active');
            $('#apiDocsHeroBanner').toggleClass('env-production-active', envKey === 'production');
            $('#heroEnvBadge')
                .removeClass('badge-info badge-danger')
                .addClass(envKey === 'production' ? 'badge-danger' : 'badge-info')
                .html('<i class="fas fa-server mr-1"></i> ENV: ' + esc((profile.short_label || envKey).toUpperCase()));

            $('#heroBaseUrl').text(apiBaseUrl);
            $('#btnCopyHeroBaseUrl').attr('data-copy', apiBaseUrl);

            // Perbarui link Download Postman Collection
            const postmanBase = $('#btnDownloadPostman').data('base-href') || (docsBaseUrl + '/postman');
            $('#btnDownloadPostman').attr('href', postmanBase + '?env=' + encodeURIComponent(envKey));

            // Tampilkan / sembunyikan alert peringatan mode production
            $('#productionEnvAlert').toggleClass('d-none', envKey !== 'production');

            // Render ulang seluruh snippet kode agar mengikuti Base URL terbaru
            renderAllSnippets();

            try {
                localStorage.setItem(ENV_STORAGE_KEY, envKey);
            } catch (e) {}

            if (persistToServer) {
                $.post(docsBaseUrl + '/environment', { env: envKey }, function(resp) {
                    if (resp && resp.status && typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: envKey === 'production' ? 'warning' : 'info',
                            title: resp.message || ('Environment dialihkan ke ' + profile.label),
                            showConfirmButton: false,
                            timer: 2400
                        });
                    }
                }, 'json');
            }
        }

        $(document).on('click', '.env-switch-btn, .env-switch-btn-inline', function() {
            const targetEnv = $(this).data('env');
            if (targetEnv && targetEnv !== activeEnv) {
                applyEnvironment(targetEnv, true);
            }
        });

        $(document).on('click', '.btn-copy-input', function() {
            const target = $(this).data('target');
            copyText($(target).val() || '');
        });

        $(document).on('click', '.btn-copy-code', function() {
            const target = $(this).data('target');
            copyText($(target).text() || '');
        });

        $('#globalApiClientSelect').on('change', function() {
            const val = $(this).val();
            if (val) {
                $('#globalTestApiKey').val(val);
                renderAllSnippets();
            }
        });

        $('#globalTestApiKey, #globalTestActorName, #globalTestActorId').on('input', function() {
            renderAllSnippets();
        });

        function buildEndpointSnippet(ep, lang) {
            const key = currentApiKey();
            const actor = currentActorName();
            const method = ep.method === 'PUT / PATCH' ? 'PATCH' : ep.method;
            const path = ep.sample_path + (ep.sample_query ? ('?' + ep.sample_query) : '');
            const fullUrl = apiBaseUrl + path;
            const hasBody = !!ep.sample_body;
            const bodyJson = hasBody ? JSON.stringify(ep.sample_body, null, 2) : '';

            if (lang === 'curl') {
                let cmd = 'curl -X ' + method + ' "' + fullUrl + '"';
                if (ep.auth !== 'Publik') {
                    cmd += ' \\\n  -H "X-API-Key: ' + key + '"'
                        + ' \\\n  -H "X-Actor-Name: ' + actor + '"';
                }
                cmd += ' \\\n  -H "Accept: application/json"';
                if (hasBody) {
                    cmd += ' \\\n  -H "Content-Type: application/json"'
                        + " \\\n  -d '" + bodyJson + "'";
                }
                return cmd;
            }

            if (lang === 'php') {
                let code = "<" + "?php\n$ch = curl_init('" + fullUrl + "');\n"
                    + "$headers = [\n"
                    + "    'Accept: application/json',\n";
                if (ep.auth !== 'Publik') {
                    code += "    'X-API-Key: " + key + "',\n"
                        + "    'X-Actor-Name: " + actor + "',\n";
                }
                if (hasBody) {
                    code += "    'Content-Type: application/json',\n";
                }
                code += "];\n"
                    + "curl_setopt_array($ch, [\n"
                    + "    CURLOPT_RETURNTRANSFER => true,\n"
                    + "    CURLOPT_CUSTOMREQUEST  => '" + method + "',\n"
                    + "    CURLOPT_HTTPHEADER     => $headers,\n";
                if (hasBody) {
                    code += "    CURLOPT_POSTFIELDS     => json_encode(" + phpArrayLiteral(ep.sample_body) + "),\n";
                }
                code += "]);\n"
                    + "$response = curl_exec($ch);\n"
                    + "$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);\n"
                    + "curl_close($ch);\n"
                    + "$result = json_decode($response, true);\n";
                return code;
            }

            let jsHeaders = "    'Accept': 'application/json'";
            if (ep.auth !== 'Publik') {
                jsHeaders += ",\n    'X-API-Key': '" + key + "',\n    'X-Actor-Name': '" + actor + "'";
            }
            if (hasBody) {
                jsHeaders += ",\n    'Content-Type': 'application/json'";
            }
            let js = "const response = await fetch('" + fullUrl + "', {\n"
                + "  method: '" + method + "',\n"
                + "  headers: {\n" + jsHeaders + "\n  }";
            if (hasBody) {
                js += ",\n  body: JSON.stringify(" + bodyJson + ")";
            }
            js += "\n});\nconst result = await response.json();\nconsole.log(response.status, result);";
            return js;
        }

        function phpArrayLiteral(obj) {
            if (!obj || typeof obj !== 'object') {
                return '[]';
            }
            const lines = Object.keys(obj).map(function(k) {
                const v = obj[k];
                let valStr = "'" + String(v).replace(/'/g, "\\'") + "'";
                if (typeof v === 'number' || typeof v === 'boolean') {
                    valStr = String(v);
                }
                return "        '" + k + "' => " + valStr;
            });
            return "[\n" + lines.join(",\n") + "\n    ]";
        }

        function renderGuideSnippets() {
            const key = currentApiKey();
            const actor = currentActorName();
            const supUrl = apiBaseUrl + '/master-supplier';
            const brgUrl = apiBaseUrl + '/master-barang';

            $('#codeGuideCurl').text(
                '# 1. Ambil daftar Master Supplier\n'
                + 'curl -X GET "' + supUrl + '?page=1&per_page=10" \\\n'
                + '  -H "X-API-Key: ' + key + '"\n\n'
                + '# 2. Tambah Master Supplier baru\n'
                + 'curl -X POST "' + supUrl + '" \\\n'
                + '  -H "X-API-Key: ' + key + '" \\\n'
                + '  -H "X-Actor-Name: ' + actor + '" \\\n'
                + '  -H "Content-Type: application/json" \\\n'
                + '  -d \'{"kd_suplier":"SUPNEW01","nama_suplier":"PT Agro Jaya","pengakuan_konsinyasi":"SAAT_LPB"}\'\n\n'
                + '# 3. Update sebagian field Master Barang (PATCH)\n'
                + 'curl -X PATCH "' + brgUrl + '/1" \\\n'
                + '  -H "X-API-Key: ' + key + '" \\\n'
                + '  -H "X-Actor-Name: ' + actor + '" \\\n'
                + '  -H "Content-Type: application/json" \\\n'
                + '  -d \'{"stock_minimum":50,"note":"Update via integrasi"}\''
            );

            $('#codeGuidePhp').text(
                "<" + "?php\nfunction callKarismaApi($method, $endpoint, $apiKey, $actorName, $payload = null) {\n"
                + "    $ch = curl_init('" + apiBaseUrl + "' . $endpoint);\n"
                + "    $headers = [\n"
                + "        'Accept: application/json',\n"
                + "        'X-API-Key: ' . $apiKey,\n"
                + "        'X-Actor-Name: ' . $actorName,\n"
                + "    ];\n"
                + "    if ($payload !== null) {\n"
                + "        $headers[] = 'Content-Type: application/json';\n"
                + "    }\n"
                + "    curl_setopt_array($ch, [\n"
                + "        CURLOPT_RETURNTRANSFER => true,\n"
                + "        CURLOPT_CUSTOMREQUEST  => strtoupper($method),\n"
                + "        CURLOPT_HTTPHEADER     => $headers,\n"
                + "        CURLOPT_POSTFIELDS     => $payload !== null ? json_encode($payload) : null,\n"
                + "    ]);\n"
                + "    $raw = curl_exec($ch);\n"
                + "    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);\n"
                + "    curl_close($ch);\n"
                + "    return ['code' => $code, 'body' => json_decode($raw, true)];\n"
                + "}\n\n"
                + "$res = callKarismaApi('GET', '/master-barang?q=PUPUK', '" + key + "', '" + actor + "');\n"
                + "print_r($res);\n"
            );

            $('#codeGuideJs').text(
                "const KARISMA_API_BASE = '" + apiBaseUrl + "';\n"
                + "const KARISMA_API_KEY  = '" + key + "';\n\n"
                + "async function karismaRequest(method, path, body = null) {\n"
                + "  const headers = {\n"
                + "    'Accept': 'application/json',\n"
                + "    'X-API-Key': KARISMA_API_KEY,\n"
                + "    'X-Actor-Name': '" + actor + "'\n"
                + "  };\n"
                + "  const options = { method, headers };\n"
                + "  if (body) {\n"
                + "    headers['Content-Type'] = 'application/json';\n"
                + "    options.body = JSON.stringify(body);\n"
                + "  }\n"
                + "  const res = await fetch(KARISMA_API_BASE + path, options);\n"
                + "  return { status: res.status, data: await res.json() };\n"
                + "}\n\n"
                + "// Contoh pemanggilan:\n"
                + "// const list = await karismaRequest('GET', '/master-supplier?page=1');\n"
            );

            $('#codeGuideKotlin').text(
                "// Contoh Android Kotlin menggunakan OkHttp\n"
                + "val client = OkHttpClient()\n"
                + "val mediaType = \"application/json; charset=utf-8\".toMediaType()\n"
                + "val jsonBody = \"\"\"{\"kd_suplier\":\"SUPNEW01\",\"nama_suplier\":\"PT Agro Jaya\"}\"\"\".toRequestBody(mediaType)\n\n"
                + "val request = Request.Builder()\n"
                + "    .url(\"" + apiBaseUrl + "/master-supplier\")\n"
                + "    .post(jsonBody)\n"
                + "    .addHeader(\"X-API-Key\", \"" + key + "\")\n"
                + "    .addHeader(\"X-Actor-Name\", \"" + actor + "\")\n"
                + "    .addHeader(\"Accept\", \"application/json\")\n"
                + "    .build()\n\n"
                + "client.newCall(request).execute().use { response ->\n"
                + "    println(\"HTTP \" + response.code + \": \" + response.body?.string())\n"
                + "}"
            );
        }

        function renderAllSnippets() {
            renderGuideSnippets();
            $('.ep-code-snippet').each(function() {
                const epId = $(this).data('ep-id');
                const lang = $(this).data('lang');
                const ep = endpointIndex[epId];
                if (ep) {
                    $(this).text(buildEndpointSnippet(ep, lang));
                }
            });
        }

        // Live API Tester
        $(document).on('click', '.btn-run-tester', async function() {
            const $card = $(this).closest('.card');
            const $btn = $(this);
            const $statusLabel = $card.find('.tester-status-label');
            const $output = $card.find('.tester-output');
            const method = ($card.find('.tester-method-select').val() || 'GET').toUpperCase();
            const pathRaw = ($card.find('.tester-path-input').val() || '').trim();
            const needsAuth = $(this).data('auth') !== 'Publik';
            const $bodyField = $card.find('.tester-body-input');

            const targetUrl = apiBaseUrl + (pathRaw.charAt(0) === '/' ? pathRaw : '/' + pathRaw);
            const headers = {
                'Accept': 'application/json'
            };

            if (needsAuth) {
                headers['X-API-Key'] = currentApiKey();
                headers['X-Actor-Name'] = currentActorName();
                if (currentActorId() !== '') {
                    headers['X-Actor-Id'] = currentActorId();
                }
            }

            const fetchOpts = { method: method, headers: headers };
            if ($bodyField.length && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method)) {
                const rawJson = ($bodyField.val() || '').trim();
                if (rawJson !== '') {
                    try {
                        JSON.parse(rawJson);
                    } catch (err) {
                        notify('error', 'JSON Tidak Valid', 'Periksa format JSON pada Request Body: ' + err.message);
                        return;
                    }
                    headers['Content-Type'] = 'application/json';
                    fetchOpts.body = rawJson;
                }
            }

            $btn.prop('disabled', true);
            $statusLabel.removeClass('text-success text-danger').addClass('text-muted').text('Mengirim request...');
            const t0 = performance.now();

            try {
                const res = await fetch(targetUrl, fetchOpts);
                const elapsed = Math.round(performance.now() - t0);
                const rawText = await res.text();
                let formatted = rawText;
                try {
                    formatted = JSON.stringify(JSON.parse(rawText), null, 2);
                } catch (e) {}

                $statusLabel
                    .removeClass('text-muted text-success text-danger')
                    .addClass(res.ok ? 'text-success font-weight-bold' : 'text-danger font-weight-bold')
                    .text('HTTP ' + res.status + ' (' + elapsed + ' ms)');
                $output.removeClass('d-none').text(formatted);
            } catch (err) {
                $statusLabel.removeClass('text-muted').addClass('text-danger font-weight-bold').text('Request gagal');
                $output.removeClass('d-none').text('Error: ' + err.message);
            } finally {
                $btn.prop('disabled', false);
            }
        });

        // Audit Logs Tab
        let logPage = 1;
        let logTotalPages = 1;

        function loadAuditLogs(page) {
            logPage = page || 1;
            const params = $.param({
                page: logPage,
                per_page: 20,
                module: $('#logFilterModule').val(),
                action: $('#logFilterAction').val(),
                source: $('#logFilterSource').val(),
                date_from: $('#logFilterDateFrom').val(),
                date_to: $('#logFilterDateTo').val(),
                q: $('#logFilterSearch').val()
            });

            $('#auditLogsTableBody').html('<tr><td colspan="9" class="text-center text-muted py-4">Memuat log perubahan...</td></tr>');
            $.getJSON(docsBaseUrl + '/logs?' + params, function(resp) {
                if (!resp || !resp.status) {
                    $('#auditLogsTableBody').html('<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat log.</td></tr>');
                    return;
                }

                const sum = resp.summary || {};
                $('#logStatTotal').text(sum.total_logs || 0);
                $('#logStatCreate').text(sum.total_create || 0);
                $('#logStatUpdate').text(sum.total_update || 0);
                $('#logStatDelete').text(sum.total_delete || 0);
                $('#logStatApi').text(sum.total_api || 0);
                $('#logStatWeb').text(sum.total_web || 0);
                $('#badgeTotalLogs').text(sum.total_logs || 0);

                const meta = resp.meta || {};
                logTotalPages = meta.total_pages || 1;
                $('#auditLogPagingInfo').text('Halaman ' + (meta.page || 1) + ' dari ' + logTotalPages + ' (Total ' + (meta.total || 0) + ' log)');
                $('#btnLogPrevPage').prop('disabled', logPage <= 1);
                $('#btnLogNextPage').prop('disabled', logPage >= logTotalPages);

                const rows = resp.data || [];
                if (!rows.length) {
                    $('#auditLogsTableBody').html('<tr><td colspan="9" class="text-center text-muted py-4">Belum ada log perubahan sesuai filter.</td></tr>');
                    return;
                }

                const html = rows.map(function(log) {
                    const modBadge = log.module === 'master_barang'
                        ? '<span class="badge badge-info">Master Barang</span>'
                        : '<span class="badge badge-primary">Master Supplier</span>';
                    const actBadge = log.action === 'CREATE'
                        ? '<span class="badge badge-success">CREATE</span>'
                        : (log.action === 'UPDATE' ? '<span class="badge badge-warning">UPDATE</span>' : '<span class="badge badge-danger">DELETE</span>');
                    const srcBadge = log.source === 'API'
                        ? '<span class="badge badge-dark">API</span>'
                        : '<span class="badge badge-secondary">WEB</span>';
                    const fields = Array.isArray(log.changed_fields) && log.changed_fields.length
                        ? log.changed_fields.slice(0, 6).map(esc).join(', ') + (log.changed_fields.length > 6 ? ' (+' + (log.changed_fields.length - 6) + ')' : '')
                        : '-';

                    return '<tr>'
                        + '<td><small>' + esc(log.created_at || '-') + '</small></td>'
                        + '<td>' + modBadge + '</td>'
                        + '<td>' + actBadge + '</td>'
                        + '<td>' + srcBadge + '</td>'
                        + '<td><code>' + esc(log.record_code || ('#' + log.record_id)) + '</code></td>'
                        + '<td>' + esc(log.record_name || '-') + '</td>'
                        + '<td><div>' + esc(log.actor_name || '-') + '</div><small class="text-muted">' + esc(log.ip_address || '') + '</small></td>'
                        + '<td><small>' + fields + '</small>' + (log.note ? '<div class="text-muted"><small>' + esc(log.note) + '</small></div>' : '') + '</td>'
                        + '<td class="text-center"><button type="button" class="btn btn-xs btn-outline-info btn-log-diff" data-id="' + log.id + '"><i class="fas fa-eye"></i></button></td>'
                        + '</tr>';
                }).join('');

                $('#auditLogsTableBody').html(html);
            }).fail(function() {
                $('#auditLogsTableBody').html('<tr><td colspan="9" class="text-center text-danger py-4">Gagal menghubungi server.</td></tr>');
            });
        }

        $('#btnRefreshLogs').on('click', function() { loadAuditLogs(1); });
        $('#logFilterModule, #logFilterAction, #logFilterSource, #logFilterDateFrom, #logFilterDateTo').on('change', function() { loadAuditLogs(1); });
        $('#logFilterSearch').on('keypress', function(e) { if (e.which === 13) loadAuditLogs(1); });
        $('#btnLogPrevPage').on('click', function() { if (logPage > 1) loadAuditLogs(logPage - 1); });
        $('#btnLogNextPage').on('click', function() { if (logPage < logTotalPages) loadAuditLogs(logPage + 1); });

        $(document).on('click', '.btn-log-diff', function() {
            const id = $(this).data('id');
            $('#modalLogDiffBody').html('<div class="text-center text-muted py-4">Memuat detail perubahan...</div>');
            $('#modalLogDiffDetail').modal('show');

            $.getJSON(docsBaseUrl + '/logs/detail/' + id, function(resp) {
                if (!resp || !resp.status || !resp.data) {
                    $('#modalLogDiffBody').html('<div class="alert alert-danger">Data log tidak ditemukan.</div>');
                    return;
                }
                const d = resp.data;
                const diffs = d.diff_items || [];
                const rowsHtml = diffs.map(function(item) {
                    const beforeVal = (item.before === null || typeof item.before === 'undefined') ? '<span class="text-muted">-</span>' : '<code>' + esc(typeof item.before === 'object' ? JSON.stringify(item.before) : item.before) + '</code>';
                    const afterVal = (item.after === null || typeof item.after === 'undefined') ? '<span class="text-muted">-</span>' : '<code>' + esc(typeof item.after === 'object' ? JSON.stringify(item.after) : item.after) + '</code>';
                    return '<tr class="' + (item.is_changed ? 'diff-row-changed' : '') + '">'
                        + '<td><code>' + esc(item.field) + '</code></td>'
                        + '<td>' + beforeVal + '</td>'
                        + '<td>' + afterVal + '</td>'
                        + '</tr>';
                }).join('');

                const headerInfo = ''
                    + '<div class="row small mb-3">'
                    + '  <div class="col-md-6">'
                    + '    <table class="table table-sm table-bordered mb-0">'
                    + '      <tr><th style="width:140px;">Waktu</th><td><strong>' + esc(d.created_at) + '</strong></td></tr>'
                    + '      <tr><th>Modul / Aksi</th><td><code>' + esc(d.module) + '</code> &bull; <strong>' + esc(d.action) + '</strong> (' + esc(d.source) + ')</td></tr>'
                    + '      <tr><th>Data Target</th><td>#' + esc(d.record_id) + ' &bull; <code>' + esc(d.record_code || '-') + '</code> &mdash; ' + esc(d.record_name || '-') + '</td></tr>'
                    + '    </table>'
                    + '  </div>'
                    + '  <div class="col-md-6">'
                    + '    <table class="table table-sm table-bordered mb-0">'
                    + '      <tr><th style="width:140px;">Dilakukan Oleh</th><td><strong>' + esc(d.actor_name) + '</strong></td></tr>'
                    + '      <tr><th>Endpoint / IP</th><td><code>' + esc((d.http_method || '') + ' ' + (d.endpoint || '-')) + '</code> &bull; ' + esc(d.ip_address || '-') + '</td></tr>'
                    + '      <tr><th>Catatan</th><td>' + esc(d.note || '-') + '</td></tr>'
                    + '    </table>'
                    + '  </div>'
                    + '</div>'
                    + '<div class="table-responsive">'
                    + '  <table class="table table-sm table-bordered mb-0">'
                    + '    <thead class="thead-light"><tr><th style="width:220px;">Nama Kolom</th><th>Nilai Sebelum</th><th>Nilai Sesudah</th></tr></thead>'
                    + '    <tbody>' + (rowsHtml || '<tr><td colspan="3" class="text-center text-muted">Tidak ada rincian field.</td></tr>') + '</tbody>'
                    + '  </table>'
                    + '</div>';

                $('#modalLogDiffBody').html(headerInfo);
            });
        });

        // Manajemen API Key
        function loadApiClients() {
            if (!canManageKeys) return;
            $.getJSON(docsBaseUrl + '/clients', function(resp) {
                const rows = (resp && resp.status && Array.isArray(resp.data)) ? resp.data : [];
                if (!rows.length) {
                    $('#apiClientsTableBody').html('<tr><td colspan="8" class="text-center text-muted py-3">Belum ada API client.</td></tr>');
                    return;
                }
                const html = rows.map(function(c) {
                    const activeBadge = parseInt(c.is_active, 10) === 1
                        ? '<span class="badge badge-success">Aktif</span>'
                        : '<span class="badge badge-secondary">Nonaktif</span>';
                    return '<tr>'
                        + '<td><strong>' + esc(c.client_name) + '</strong></td>'
                        + '<td><code>' + esc(c.client_code) + '</code></td>'
                        + '<td>'
                        + '  <div class="input-group input-group-sm">'
                        + '    <input type="text" class="form-control form-control-sm" readonly value="' + esc(c.api_key) + '">'
                        + '    <div class="input-group-append"><button type="button" class="btn btn-outline-secondary btn-copy-text" data-copy="' + esc(c.api_key) + '"><i class="fas fa-copy"></i></button></div>'
                        + '  </div>'
                        + '</td>'
                        + '<td><small><code>' + esc(c.scopes) + '</code></small></td>'
                        + '<td><small>' + esc(c.allowed_ips || 'Semua IP') + '</small></td>'
                        + '<td><small>' + esc(c.last_used_at || 'Belum pernah') + (c.last_used_ip ? ' (' + esc(c.last_used_ip) + ')' : '') + '</small></td>'
                        + '<td>' + activeBadge + '</td>'
                        + '<td class="text-center">'
                        + '  <div class="btn-group btn-group-sm">'
                        + '    <button type="button" class="btn btn-warning btn-toggle-client" data-id="' + c.id + '" title="Aktif/Nonaktifkan"><i class="fas fa-power-off"></i></button>'
                        + '    <button type="button" class="btn btn-info btn-regen-client" data-id="' + c.id + '" title="Regenerate Key"><i class="fas fa-sync-alt"></i></button>'
                        + '    <button type="button" class="btn btn-danger btn-delete-client" data-id="' + c.id + '" data-name="' + esc(c.client_name) + '" title="Hapus"><i class="fas fa-trash"></i></button>'
                        + '  </div>'
                        + '</td>'
                        + '</tr>';
                }).join('');
                $('#apiClientsTableBody').html(html);
            });
        }

        $('#btnOpenModalNewKey').on('click', function() {
            $('#formNewApiClient')[0].reset();
            $('#modalNewApiClient').modal('show');
        });

        $('#formNewApiClient').on('submit', function(e) {
            e.preventDefault();
            const $submit = $(this).find('[type="submit"]');
            if ($submit.prop('disabled')) return;
            $submit.prop('disabled', true);
            $.post(docsBaseUrl + '/clients/store', $(this).serialize(), function(resp) {
                if (!resp || !resp.status) {
                    notify('error', 'Gagal', (resp && resp.message) || 'Gagal membuat API Key.');
                    return;
                }
                $('#modalNewApiClient').modal('hide');
                notify('success', 'Berhasil', resp.message);
                loadApiClients();
                if (resp.data && resp.data.api_key) {
                    $('#globalTestApiKey').val(resp.data.api_key);
                    renderAllSnippets();
                }
            }, 'json').fail(function(xhr) {
                notify('error', 'Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan.');
            }).always(function() {
                $submit.prop('disabled', false);
            });
        });

        $(document).on('click', '.btn-toggle-client', function() {
            $.post(docsBaseUrl + '/clients/toggle', { id: $(this).data('id') }, function(resp) {
                notify('success', 'Status Diperbarui', resp.message || 'Berhasil.');
                loadApiClients();
            }, 'json');
        });

        $(document).on('click', '.btn-regen-client', function() {
            const id = $(this).data('id');
            if (!confirm('Regenerate API Key ini? Key lama akan langsung tidak berlaku.')) return;
            $.post(docsBaseUrl + '/clients/regenerate', { id: id }, function(resp) {
                notify('success', 'Key Diperbarui', resp.message || 'API Key baru dibuat.');
                loadApiClients();
            }, 'json');
        });

        $(document).on('click', '.btn-delete-client', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            if (!confirm('Hapus API Client "' + name + '"?')) return;
            $.post(docsBaseUrl + '/clients/delete', { id: id }, function(resp) {
                notify('success', 'Terhapus', resp.message || 'API Client dihapus.');
                loadApiClients();
            }, 'json');
        });

        // Muat data saat tab dibuka
        $('a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
            const target = $(e.target).attr('href');
            if (target === '#tab-logs') {
                loadAuditLogs(1);
            } else if (target === '#tab-keys') {
                loadApiClients();
            }
        });

        // Sinkronkan preferensi environment tersimpan di localStorage jika ada
        try {
            const savedEnv = localStorage.getItem(ENV_STORAGE_KEY);
            if (savedEnv && envProfiles[savedEnv] && savedEnv !== activeEnv) {
                applyEnvironment(savedEnv, true);
            } else {
                renderAllSnippets();
            }
        } catch (e) {
            renderAllSnippets();
        }

        if (window.location.hash === '#tab-logs') {
            $('#tab-logs-link').tab('show');
        } else if (window.location.hash === '#tab-endpoints') {
            $('#tab-endpoints-link').tab('show');
        } else if (window.location.hash === '#tab-keys' && canManageKeys) {
            $('#tab-keys-link').tab('show');
        }
    });
</script>
