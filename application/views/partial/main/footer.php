<!-- jQuery -->
<script src="<?php echo base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
<!-- jQuery UI 1.11.4 -->
<script src="<?php echo base_url('assets/plugins/jquery-ui/jquery-ui.min.js') ?>"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
<script>
  $.widget.bridge('uibutton', $.ui.button)
</script>
<!-- Bootstrap 4 -->
<script src="<?php echo base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<!-- jQuery Knob Chart -->
<script src="<?php echo base_url('assets/plugins/jquery-knob/jquery.knob.min.js') ?>"></script>
<!-- daterangepicker -->
<script src="<?php echo base_url('assets/plugins/moment/moment.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/daterangepicker/daterangepicker.js') ?>"></script>
<!-- Tempusdominus Bootstrap 4 -->
<script src="<?php echo base_url('assets/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') ?>"></script>
<!-- Summernote -->
<script src="<?php echo base_url('assets/plugins/summernote/summernote-bs4.min.js') ?>"></script>
<!-- overlayScrollbars -->
<script src="<?php echo base_url('assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') ?>"></script>
<!-- DataTables -->
<script src="<?php echo base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-buttons/js/dataTables.buttons.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/jszip/jszip.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/pdfmake/pdfmake.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/pdfmake/vfs_fonts.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-buttons/js/buttons.html5.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-buttons/js/buttons.print.min.js') ?>"></script>
<script src="<?php echo base_url('assets/plugins/datatables-buttons/js/buttons.colVis.min.js') ?>"></script>
<!-- bs-custom-file-input -->
<script src="<?php echo base_url('assets/plugins/bs-custom-file-input/bs-custom-file-input.min.js') ?>"></script>
<!-- SweetAlert2 -->
<script src="<?php echo base_url('assets/plugins/sweetalert2/sweetalert2.all.js') ?>"></script>
<!-- Select2 -->
<script src="<?php echo base_url('assets/plugins/select2/js/select2.full.min.js') ?>"></script>
<!-- AdminLTE App -->
<script src="<?php echo base_url('assets/dist/js/adminlte.js') ?>"></script>

<script>
  $(document).ready(function() {
    $('#list_tb_opname').DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: "<?php echo site_url('stockopname'); ?>",
        type: "POST"
      }
    });
  });
</script>

<script>
  $(function() {
    $('#tb_schedule').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });


    $('#tbpricelist').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });

    $('#tbics_erp_diff').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });

    $('#fkcashonsite').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });

    // $('#tbics_byallbarang').DataTable({
    //   "paging": true,
    //   "lengthChange": false,
    //   "searching": true,
    //   "ordering": false,
    //   "info": true,
    //   "autoWidth": false,
    //   "responsive": true,
    // });

    $('#tb_masterbr_ics').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });

    $('#tb_ics_do').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });

    // $('#tb_ics_po').DataTable({
    //   "paging": true,
    //   "lengthChange": false,
    //   "searching": true,
    //   "ordering": false,
    //   "info": true,
    //   "autoWidth": false,
    //   "responsive": true,
    // });
    $('#tbgudang').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#dailyod').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#tracking_input_ics_byexp').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#ics_do_byexp').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#ics_po_byexp').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#tbics_pic').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#tbfakturbintang').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#forminputer').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
    $('#lsfakturbyrute').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": true,
      "ordering": false,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });

    if (!$.fn.DataTable.isDataTable('#tabelBongkaran')) $('#tabelBongkaran').DataTable({
        "paging": true, "lengthChange": true, "searching": true,
        "ordering": false, "info": true, "autoWidth": false, "responsive": true,
    });
    if (!$.fn.DataTable.isDataTable('#tabelKK')) $('#tabelKK').DataTable({
        "paging": true, "lengthChange": true, "searching": true,
        "ordering": false, "info": true, "autoWidth": false, "responsive": true,
    });
    if (!$.fn.DataTable.isDataTable('#tabelLK')) $('#tabelLK').DataTable({
        "paging": true, "lengthChange": true, "searching": true,
        "ordering": false, "info": true, "autoWidth": false, "responsive": true,
    });
    if (!$.fn.DataTable.isDataTable('#tabelArsip')) $('#tabelArsip').DataTable({
        "paging": true, "lengthChange": true, "searching": true,
        "ordering": false, "info": true, "autoWidth": false, "responsive": true,
    });
    if (!$.fn.DataTable.isDataTable('#tabelArsipKK')) $('#tabelArsipKK').DataTable({
        "paging": true, "lengthChange": true, "searching": true,
        "ordering": false, "info": true, "autoWidth": false, "responsive": true,
    });
    if (!$.fn.DataTable.isDataTable('#tabelArsipLK')) $('#tabelArsipLK').DataTable({
        "paging": true, "lengthChange": true, "searching": true,
        "ordering": false, "info": true, "autoWidth": false, "responsive": true,
    });
  });
</script>









<script>
(function() {
    function requestNotifPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }
    requestNotifPermission();

    function showInAppReturToast(item) {
        // Tampilkan toast in-app sekali per sesi jika Web Notification tidak aktif/diblokir
        var sessionKey = 'notif_retur_toast_' + item.id;
        if (sessionStorage.getItem(sessionKey)) return;
        sessionStorage.setItem(sessionKey, '1');

        if (typeof Swal !== 'undefined' && typeof Swal.mixin === 'function') {
            var Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: true,
                confirmButtonText: 'Lihat',
                showCloseButton: true,
                timer: 10000,
                timerProgressBar: true
            });
            Toast.fire({
                icon: 'info',
                title: item.title,
                text: item.body
            }).then(function(result) {
                if (result.isConfirmed && item.url) {
                    window.location.href = item.url;
                }
            });
        }
    }

    function pollReturNotifications() {
        var base_url = '<?= base_url() ?>';
        $.getJSON(base_url + 'retur_penjualan/get_pending_notifications', function(res) {
            if (res && res.status && res.data && res.data.length > 0) {
                res.data.forEach(function(item) {
                    var storageKey = 'notif_retur_' + item.id;
                    if ('Notification' in window && Notification.permission === 'granted') {
                        if (!localStorage.getItem(storageKey)) {
                            localStorage.setItem(storageKey, '1');
                            var notif = new Notification('🔔 ' + item.title, {
                                body: item.body,
                                icon: base_url + 'assets/images/Karisma.png',
                                badge: base_url + 'assets/images/Karisma.png',
                                tag: item.id,
                                requireInteraction: true
                            });
                            notif.onclick = function() {
                                window.focus();
                                window.location.href = item.url;
                                notif.close();
                            };
                        }
                    } else {
                        // Fallback in-app toast jika izin notifikasi browser belum granted/ditolak
                        showInAppReturToast(item);
                    }
                });
            }
        }).fail(function() {
            // Silently ignore errors
        });
    }

    setTimeout(function() {
        pollReturNotifications();
        setInterval(pollReturNotifications, 15000);
    }, 5000);
})();
</script>

<!-- Sinkronisasi Lokasi Presisi Perangkat (GPS Browser) Karisma ERP -->
<script>
(function() {
    if (!('geolocation' in navigator)) return;

    var syncKey = 'karisma_geo_synced';
    var lastSync = sessionStorage.getItem(syncKey);
    var now = Date.now();
    // Jika sudah sinkron dengan sukses dalam 15 menit terakhir, hindari request berlebih
    if (lastSync && (now - parseInt(lastSync, 10)) < 900000) {
        return;
    }

    navigator.geolocation.getCurrentPosition(function(pos) {
        var lat = pos.coords.latitude;
        var lng = pos.coords.longitude;
        var acc = Math.round(pos.coords.accuracy || 0);

        sessionStorage.setItem(syncKey, now.toString());

        var updateUrl = '<?= base_url("admin/access_log/update_location") ?>';

        function sendLocationData(district, city, region, country) {
            if (typeof $ !== 'undefined') {
                $.ajax({
                    url: updateUrl,
                    type: 'POST',
                    data: {
                        latitude: lat,
                        longitude: lng,
                        accuracy: acc,
                        district: district || '',
                        city: city || '',
                        region: region || '',
                        country: country || 'Indonesia'
                    },
                    dataType: 'json',
                    success: function() {
                        // Koordinat presisi GPS berhasil diperbarui
                    }
                });
            }
        }

        // Reverse-geocoding sisi browser untuk mendeteksi nama kecamatan presisi
        if (window.fetch) {
            fetch('https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=' + lat + '&longitude=' + lng + '&localityLanguage=id')
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    var district = '';
                    if (data && data.localityInfo && data.localityInfo.administrative) {
                        for (var i = 0; i < data.localityInfo.administrative.length; i++) {
                            var it = data.localityInfo.administrative[i];
                            if (it.name && (it.name.indexOf('Kecamatan') !== -1 || it.name.indexOf('Distrik') !== -1)) {
                                district = it.name;
                                break;
                            }
                        }
                    }
                    if (!district && data.locality) {
                        district = 'Kec. ' + data.locality;
                    }
                    sendLocationData(district, data.city || data.locality || '', data.principalSubdivision || '', data.countryName || 'Indonesia');
                })
                .catch(function() {
                    sendLocationData('', '', '', '');
                });
        } else {
            sendLocationData('', '', '', '');
        }
    }, function(err) {
        // User belum mengizinkan akses lokasi atau perangkat belum mengaktifkan GPS/Location service
    }, {
        enableHighAccuracy: true,
        timeout: 15000,
        maximumAge: 60000
    });
})();
</script>

</body>

</html>
