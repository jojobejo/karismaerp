<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/

// Sistem Routes
$route['default_controller'] = 'Auth/index';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Portal Dashboard
$route['portal'] = 'Portal/index';
$route['auth'] = 'Auth/index';
$route['Auth'] = 'Auth/index';

//Auth Login
$route['process']                                   = 'Auth/process';
$route['logout']                                    = 'Auth/logout';
$route['dashboard']                                 = 'Dashboard/index';
$route['dashboad']                                  = 'Dashboard/index';
$route['dasboard']                                  = 'Dashboard/index';

// MODUL SEMUA TRANSAKSI (ADMIN & ADMPNJ)
$route['admin/transaksi']                                    = 'admin/C_Transaksi/index';
$route['admin/transaksi/data']                               = 'admin/C_Transaksi/ajax_get_transactions';
$route['admin/transaksi/detail/(:any)/(:any)']               = 'admin/C_Transaksi/ajax_get_detail/$1/$2';
$route['admin/transaksi/journal-preview/(:any)/(:any)']      = 'admin/C_Transaksi/ajax_get_journal_preview/$1/$2';
$route['admin/transaksi/edit-data/(:any)/(:any)']            = 'admin/C_Transaksi/ajax_get_edit_data/$1/$2';
$route['admin/transaksi/update']                             = 'admin/C_Transaksi/ajax_update_transaction';
$route['admin/transaksi/repost']                             = 'admin/C_Transaksi/ajax_repost_transaction';
$route['admin/transaksi/unpost']                             = 'admin/C_Transaksi/ajax_unpost_transaction';
$route['admin/transaksi/delete']                             = 'admin/C_Transaksi/ajax_delete_transaction';
$route['admin/transaksi/bulk-unpost-journals']                = 'admin/C_Transaksi/ajax_bulk_unpost_journals';
$route['admin/transaksi/bulk-delete-journals']                = 'admin/C_Transaksi/ajax_bulk_delete_journals';
$route['admin/transaksi/activity-logs']                      = 'admin/C_Transaksi/ajax_get_activity_logs';
$route['admin/transaksi/export']                             = 'admin/C_Transaksi/export_excel';
$route['transaksi']                                          = 'admin/C_Transaksi/index';

// STOCKOPNAME
$route['admin/stockopname']                        = 'admin/C_Stockopname/index';
$route['admin/stockopname/monitoring']             = 'admin/C_Stockopname/monitoring';
$route['admin/stockopname/monitoring/activity-log'] = 'admin/C_Stockopname/monitoring_activity_log';
$route['admin/stockopname/monitoring/pending-opname'] = 'admin/C_Stockopname/monitoring_pending_opname';
$route['admin/stockopname/monitoring/request-opname'] = 'admin/C_Stockopname/monitoring_request_opname';
$route['admin/stockopname/ajax-affirm-request-opname-bulk'] = 'admin/C_Stockopname/ajax_affirm_request_opname_bulk';
$route['admin/stockopname/monitoring/manual-opname'] = 'admin/C_Stockopname/monitoring_manual_opname';
$route['admin/stockopname/ajax-affirm-manual-opname-bulk'] = 'admin/C_Stockopname/ajax_affirm_manual_opname_bulk';
$route['admin/stockopname/monitoring/summary']     = 'admin/C_Stockopname/monitoring_summary';
$route['admin/stockopname/monitoring/activity']    = 'admin/C_Stockopname/monitoring_activity';
$route['admin/stockopname/monitoring/compare-all'] = 'admin/C_Stockopname/monitoring_compare_all';
$route['admin/stockopname/monitoring/compare-lot'] = 'admin/C_Stockopname/monitoring_compare_lot';
$route['admin/stockopname/pending-mode']           = 'admin/C_Stockopname/ajax_set_pending_calculation_mode';
$route['admin/stockopname/monitoring/export-excel/(:any)'] = 'admin/C_Stockopname/monitoring_export_excel/$1';
$route['admin/stockopname/monitoring/export-excel'] = 'admin/C_Stockopname/monitoring_export_excel';
$route['admin/stockopname/detail_input_opname/update'] = 'admin/C_Stockopname/ajax_update_input_opname';
$route['admin/stockopname/detail_input_opname/delete'] = 'admin/C_Stockopname/ajax_delete_input_opname';
$route['admin/stockopname/detail_input_opname/repost'] = 'admin/C_Stockopname/ajax_repost_input_opname';
$route['admin/stockopname/detail_input_opname/add_request'] = 'admin/C_Stockopname/ajax_add_request_item';
$route['admin/stockopname/detail_input_opname/delete_request'] = 'admin/C_Stockopname/ajax_delete_request_item';
$route['admin/stockopname/detail_input_opname/add_input'] = 'admin/C_Stockopname/ajax_add_input_opname_detail';
$route['admin/stockopname/detail_input_opname/delete_master_item'] = 'admin/C_Stockopname/ajax_delete_master_item_detail';
$route['admin/stockopname/detail_input_opname/update_dimensi'] = 'admin/C_Stockopname/ajax_update_detail_dimensi';
$route['admin/stockopname/detail_input_opname'] = 'admin/C_Stockopname/detail_input_opname';
$route['admin/stockopname/detail_input_opname/(:any)'] = 'admin/C_Stockopname/detail_input_opname/$1';
$route['admin/stockopname/widgets']                = 'admin/C_Stockopname/widgets';
$route['admin/stockopname/list']                   = 'admin/C_Stockopname/list';
$route['admin/stockopname/demo-preview']           = 'admin/C_Stockopname/demo_preview';
$route['admin/stockopname/input']                  = 'admin/C_Stockopname/input_opname';
$route['admin/stockopname/input/lookup']           = 'admin/C_Stockopname/ajax_input_lookup';
$route['admin/stockopname/input/save']             = 'admin/C_Stockopname/ajax_input_save';
$route['admin/stockopname/input/manual/barang']    = 'admin/C_Stockopname/ajax_manual_barang';
$route['admin/stockopname/input/manual/lot']       = 'admin/C_Stockopname/ajax_manual_lot';
$route['admin/stockopname/input/manual/expired']   = 'admin/C_Stockopname/ajax_manual_expired';
$route['admin/stockopname/input/manual/save']      = 'admin/C_Stockopname/ajax_manual_save';
$route['admin/stockopname/input/request/save']     = 'admin/C_Stockopname/ajax_request_save';
$route['stockopname/input']                        = 'admin/C_Stockopname/input_opname';
$route['stockopname/history-input']                = 'admin/C_Stockopname/history_input';
$route['stockopname/history-input/delete']         = 'admin/C_Stockopname/ajax_delete_history_input';
$route['supervisi-opname']                         = 'admin/C_Stockopname/supervisor_opname';
$route['supervisi-opname/afirmasi']                = 'admin/C_Stockopname/ajax_supervisor_affirm_request';
$route['supervisi-opname/tracking']                = 'admin/C_Stockopname/supervisor_tracking';
$route['supervisi-opname/tracking/list']           = 'admin/C_Stockopname/ajax_supervisor_tracking_list';
$route['admin/stockopname/history-input']          = 'admin/C_Stockopname/history_input';
$route['admin/stockopname/history-input/delete']   = 'admin/C_Stockopname/ajax_delete_history_input';
$route['admin/stockopname/master_opname']          = 'admin/C_Stockopname/master_barang';
$route['admin/stockopname/master_opname/widgets']  = 'admin/C_Stockopname/master_barang_widgets';
$route['admin/stockopname/master_opname/list']     = 'admin/C_Stockopname/ajax_master_barang_list';
$route['admin/stockopname/master_opname/ajax-list'] = 'admin/C_Stockopname/ajax_master_barang_list';
$route['admin/stockopname/master_opname/detail']   = 'admin/C_Stockopname/ajax_master_barang_detail';
$route['admin/stockopname/master_opname/update']   = 'admin/C_Stockopname/ajax_update_master_barang';
$route['admin/stockopname/master_opname/item-search'] = 'admin/C_Stockopname/ajax_master_barang_source_search';
$route['admin/stockopname/master_opname/create']   = 'admin/C_Stockopname/ajax_create_master_barang';
$route['admin/stockopname/master_barang']          = 'admin/C_Stockopname/master_barang_catalog';
$route['admin/stockopname/master_barang/list']     = 'admin/C_Stockopname/ajax_master_barang_catalog_list';
$route['admin/stockopname/master_barang/create']   = 'admin/C_Stockopname/ajax_create_master_barang_catalog';
$route['admin/stockopname/master_barang/update']   = 'admin/C_Stockopname/ajax_update_master_barang_catalog';
$route['admin/stockopname/master_barang/document/upload'] = 'admin/C_Stockopname/ajax_upload_master_barang_document';
$route['admin/stockopname/master_barang/document/view/(:num)'] = 'admin/C_Stockopname/view_master_barang_document/$1';
$route['admin/stockopname/barang-pending']         = 'admin/C_Stockopname/barang_pending';
$route['admin/stockopname/barang-pending/list']    = 'admin/C_Stockopname/ajax_barang_pending_list';
$route['admin/stockopname/barang-pending/detail']  = 'admin/C_Stockopname/ajax_barang_pending_detail';
$route['admin/stockopname/barang-pending/save']    = 'admin/C_Stockopname/ajax_save_barang_pending';
$route['admin/stockopname/barang-pending/delete']  = 'admin/C_Stockopname/ajax_delete_barang_pending';
$route['admin/stockopname/barang-pending/export-csv'] = 'admin/C_Stockopname/barang_pending_export_csv';
$route['admin/stockopname/master_opname/qty-zero'] = 'admin/C_Stockopname/master_barang_qty_zero';
$route['admin/stockopname/master_opname/qty-zero/list'] = 'admin/C_Stockopname/ajax_master_barang_qty_zero_list';
$route['admin/stockopname/master_opname/qty-zero/ajax-list'] = 'admin/C_Stockopname/ajax_master_barang_qty_zero_list';
$route['admin/stockopname/master_opname/qty-zero/detail'] = 'admin/C_Stockopname/ajax_master_barang_qty_zero_detail';
$route['admin/stockopname/master_opname/qty-zero/generate-qrcode'] = 'admin/C_Stockopname/ajax_generate_qrcode_qty_zero';
$route['admin/stockopname/master_opname/qty-zero/preview-asset'] = 'admin/C_Stockopname/ajax_preview_asset_qty_zero';
$route['admin/stockopname/master_opname/qty-zero/print-preview-asset'] = 'admin/C_Stockopname/print_preview_asset_qty_zero';
$route['admin/stockopname/master_opname/qty-zero/print-qrcode/(:num)'] = 'admin/C_Stockopname/print_qrcode_qty_zero/$1';
$route['admin/stockopname/qrcode/summary']         = 'admin/C_Stockopname/qrcode_summary';
$route['admin/stockopname/qrcode/generate_batch']  = 'admin/C_Stockopname/qrcode_generate_batch';
$route['admin/stockopname/qrcode/retry_failed']    = 'admin/C_Stockopname/qrcode_retry_failed';
$route['admin/stockopname/qrcode/failed_list']     = 'admin/C_Stockopname/qrcode_failed_list';
$route['admin/stockopname/qrcode/reset']           = 'admin/C_Stockopname/qrcode_reset';
$route['admin/stockopname/qrcode/qty-zero/summary'] = 'admin/C_Stockopname/qrcode_qty_zero_summary';
$route['admin/stockopname/qrcode/qty-zero/generate_batch'] = 'admin/C_Stockopname/qrcode_qty_zero_generate_batch';
$route['admin/stockopname/qrcode/qty-zero/retry_failed'] = 'admin/C_Stockopname/qrcode_qty_zero_retry_failed';
$route['admin/stockopname/qrcode/qty-zero/failed_list'] = 'admin/C_Stockopname/qrcode_qty_zero_failed_list';
$route['admin/stockopname/master_opname/generate-qrcode'] = 'admin/C_Stockopname/ajax_generate_qrcode';
$route['admin/stockopname/master_opname/generate-qrcode-all'] = 'admin/C_Stockopname/ajax_generate_all_qrcode';
$route['admin/stockopname/master_opname/generate-barcode'] = 'admin/C_Stockopname/ajax_generate_barcode';
$route['admin/stockopname/master_opname/preview-asset'] = 'admin/C_Stockopname/ajax_preview_asset';
$route['admin/stockopname/master_opname/print-preview-asset'] = 'admin/C_Stockopname/print_preview_asset';
$route['admin/stockopname/master_opname/positive-qty-pcs-ids'] = 'admin/C_Stockopname/ajax_master_barang_positive_qty_pcs_ids';
$route['admin/stockopname/master_opname/print-sebagian'] = 'admin/C_Stockopname/print_kartu_stock_sebagian';
$route['admin/stockopname/master_opname/print-kartu-stock-3075-3267'] = 'admin/C_Stockopname/print_kartu_stock_3075_3267';
$route['admin/stockopname/master_opname/print-qrcode/(:num)'] = 'admin/C_Stockopname/print_qrcode/$1';

// Penilaian Lingkungan Kantor alias route
$route['penilaian_lingkungan']                      = 'hrd/C_Hrd/penilaian_lingkungan';

//DAILY STOCK AHMAD & PENDINGPO
$route['keuangan/pembelian']                         = 'keuangan/C_Keuangan/menu_pembelian';
$route['keuangan/penjualan']                         = 'keuangan/C_Keuangan/menu_penjualan';
$route['keuangan/pembayaran']                       = 'keuangan/C_pembayaran';
$route['keuangan/pembayaran/collection']            = 'keuangan/C_pembayaran/collection';
$route['keuangan/piutang-saldo-awal']                = 'keuangan/C_PiutangSaldoAwal/index';
$route['keuangan/piutang-saldo-awal/template']       = 'keuangan/C_PiutangSaldoAwal/template';
$route['keuangan/piutang-saldo-awal/preview']        = 'keuangan/C_PiutangSaldoAwal/preview';
$route['keuangan/piutang-saldo-awal/import']         = 'keuangan/C_PiutangSaldoAwal/import';
$route['keuangan/piutang-saldo-awal/bayar/(:num)']   = 'keuangan/C_PiutangSaldoAwal/bayar/$1';
$route['keuangan/pembayaran/export-excel']          = 'keuangan/C_pembayaran/export_excel';
$route['keuangan/pembayaran/get_payment_history_json'] = 'keuangan/C_pembayaran/get_payment_history_json';
$route['keuangan/pembayaran/history']               = 'keuangan/C_pembayaran/history';
$route['keuangan/pembayaran/customer/(:any)']       = 'keuangan/C_pembayaran/customer/$1';
$route['keuangan/pembayaran/bayar/(:num)']          = 'keuangan/C_pembayaran/bayar/$1';
$route['keuangan/pembayaran/simpan/(:num)']         = 'keuangan/C_pembayaran/simpan/$1';
$route['keuangan/pembayaran/cair/(:num)']           = 'keuangan/C_pembayaran/cair/$1';
$route['keuangan/pembayaran/kasir']                 = 'keuangan/C_pembayaran/kasir';
$route['keuangan/pembayaran/kasir_customer/(:any)'] = 'keuangan/C_pembayaran/kasir_customer/$1';
$route['keuangan/pembayaran/kasir_bayar/(:any)']    = 'keuangan/C_pembayaran/kasir_bayar/$1';
$route['keuangan/pembayaran/kasir_simpan/(:any)']   = 'keuangan/C_pembayaran/kasir_simpan/$1';
$route['keuangan/pembayaran-supplier']              = 'keuangan/C_PembayaranSupplier';
$route['keuangan/pembayaran-supplier/supplier/(:num)'] = 'keuangan/C_PembayaranSupplier/supplier/$1';
$route['keuangan/pembayaran-supplier/form/(:num)']  = 'keuangan/C_PembayaranSupplier/form/$1';
$route['keuangan/pembayaran-supplier/post']         = 'keuangan/C_PembayaranSupplier/post';
$route['keuangan/pembayaran-supplier/potong-retur/(:num)'] = 'keuangan/C_PembayaranSupplier/form_potong_retur/$1';
$route['keuangan/pembayaran-supplier/post-potong-retur'] = 'keuangan/C_PembayaranSupplier/post_potong_retur';
$route['keuangan/pembayaran-supplier/history']      = 'keuangan/C_PembayaranSupplier/history';
$route['keuangan/pembayaran-supplier/void/(:num)']  = 'keuangan/C_PembayaranSupplier/void/$1';
$route['keuangan/pembayaran/bayar/(:any)']          = 'keuangan/C_pembayaran/bayar/$1';
$route['keuangan/pembayaran/simpan/(:any)']         = 'keuangan/C_pembayaran/simpan/$1';
$route['keuangan/pembayaran/cair/(:any)']           = 'keuangan/C_pembayaran/cair/$1';
$route['keuangan/pembayaran/ajax_unpost_pembayaran'] = 'keuangan/C_pembayaran/ajax_unpost_pembayaran';
$route['keuangan/pembayaran/ajax_post_pembayaran']   = 'keuangan/C_pembayaran/ajax_post_pembayaran';

// REPORT JURNAL TRANSAKSI
$route['keuangan/report_jurnal']              = 'keuangan/C_ReportJurnal/index';
$route['keuangan/report_jurnal/data']         = 'keuangan/C_ReportJurnal/get_data_json';
$route['keuangan/report_jurnal/export_excel'] = 'keuangan/C_ReportJurnal/export_excel';
$route['keuangan/report_jurnal/export_csv']   = 'keuangan/C_ReportJurnal/export_csv';
$route['keuangan/pembayaran/ajax_delete_pembayaran'] = 'keuangan/C_pembayaran/ajax_delete_pembayaran';
$route['keuangan/pembayaran/print_bukti/(:any)']     = 'keuangan/C_pembayaran/print_bukti/$1';
$route['keuangan/pembayaran/print_bukti']            = 'keuangan/C_pembayaran/print_bukti';
$route['keuangan/pembayaran/print_faktur_konsinyasi/(:num)'] = 'keuangan/C_pembayaran/print_faktur_konsinyasi/$1';
$route['test-market']                                = 'sales/C_TestMarket/index';
$route['test-market/barang/(:any)']                  = 'sales/C_TestMarket/detail_barang/$1';
$route['purchasing/konsinyasi/print_faktur/(:num)']  = 'purchasing/C_Konsinyasi/print_faktur/$1';
$route['purchasing/konsinyasi/export-barang-laku']   = 'purchasing/C_Konsinyasi/export_barang_laku';
$route['purchasing/konsinyasi/export-riwayat-lunas'] = 'purchasing/C_Konsinyasi/export_riwayat_lunas';
$route['purchasing/konsinyasi']                      = 'purchasing/C_Konsinyasi/index';
$route['purchasing/konsinyasi/(:any)']               = 'purchasing/C_Konsinyasi/$1';
$route['laporan']                                   = 'keuangan/C_Laporan/index';
$route['laporan/keuangan']                          = 'keuangan/C_Laporan/keuangan';
$route['laporan/keuangan/jurnal-transaksi']         = 'keuangan/C_Laporan/jurnal_transaksi_report';
$route['laporan/keuangan/jurnal-transaksi-data']    = 'keuangan/C_Laporan/jurnal_transaksi_data';
$route['laporan/keuangan/buku-besar/(:any)']        = 'keuangan/C_Laporan/buku_besar_zahir_report/$1';
$route['laporan/keuangan/kas-bank/jurnal-kas-keluar'] = 'keuangan/C_Laporan/buku_besar_zahir_report/jurnal-kas-keluar';
$route['laporan/keuangan/kas-bank/jurnal-kas-masuk']  = 'keuangan/C_Laporan/buku_besar_zahir_report/jurnal-kas-masuk';
$route['laporan/keuangan/buku-besar-data']          = 'keuangan/C_Laporan/buku_besar_zahir_data';
$route['laporan/keuangan/arus-kas-rangkuman']       = 'keuangan/C_Laporan/arus_kas_rangkuman';
$route['laporan/keuangan/arus-kas-rincian']         = 'keuangan/C_Laporan/arus_kas_rincian';
$route['laporan/keuangan/arus-kas-export/(:any)']   = 'keuangan/C_Laporan/arus_kas_export/$1';
$route['laporan/keuangan/laba-rugi']                 = 'keuangan/C_Laporan/laba_rugi_standar';
$route['laporan/keuangan/laba-rugi-ytd']             = 'keuangan/C_Laporan/laba_rugi_ytd';
$route['laporan/keuangan/laba-rugi-perbandingan-2']  = 'keuangan/C_Laporan/laba_rugi_perbandingan_2';
$route['laporan/keuangan/laba-rugi-anggaran']        = 'keuangan/C_Laporan/laba_rugi_anggaran';
$route['laporan/keuangan/laba-rugi-perbandingan-4']  = 'keuangan/C_Laporan/laba_rugi_perbandingan_4';
$route['laporan/keuangan/laba-rugi-export/(:any)']   = 'keuangan/C_Laporan/laba_rugi_export/$1';
$route['laporan/keuangan/neraca']                     = 'keuangan/C_Laporan/neraca_standar';
$route['laporan/keuangan/neraca-saldo']               = 'keuangan/C_Laporan/neraca_saldo';
$route['laporan/keuangan/neraca-12-bulan']            = 'keuangan/C_Laporan/neraca_12_bulan';
$route['laporan/keuangan/neraca-perbandingan-2']      = 'keuangan/C_Laporan/neraca_perbandingan_2';
$route['laporan/keuangan/neraca-anggaran']            = 'keuangan/C_Laporan/neraca_anggaran';
$route['laporan/keuangan/neraca-perbandingan-4']      = 'keuangan/C_Laporan/neraca_perbandingan_4';
$route['laporan/keuangan/neraca-export/(:any)']       = 'keuangan/C_Laporan/neraca_export/$1';
$route['laporan/penjualan']                         = 'keuangan/C_Laporan/penjualan';
$route['laporan/pembelian']                         = 'keuangan/C_Laporan/pembelian';
$route['laporan/barang']                            = 'keuangan/C_Laporan/barang';
$route['laporan/barang/kartu-stock-gudang']         = 'keuangan/C_Laporan/kartu_stock_gudang_report';
$route['laporan/barang/kartu-stock-gudang-data']    = 'keuangan/C_Laporan/kartu_stock_gudang_data';
$route['laporan/barang/kartu-stock-konsinyasi']      = 'keuangan/C_Laporan/kartu_stock_konsinyasi_report';
$route['laporan/barang/kartu-stock-konsinyasi-data'] = 'keuangan/C_Laporan/kartu_stock_konsinyasi_data';
$route['laporan/barang/kartu-stock-pajak']           = 'keuangan/C_Laporan/kartu_stock_pajak_report';
$route['laporan/barang/kartu-stock-pajak-data']      = 'keuangan/C_Laporan/kartu_stock_pajak_data';
$route['laporan/barang/kartu-stock-a']               = 'keuangan/C_Laporan/kartu_stock_a_report';
$route['laporan/barang/kartu-stock-a-data']          = 'keuangan/C_Laporan/kartu_stock_a_data';
$route['laporan/lainnya']                           = 'keuangan/C_Laporan/lainnya';
$route['laporan/lainnya/tagpd']                     = 'keuangan/C_Laporan/tagpd_report';
$route['laporan/lainnya/tagpd-data']                = 'keuangan/C_Laporan/tagpd_data';
$route['laporan/lainnya/tagpd-export']              = 'keuangan/C_Laporan/tagpd_export';
$route['laporan/lainnya/operasional']               = 'keuangan/C_Laporan/operasional_report';
$route['laporan/lainnya/operasional-data']          = 'keuangan/C_Laporan/operasional_data';
$route['laporan/lainnya/operasional-export']        = 'keuangan/C_Laporan/operasional_export';
$route['laporan/penjualan/efaktur']                   = 'keuangan/C_Laporan/efaktur_penjualan_report';
$route['laporan/penjualan/uang-muka']                 = 'keuangan/C_Laporan/uang_muka_penjualan_report';
$route['laporan/penjualan/efaktur-data']              = 'keuangan/C_Laporan/efaktur_penjualan_data';
$route['laporan/penjualan/rincian']                   = 'keuangan/C_Laporan/penjualan_zahir_report/rincian';
$route['laporan/penjualan/negatif-rangkuman']         = 'keuangan/C_Laporan/penjualan_zahir_report/negatif-rangkuman';
$route['laporan/penjualan/negatif-sederhana']         = 'keuangan/C_Laporan/penjualan_zahir_report/negatif-sederhana';
$route['laporan/penjualan/per-mata-uang-rangkuman']       = 'keuangan/C_Laporan/penjualan_zahir_report/per-mata-uang-rangkuman';
$route['laporan/penjualan/per-salesman-faktur']           = 'keuangan/C_Laporan/penjualan_zahir_report/per-salesman-faktur';
$route['laporan/penjualan/per-kelompok-pelanggan-faktur'] = 'keuangan/C_Laporan/penjualan_zahir_report/per-kelompok-pelanggan-faktur';
$route['laporan/penjualan/sederhana']                     = 'keuangan/C_Laporan/penjualan_zahir_report/sederhana';
$route['laporan/penjualan/per-mata-uang-sederhana']       = 'keuangan/C_Laporan/penjualan_zahir_report/per-mata-uang-sederhana';
$route['laporan/penjualan/per-kelompok-salesman']         = 'keuangan/C_Laporan/penjualan_zahir_report/per-kelompok-salesman';
$route['laporan/penjualan/retur-rangkuman']               = 'keuangan/C_Laporan/penjualan_zahir_report/retur-rangkuman';
$route['laporan/penjualan/retur-sederhana']               = 'keuangan/C_Laporan/penjualan_zahir_report/retur-sederhana';
$route['laporan/penjualan/retur-rincian']                 = 'keuangan/C_Laporan/penjualan_zahir_report/retur-rincian';
$route['laporan/penjualan/zahir-data']                = 'keuangan/C_Laporan/penjualan_zahir_data';
$route['laporan/penjualan/jurnal-penjualan']          = 'keuangan/C_Laporan/jurnal_penjualan_report';
$route['laporan/penjualan/jurnal-potongan']           = 'keuangan/C_Laporan/jurnal_potongan_report';
$route['laporan/piutang/kartu-piutang-salesman']           = 'keuangan/C_Laporan/piutang_zahir_report/kartu-piutang-salesman';
$route['laporan/piutang/kartu-piutang-mata-uang-dasar']    = 'keuangan/C_Laporan/piutang_zahir_report/kartu-piutang-mata-uang-dasar';
$route['laporan/piutang/kartu-piutang-salesman-rangkuman'] = 'keuangan/C_Laporan/piutang_zahir_report/kartu-piutang-salesman-rangkuman';
$route['laporan/piutang/mutasi-piutang']                   = 'keuangan/C_Laporan/piutang_zahir_report/mutasi-piutang';
$route['laporan/piutang/pembayaran-pelanggan']             = 'keuangan/C_Laporan/piutang_zahir_report/pembayaran-pelanggan';
$route['laporan/piutang/piutang-per-mata-uang-rangkuman']  = 'keuangan/C_Laporan/piutang_zahir_report/piutang-per-mata-uang-rangkuman';
$route['laporan/piutang/piutang-per-pelanggan-rincian']    = 'keuangan/C_Laporan/piutang_zahir_report/piutang-per-pelanggan-rincian';
$route['laporan/piutang/piutang-per-salesman-rangkuman']   = 'keuangan/C_Laporan/piutang_zahir_report/piutang-per-salesman-rangkuman';
$route['laporan/piutang/piutang-per-salesman-rincian']     = 'keuangan/C_Laporan/piutang_zahir_report/piutang-per-salesman-rincian';
$route['laporan/piutang/piutang-per-mata-uang-rincian']    = 'keuangan/C_Laporan/piutang_zahir_report/piutang-per-mata-uang-rincian';
$route['laporan/piutang/surat-tagihan-pelanggan']          = 'keuangan/C_Laporan/piutang_zahir_report/surat-tagihan-pelanggan';
$route['laporan/piutang/zahir-data']                       = 'keuangan/C_Laporan/piutang_zahir_data';
$route['laporan/pembelian/jurnal-pembelian']               = 'keuangan/C_Laporan/pembelian_zahir_report/jurnal-pembelian';
$route['laporan/pembelian/jurnal-diskon']                  = 'keuangan/C_Laporan/pembelian_zahir_report/jurnal-diskon';
$route['laporan/pembelian/penerimaan-barang-harian']       = 'keuangan/C_Laporan/pembelian_zahir_report/penerimaan-barang-harian';
$route['laporan/pembelian/rincian']                        = 'keuangan/C_Laporan/pembelian_zahir_report/rincian';
$route['laporan/pembelian/efaktur']                        = 'keuangan/C_Laporan/pembelian_zahir_report/efaktur';
$route['laporan/pembelian/pesanan-rincian']                = 'keuangan/C_Laporan/pembelian_zahir_report/pesanan-rincian';
$route['laporan/pembelian/sederhana']                      = 'keuangan/C_Laporan/pembelian_zahir_report/sederhana';
$route['laporan/pembelian/negatif-rangkuman']              = 'keuangan/C_Laporan/pembelian_zahir_report/negatif-rangkuman';
$route['laporan/pembelian/pengiriman-rangkuman']           = 'keuangan/C_Laporan/pembelian_zahir_report/pengiriman-rangkuman';
$route['laporan/pembelian/purchase-return']                = 'keuangan/C_Laporan/pembelian_zahir_report/purchase-return';
$route['laporan/pembelian/retur-rincian']                  = 'keuangan/C_Laporan/pembelian_zahir_report/retur-rincian';
$route['laporan/pembelian/retur-sederhana']                = 'keuangan/C_Laporan/pembelian_zahir_report/retur-sederhana';
$route['laporan/pembelian/pesanan-sederhana']              = 'keuangan/C_Laporan/pembelian_zahir_report/pesanan-sederhana';
$route['laporan/pembelian/pesanan-status-pengiriman']      = 'keuangan/C_Laporan/pembelian_zahir_report/pesanan-status-pengiriman';
$route['laporan/pembelian/zahir-data']                     = 'keuangan/C_Laporan/pembelian_zahir_data';
$route['laporan/hutang/rincian-mata-uang-dasar']           = 'keuangan/C_Laporan/hutang_zahir_report/rincian-mata-uang-dasar';
$route['laporan/hutang/kartu-hutang-mata-uang-dasar']      = 'keuangan/C_Laporan/hutang_zahir_report/kartu-hutang-mata-uang-dasar';
$route['laporan/hutang/mutasi-hutang-mata-uang-dasar']     = 'keuangan/C_Laporan/hutang_zahir_report/mutasi-hutang-mata-uang-dasar';
$route['laporan/hutang/pembayaran-hutang-mata-uang-dasar'] = 'keuangan/C_Laporan/hutang_zahir_report/pembayaran-hutang-mata-uang-dasar';
$route['laporan/hutang/rangkuman-hutang-mata-uang-dasar']  = 'keuangan/C_Laporan/hutang_zahir_report/rangkuman-hutang-mata-uang-dasar';
$route['laporan/hutang/zahir-data']                        = 'keuangan/C_Laporan/hutang_zahir_data';
$route['laporan/barang/kartu-stok-umum']                   = 'keuangan/C_Laporan/barang_zahir_report/kartu-stok-umum';
$route['laporan/barang/analisa-per-gudang']                = 'keuangan/C_Laporan/barang_zahir_report/analisa-per-gudang';
$route['laporan/barang/barang-dibeli']                     = 'keuangan/C_Laporan/barang_zahir_report/barang-dibeli';
$route['laporan/barang/barang-terjual']                    = 'keuangan/C_Laporan/barang_zahir_report/barang-terjual';
$route['laporan/barang/daftar-barang-umum']                = 'keuangan/C_Laporan/barang_zahir_report/daftar-barang-umum';
$route['laporan/barang/daftar-barang-per-gudang']          = 'keuangan/C_Laporan/barang_zahir_report/daftar-barang-per-gudang';
$route['laporan/barang/daftar-harga-jual']                 = 'keuangan/C_Laporan/barang_zahir_report/daftar-harga-jual';
$route['laporan/barang/jurnal-persediaan']                 = 'keuangan/C_Laporan/barang_zahir_report/jurnal-persediaan';
$route['laporan/barang/kartu-stok-per-pemasok-per-gudang'] = 'keuangan/C_Laporan/barang_zahir_report/kartu-stok-per-pemasok-per-gudang';
$route['laporan/barang/formulir-stok-opname']              = 'keuangan/C_Laporan/barang_zahir_report/formulir-stok-opname';
$route['laporan/barang/transaksi-semua']                   = 'keuangan/C_Laporan/barang_zahir_report/transaksi-semua';
$route['laporan/barang/transaksi-pemakaian-penyesuaian']   = 'keuangan/C_Laporan/barang_zahir_report/transaksi-pemakaian-penyesuaian';
$route['laporan/barang/mutasi-per-gudang']                 = 'keuangan/C_Laporan/barang_zahir_report/mutasi-per-gudang';
$route['laporan/barang/mutasi-umum']                       = 'keuangan/C_Laporan/barang_zahir_report/mutasi-umum';
$route['laporan/barang/lot-mutasi']                        = 'keuangan/C_Laporan/barang_zahir_report/lot-mutasi';
$route['laporan/barang/lot-tersedia']                      = 'keuangan/C_Laporan/barang_zahir_report/lot-tersedia';
$route['laporan/barang/penjualan-barang-pelanggan-faktur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-barang-pelanggan-faktur';
$route['laporan/barang/analisa-umum']                      = 'keuangan/C_Laporan/barang_zahir_report/analisa-umum';
$route['laporan/barang/laris-top10']                       = 'keuangan/C_Laporan/barang_zahir_report/laris-top10';
$route['laporan/barang/laris-per-kelompok']                = 'keuangan/C_Laporan/barang_zahir_report/laris-per-kelompok';
$route['laporan/barang/laris-keuntungan']                  = 'keuangan/C_Laporan/barang_zahir_report/laris-keuntungan';
$route['laporan/barang/laba-rugi-rincian']                 = 'keuangan/C_Laporan/barang_zahir_report/laba-rugi-rincian';
$route['laporan/barang/laba-rugi-total']                   = 'keuangan/C_Laporan/barang_zahir_report/laba-rugi-total';
$route['laporan/barang/pembelian-barang-pemasok-faktur']   = 'keuangan/C_Laporan/barang_zahir_report/pembelian-barang-pemasok-faktur';
$route['laporan/barang/pembelian-pemasok-barang-invoice']  = 'keuangan/C_Laporan/barang_zahir_report/pembelian-pemasok-barang-invoice';
$route['laporan/barang/pembelian-pemasok-barang-total']    = 'keuangan/C_Laporan/barang_zahir_report/pembelian-pemasok-barang-total';
$route['laporan/barang/pembelian-barang-pemasok-total']    = 'keuangan/C_Laporan/barang_zahir_report/pembelian-barang-pemasok-total';
$route['laporan/barang/perputaran-cepat-per-kelompok']     = 'keuangan/C_Laporan/barang_zahir_report/perputaran-cepat-per-kelompok';
$route['laporan/barang/perputaran-cepat-semua']            = 'keuangan/C_Laporan/barang_zahir_report/perputaran-cepat-semua';
$route['laporan/barang/penjualan-pelanggan-barang-total']  = 'keuangan/C_Laporan/barang_zahir_report/penjualan-pelanggan-barang-total';
$route['laporan/barang/penjualan-pelanggan-barang-faktur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-pelanggan-barang-faktur';
$route['laporan/barang/penjualan-salesman-barang-total']   = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-barang-total';
$route['laporan/barang/penjualan-barang-pelanggan-total']  = 'keuangan/C_Laporan/barang_zahir_report/penjualan-barang-pelanggan-total';
$route['laporan/barang/penjualan-barang-salesman-total']   = 'keuangan/C_Laporan/barang_zahir_report/penjualan-barang-salesman-total';
$route['laporan/barang/penjualan-salesman-pelanggan-barang-faktur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-pelanggan-barang-faktur';
$route['laporan/barang/penjualan-salesman-barang-non-retur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-barang-non-retur';
$route['laporan/barang/penjualan-salesman-pelanggan']      = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-pelanggan';
$route['laporan/barang/transaksi-semua']                   = 'keuangan/C_Laporan/barang_zahir_report/transaksi-semua';
$route['laporan/barang/transaksi-pemakaian-penyesuaian']   = 'keuangan/C_Laporan/barang_zahir_report/transaksi-pemakaian-penyesuaian';
$route['laporan/barang/mutasi-per-gudang']                 = 'keuangan/C_Laporan/barang_zahir_report/mutasi-per-gudang';
$route['laporan/barang/mutasi-umum']                       = 'keuangan/C_Laporan/barang_zahir_report/mutasi-umum';
$route['laporan/barang/lot-mutasi']                        = 'keuangan/C_Laporan/barang_zahir_report/lot-mutasi';
$route['laporan/barang/lot-tersedia']                      = 'keuangan/C_Laporan/barang_zahir_report/lot-tersedia';
$route['laporan/barang/penjualan-barang-pelanggan-faktur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-barang-pelanggan-faktur';
$route['laporan/barang/analisa-umum']                      = 'keuangan/C_Laporan/barang_zahir_report/analisa-umum';
$route['laporan/barang/laris-top10']                       = 'keuangan/C_Laporan/barang_zahir_report/laris-top10';
$route['laporan/barang/laris-per-kelompok']                = 'keuangan/C_Laporan/barang_zahir_report/laris-per-kelompok';
$route['laporan/barang/laris-keuntungan']                  = 'keuangan/C_Laporan/barang_zahir_report/laris-keuntungan';
$route['laporan/barang/laba-rugi-rincian']                 = 'keuangan/C_Laporan/barang_zahir_report/laba-rugi-rincian';
$route['laporan/barang/laba-rugi-total']                   = 'keuangan/C_Laporan/barang_zahir_report/laba-rugi-total';
$route['laporan/barang/pembelian-barang-pemasok-faktur']   = 'keuangan/C_Laporan/barang_zahir_report/pembelian-barang-pemasok-faktur';
$route['laporan/barang/pembelian-pemasok-barang-invoice']  = 'keuangan/C_Laporan/barang_zahir_report/pembelian-pemasok-barang-invoice';
$route['laporan/barang/pembelian-pemasok-barang-total']    = 'keuangan/C_Laporan/barang_zahir_report/pembelian-pemasok-barang-total';
$route['laporan/barang/pembelian-barang-pemasok-total']    = 'keuangan/C_Laporan/barang_zahir_report/pembelian-barang-pemasok-total';
$route['laporan/barang/perputaran-cepat-per-kelompok']     = 'keuangan/C_Laporan/barang_zahir_report/perputaran-cepat-per-kelompok';
$route['laporan/barang/perputaran-cepat-semua']            = 'keuangan/C_Laporan/barang_zahir_report/perputaran-cepat-semua';
$route['laporan/barang/penjualan-pelanggan-barang-total']  = 'keuangan/C_Laporan/barang_zahir_report/penjualan-pelanggan-barang-total';
$route['laporan/barang/penjualan-pelanggan-barang-faktur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-pelanggan-barang-faktur';
$route['laporan/barang/penjualan-salesman-barang-total']   = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-barang-total';
$route['laporan/barang/penjualan-barang-pelanggan-total']  = 'keuangan/C_Laporan/barang_zahir_report/penjualan-barang-pelanggan-total';
$route['laporan/barang/penjualan-barang-salesman-total']   = 'keuangan/C_Laporan/barang_zahir_report/penjualan-barang-salesman-total';
$route['laporan/barang/penjualan-salesman-pelanggan-barang-faktur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-pelanggan-barang-faktur';
$route['laporan/barang/penjualan-salesman-barang-non-retur'] = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-barang-non-retur';
$route['laporan/barang/penjualan-salesman-pelanggan']      = 'keuangan/C_Laporan/barang_zahir_report/penjualan-salesman-pelanggan';
$route['laporan/barang/zahir-data']                        = 'keuangan/C_Laporan/barang_zahir_data';
$route['jurnal']                                    = 'keuangan/C_Keuangan/jurnal';
$route['jurnal/pembelian']                          = 'keuangan/C_Keuangan/jurnal_pembelian';
$route['jurnal/penjualan']                          = 'keuangan/C_Keuangan/jurnal_penjualan';
$route['jurnal/pembayaran']                         = 'keuangan/C_Keuangan/jurnal_pembayaran';
$route['jurnal/retur-penjualan']                    = 'keuangan/C_Keuangan/jurnal_retur_penjualan';
$route['jurnal/retur-pembelian']                    = 'keuangan/C_Keuangan/jurnal_retur_pembelian';
$route['jurnal/pelunasan-utang']                    = 'keuangan/C_Keuangan/jurnal_pelunasan_utang';
$route['jurnal/retur-list']                         = 'keuangan/C_Keuangan/jurnal_retur_list';
$route['jurnal/neraca']                             = 'keuangan/C_Keuangan/jurnal_neraca';
$route['jurnal/laba-rugi']                          = 'keuangan/C_Keuangan/jurnal_laba_rugi';
$route['jurnal/list']                               = 'keuangan/C_Keuangan/jurnal_list';
$route['jurnal/detail']                             = 'keuangan/C_Keuangan/jurnal_detail';
$route['jurnal/account-journal']                    = 'keuangan/C_Keuangan/jurnal_account_journal';
$route['jurnal/purchase-list']                      = 'keuangan/C_Keuangan/jurnal_purchase_list';
$route['jurnal/purchase-detail']                    = 'keuangan/C_Keuangan/jurnal_purchase_detail';
$route['jurnal/sales-list']                         = 'keuangan/C_Keuangan/jurnal_sales_list';
$route['jurnal/sales-report-data']                  = 'keuangan/C_Keuangan/jurnal_sales_report_data';
$route['jurnal/sales-discount-report-data']         = 'keuangan/C_Keuangan/jurnal_sales_discount_report_data';
$route['jurnal/payment-list']                       = 'keuangan/C_Keuangan/jurnal_payment_list';
$route['jurnal/purchase-return-list']               = 'keuangan/C_Keuangan/jurnal_purchase_return_list';
$route['jurnal/supplier-payment-list']              = 'keuangan/C_Keuangan/jurnal_supplier_payment_list';
$route['jurnal/general-detail']                     = 'keuangan/C_Keuangan/jurnal_general_detail';
$route['jurnal/sales-detail']                       = 'keuangan/C_Keuangan/jurnal_sales_detail';

$route['jurnal/store']                              = 'keuangan/C_Keuangan/jurnal_store';
$route['jurnal/update']                             = 'keuangan/C_Keuangan/jurnal_update';
$route['jurnal/deactivate']                         = 'keuangan/C_Keuangan/jurnal_deactivate';
$route['jurnal/delete']                             = 'keuangan/C_Keuangan/jurnal_delete';
$route['jurnal/master/(:any)/list']                 = 'keuangan/C_Keuangan/jurnal_master_list/$1';
$route['jurnal/master/(:any)/detail']               = 'keuangan/C_Keuangan/jurnal_master_detail/$1';
$route['jurnal/master/(:any)/store']                = 'keuangan/C_Keuangan/jurnal_master_store/$1';
$route['jurnal/master/(:any)/update']               = 'keuangan/C_Keuangan/jurnal_master_update/$1';
$route['jurnal/master/(:any)/delete']               = 'keuangan/C_Keuangan/jurnal_master_delete/$1';
$route['jurnal/period-store']                       = 'keuangan/C_Keuangan/jurnal_period_store';
$route['jurnal/period-action']                      = 'keuangan/C_Keuangan/jurnal_period_action';
$route['jurnal/closing/request']                    = 'keuangan/C_Keuangan/jurnal_closing_request';
$route['jurnal/closing/validate']                   = 'keuangan/C_Keuangan/jurnal_closing_validate';
$route['jurnal/closing/approve']                    = 'keuangan/C_Keuangan/jurnal_closing_approve';
$route['jurnal/reopen/request']                     = 'keuangan/C_Keuangan/jurnal_reopen_request';
$route['jurnal/reopen/approve']                     = 'keuangan/C_Keuangan/jurnal_reopen_approve';
$route['keuangan/buku_besar']                           = 'keuangan/C_BukuBesar/index';
$route['keuangan/buku_besar/data']                      = 'keuangan/C_BukuBesar/get_ledger_data';
$route['keuangan/buku_besar/accounts']                  = 'keuangan/C_BukuBesar/get_accounts_lookup';
$route['keuangan/kas_keluar']                           = 'keuangan/C_KasKeluar/index';
$route['keuangan/kas_keluar/get_data']                  = 'keuangan/C_KasKeluar/get_data';
$route['keuangan/kas_keluar/form']                      = 'keuangan/C_KasKeluar/form';
$route['keuangan/kas_keluar/form/(:num)']                = 'keuangan/C_KasKeluar/form/$1';
$route['keuangan/kas_keluar/save']                      = 'keuangan/C_KasKeluar/save';
$route['keuangan/kas_keluar/delete']                    = 'keuangan/C_KasKeluar/delete';
$route['keuangan/kas_keluar/terbilang_ajax']            = 'keuangan/C_KasKeluar/terbilang_ajax';
$route['keuangan/kas_keluar/accounts_lookup']            = 'keuangan/C_KasKeluar/accounts_lookup';
$route['keuangan/kas_keluar/ref_no_ajax']                 = 'keuangan/C_KasKeluar/ref_no_ajax';
$route['keuangan/kas_keluar/print_receipt/(:num)']      = 'keuangan/C_KasKeluar/print_receipt/$1';
$route['keuangan/kas_keluar/detail_jurnal_ajax/(:num)'] = 'keuangan/C_KasKeluar/detail_jurnal_ajax/$1';
$route['keuangan/kas_masuk']                            = 'keuangan/C_KasMasuk/index';
$route['keuangan/kas_masuk/get_data']                   = 'keuangan/C_KasMasuk/get_data';
$route['keuangan/kas_masuk/form']                       = 'keuangan/C_KasMasuk/form';
$route['keuangan/kas_masuk/form/(:num)']                 = 'keuangan/C_KasMasuk/form/$1';
$route['keuangan/kas_masuk/save']                       = 'keuangan/C_KasMasuk/save';
$route['keuangan/kas_masuk/delete']                     = 'keuangan/C_KasMasuk/delete';
$route['keuangan/kas_masuk/terbilang_ajax']             = 'keuangan/C_KasMasuk/terbilang_ajax';
$route['keuangan/kas_masuk/accounts_lookup']             = 'keuangan/C_KasMasuk/accounts_lookup';
$route['keuangan/kas_masuk/ref_no_ajax']                 = 'keuangan/C_KasMasuk/ref_no_ajax';
$route['keuangan/kas_masuk/print_receipt/(:num)']       = 'keuangan/C_KasMasuk/print_receipt/$1';
$route['keuangan/kas_masuk/detail_jurnal_ajax/(:num)']  = 'keuangan/C_KasMasuk/detail_jurnal_ajax/$1';

// PENYESUAIAN BARANG (Penyesuaian Persediaan)
$route['persediaan/penyesuaian_barang']                            = 'keuangan/C_PenyesuaianBarang/index';
$route['persediaan/penyesuaian_barang/get_data']                   = 'keuangan/C_PenyesuaianBarang/get_data';
$route['persediaan/penyesuaian_barang/form']                       = 'keuangan/C_PenyesuaianBarang/form';
$route['persediaan/penyesuaian_barang/form/(:num)']                = 'keuangan/C_PenyesuaianBarang/form/$1';
$route['persediaan/penyesuaian_barang/save']                       = 'keuangan/C_PenyesuaianBarang/save';
$route['persediaan/penyesuaian_barang/delete']                     = 'keuangan/C_PenyesuaianBarang/delete';
$route['persediaan/penyesuaian_barang/unpost']                     = 'keuangan/C_PenyesuaianBarang/unpost';
$route['persediaan/penyesuaian_barang/ref_no_ajax']                = 'keuangan/C_PenyesuaianBarang/ref_no_ajax';
$route['persediaan/penyesuaian_barang/barang_lookup']              = 'keuangan/C_PenyesuaianBarang/barang_lookup';
$route['persediaan/penyesuaian_barang/lot_lookup']                 = 'keuangan/C_PenyesuaianBarang/lot_lookup';
$route['persediaan/penyesuaian_barang/accounts_lookup']            = 'keuangan/C_PenyesuaianBarang/accounts_lookup';
$route['persediaan/penyesuaian_barang/gudang_lookup']              = 'keuangan/C_PenyesuaianBarang/gudang_lookup';
$route['persediaan/penyesuaian_barang/detail_jurnal_ajax/(:num)']  = 'keuangan/C_PenyesuaianBarang/detail_jurnal_ajax/$1';
$route['persediaan/penyesuaian_barang/print_receipt/(:num)']       = 'keuangan/C_PenyesuaianBarang/print_receipt/$1';

// KASIR - Transaksi Kas Harian
$route['keuangan/kasir']                                = 'keuangan/C_Kasir/index';
$route['keuangan/kasir/simpan_transaksi']               = 'keuangan/C_Kasir/simpan_transaksi';
$route['keuangan/kasir/request_saldo']                  = 'keuangan/C_Kasir/request_saldo';
$route['keuangan/kasir/hapus_transaksi']                = 'keuangan/C_Kasir/hapus_transaksi';
$route['keuangan/kasir/get_transaksi']                  = 'keuangan/C_Kasir/get_transaksi';
$route['keuangan/kasir/set_saldo']                      = 'keuangan/C_Kasir/set_saldo';
$route['keuangan/kasir/get_saldo']                      = 'keuangan/C_Kasir/get_saldo';
$route['keuangan/kasir/tambah_pilihan']                 = 'keuangan/C_Kasir/tambah_pilihan';
$route['keuangan/kasir/hapus_pilihan']                  = 'keuangan/C_Kasir/hapus_pilihan';
$route['keuangan/kasir/report_mutasi']                  = 'keuangan/C_Kasir/report_mutasi';
$route['keuangan/kasir/print_mutasi']                   = 'keuangan/C_Kasir/print_mutasi';
$route['keuangan/kasir/selesaikan_um']                  = 'keuangan/C_Kasir/selesaikan_um';

$route['keuangan/jurnal']                           = 'keuangan/C_Keuangan/jurnal';
$route['keuangan/jurnal/pembelian']                 = 'keuangan/C_Keuangan/jurnal_pembelian';
$route['keuangan/jurnal/penjualan']                 = 'keuangan/C_Keuangan/jurnal_penjualan';
$route['keuangan/jurnal/pembayaran']                = 'keuangan/C_Keuangan/jurnal_pembayaran';
$route['keuangan/jurnal/retur-penjualan']           = 'keuangan/C_Keuangan/jurnal_retur_penjualan';
$route['keuangan/jurnal/retur-pembelian']           = 'keuangan/C_Keuangan/jurnal_retur_pembelian';
$route['keuangan/jurnal/pelunasan-utang']           = 'keuangan/C_Keuangan/jurnal_pelunasan_utang';
$route['keuangan/jurnal/retur-list']                = 'keuangan/C_Keuangan/jurnal_retur_list';
$route['keuangan/jurnal/neraca']                    = 'keuangan/C_Keuangan/jurnal_neraca';
$route['keuangan/jurnal/laba-rugi']                 = 'keuangan/C_Keuangan/jurnal_laba_rugi';
$route['keuangan/jurnal/list']                      = 'keuangan/C_Keuangan/jurnal_list';
$route['keuangan/jurnal/detail']                    = 'keuangan/C_Keuangan/jurnal_detail';
$route['keuangan/jurnal/account-journal']           = 'keuangan/C_Keuangan/jurnal_account_journal';
$route['keuangan/jurnal/purchase-list']             = 'keuangan/C_Keuangan/jurnal_purchase_list';
$route['keuangan/jurnal/purchase-detail']           = 'keuangan/C_Keuangan/jurnal_purchase_detail';
$route['keuangan/jurnal/sales-list']                = 'keuangan/C_Keuangan/jurnal_sales_list';
$route['keuangan/jurnal/payment-list']              = 'keuangan/C_Keuangan/jurnal_payment_list';
$route['keuangan/jurnal/purchase-return-list']      = 'keuangan/C_Keuangan/jurnal_purchase_return_list';
$route['keuangan/jurnal/supplier-payment-list']     = 'keuangan/C_Keuangan/jurnal_supplier_payment_list';
$route['keuangan/jurnal/general-detail']            = 'keuangan/C_Keuangan/jurnal_general_detail';
$route['keuangan/jurnal/sales-detail']              = 'keuangan/C_Keuangan/jurnal_sales_detail';
$route['keuangan/jurnal/store']                     = 'keuangan/C_Keuangan/jurnal_store';
$route['keuangan/jurnal/update']                    = 'keuangan/C_Keuangan/jurnal_update';
$route['keuangan/jurnal/deactivate']                = 'keuangan/C_Keuangan/jurnal_deactivate';
$route['keuangan/jurnal/delete']                    = 'keuangan/C_Keuangan/jurnal_delete';
$route['keuangan/jurnal/master/(:any)/list']        = 'keuangan/C_Keuangan/jurnal_master_list/$1';
$route['keuangan/jurnal/master/(:any)/detail']      = 'keuangan/C_Keuangan/jurnal_master_detail/$1';
$route['keuangan/jurnal/master/(:any)/store']       = 'keuangan/C_Keuangan/jurnal_master_store/$1';
$route['keuangan/jurnal/master/(:any)/update']      = 'keuangan/C_Keuangan/jurnal_master_update/$1';
$route['keuangan/jurnal/master/(:any)/delete']      = 'keuangan/C_Keuangan/jurnal_master_delete/$1';
$route['keuangan/jurnal/period-store']              = 'keuangan/C_Keuangan/jurnal_period_store';
$route['keuangan/jurnal/period-action']             = 'keuangan/C_Keuangan/jurnal_period_action';
$route['accounting']                                = 'keuangan/C_Accounting/index';
$route['accounting/manual-store']                   = 'keuangan/C_Accounting/manual_store';
$route['accounting/manual-post']                    = 'keuangan/C_Accounting/manual_post';
$route['accounting/reverse']                        = 'keuangan/C_Accounting/reverse';
$route['accounting/journal-detail']                 = 'keuangan/C_Accounting/journal_detail';
$route['accounting/journals']                       = 'keuangan/C_Accounting/journal_list';
$route['accounting/exceptions']                     = 'keuangan/C_Accounting/exceptions';
$route['accounting/exception-action']               = 'keuangan/C_Accounting/exception_action';
$route['accounting/report']                         = 'keuangan/C_Accounting/report';
$route['accounting/payment-store']                  = 'keuangan/C_Accounting/payment_store';
$route['accounting/opening-balance-store']          = 'keuangan/C_Accounting/opening_balance_store';
$route['accounting/opening-balance-migrate']        = 'keuangan/C_Accounting/opening_balance_migrate';
$route['keuangan/accounting']                       = 'keuangan/C_Accounting/index';
$route['keuangan/accounting/manual-store']          = 'keuangan/C_Accounting/manual_store';
$route['keuangan/accounting/manual-post']           = 'keuangan/C_Accounting/manual_post';
$route['keuangan/accounting/reverse']               = 'keuangan/C_Accounting/reverse';
$route['keuangan/accounting/journal-detail']        = 'keuangan/C_Accounting/journal_detail';
$route['keuangan/accounting/journals']              = 'keuangan/C_Accounting/journal_list';
$route['keuangan/accounting/exceptions']            = 'keuangan/C_Accounting/exceptions';
$route['keuangan/accounting/exception-action']      = 'keuangan/C_Accounting/exception_action';
$route['keuangan/accounting/report']                = 'keuangan/C_Accounting/report';
$route['keuangan/accounting/payment-store']         = 'keuangan/C_Accounting/payment_store';
$route['keuangan/accounting/opening-balance-store'] = 'keuangan/C_Accounting/opening_balance_store';
$route['keuangan/accounting/opening-balance-migrate'] = 'keuangan/C_Accounting/opening_balance_migrate';
$route['accounting-test']                           = 'keuangan/C_Accounting/index';
$route['accounting-test/manual-store']              = 'keuangan/C_Accounting/manual_store';
$route['accounting-test/manual-post']               = 'keuangan/C_Accounting/manual_post';
$route['accounting-test/auto-post']                 = 'keuangan/C_Accounting/auto_post';
$route['accounting-test/reverse']                   = 'keuangan/C_Accounting/reverse';
$route['accounting-test/journal-detail']            = 'keuangan/C_Accounting/journal_detail';
$route['accounting-test/journals']                  = 'keuangan/C_Accounting/journal_list';
$route['accounting-test/exceptions']                = 'keuangan/C_Accounting/exceptions';
$route['accounting-test/report']                    = 'keuangan/C_Accounting/report';
$route['keuangan/accounting-test']                  = 'keuangan/C_Accounting/index';
$route['keuangan/accounting-test/manual-store']     = 'keuangan/C_Accounting/manual_store';
$route['keuangan/accounting-test/manual-post']      = 'keuangan/C_Accounting/manual_post';
$route['keuangan/accounting-test/auto-post']        = 'keuangan/C_Accounting/auto_post';
$route['keuangan/accounting-test/reverse']          = 'keuangan/C_Accounting/reverse';
$route['keuangan/accounting-test/journal-detail']   = 'keuangan/C_Accounting/journal_detail';
$route['keuangan/accounting-test/journals']         = 'keuangan/C_Accounting/journal_list';
$route['keuangan/accounting-test/exceptions']       = 'keuangan/C_Accounting/exceptions';
$route['keuangan/accounting-test/report']           = 'keuangan/C_Accounting/report';
$route['pagination']                                = 'keuangan/C_Coba1';

// STOCK ONLINE GUDANG
$route['stock']                                     = 'stock/C_Stock/index';
$route['stock/detail']                              = 'stock/C_Stock/detail';
$route['stock/detail/(:any)']                       = 'stock/C_Stock/detail/$1';
$route['stock/summary']                             = 'stock/C_Stock/summary';
$route['stock/gudangs']                             = 'stock/C_Stock/gudangs';
$route['stock/available']                           = 'stock/C_Stock/available';
$route['stock/items']                               = 'stock/C_Stock/items';
$route['stock/batches']                             = 'stock/C_Stock/batches';
$route['stock/ledger']                              = 'stock/C_Stock/ledger';
$route['stock/reconciliation']                      = 'stock/C_Stock/reconciliation';
$route['stock/sync']                                = 'stock/C_Stock/sync';
$route['stock/import/template']                     = 'stock/C_Stock/import_template';
$route['stock/import']                              = 'stock/C_Stock/import';
$route['stock/opening/template']                    = 'stock/C_Stock/opening_import_template';
$route['stock/opening/import']                      = 'stock/C_Stock/opening_import';
$route['stock/buffer']                              = 'stock/C_Stock/buffer';
$route['stock/buffer/summary']                      = 'stock/C_Stock/buffer_summary';
$route['stock/buffer/items']                        = 'stock/C_Stock/buffer_items';
$route['stock/buffer/export']                       = 'stock/C_Stock/buffer_export';
$route['stock/buffer/update-minimum']               = 'stock/C_Stock/buffer_update_min';
$route['stock/buffer/update-note']                  = 'stock/C_Stock/buffer_update_note';


// MASTER BARANG
$route['master_barang']                             = 'keuangan/C_Keuangan/master_barang';
$route['master_barang/list']                        = 'keuangan/C_Keuangan/master_barang_list';
$route['master_barang/detail']                      = 'keuangan/C_Keuangan/master_barang_detail';
$route['master_barang/document/upload']             = 'keuangan/C_Keuangan/master_barang_document_upload';
$route['master_barang/document/view/(:num)']        = 'keuangan/C_Keuangan/master_barang_document_view/$1';
$route['master_barang/store']                       = 'keuangan/C_Keuangan/master_barang_store';
$route['master_barang/update']                      = 'keuangan/C_Keuangan/master_barang_update';
$route['master_barang/delete']                      = 'keuangan/C_Keuangan/master_barang_delete';
$route['master_barang/logs']                        = 'keuangan/C_Keuangan/master_barang_logs';
$route['master_barang/export-excel']                = 'keuangan/C_Keuangan/master_barang_export_excel';
$route['master_barang/export-csv']                  = 'keuangan/C_Keuangan/master_barang_export_csv';
$route['master_barang/template-csv']                = 'keuangan/C_Keuangan/master_barang_template_csv';
$route['master_barang/template-detail-csv']         = 'keuangan/C_Keuangan/master_barang_template_detail_csv';
$route['master_barang/import-csv']                  = 'keuangan/C_Keuangan/master_barang_import_csv';
$route['purchase/listBarang']                       = 'keuangan/C_Keuangan/master_barang';
$route['purchase/listBarang/list']                  = 'keuangan/C_Keuangan/master_barang_list';
$route['purchase/listBarang/detail']                = 'keuangan/C_Keuangan/master_barang_detail';
$route['purchase/listBarang/store']                 = 'keuangan/C_Keuangan/master_barang_store';
$route['purchase/listBarang/update']                = 'keuangan/C_Keuangan/master_barang_update';
$route['purchase/listBarang/delete']                = 'keuangan/C_Keuangan/master_barang_delete';
$route['purchase/listBarang/export-excel']          = 'keuangan/C_Keuangan/master_barang_export_excel';
$route['purchase/listBarang/export-csv']            = 'keuangan/C_Keuangan/master_barang_export_csv';
$route['purchase/listBarang/template-csv']          = 'keuangan/C_Keuangan/master_barang_template_csv';
$route['purchase/listBarang/template-detail-csv']   = 'keuangan/C_Keuangan/master_barang_template_detail_csv';
$route['purchase/listBarang/import-csv']            = 'keuangan/C_Keuangan/master_barang_import_csv';

// MASTER SUPPLIER
$route['master_supplier']                           = 'master/C_MasterSupplier/index';
$route['master_supplier/list']                      = 'master/C_MasterSupplier/ajax_list';
$route['master_supplier/detail']                    = 'master/C_MasterSupplier/ajax_detail';
$route['master_supplier/detail/(:num)']             = 'master/C_MasterSupplier/ajax_detail/$1';
$route['master_supplier/store']                     = 'master/C_MasterSupplier/ajax_store';
$route['master_supplier/update']                    = 'master/C_MasterSupplier/ajax_update';
$route['master_supplier/delete']                    = 'master/C_MasterSupplier/ajax_delete';
$route['master_supplier/logs']                      = 'master/C_MasterSupplier/ajax_logs';

// DOKUMENTASI API & MANAJEMEN API KEY
$route['api_docs']                                  = 'api/C_ApiDocs/index';
$route['api_docs/po-integrasi']                     = 'api/C_ApiDocs/po_integration';
$route['api/docs']                                  = 'api/C_ApiDocs/index';
$route['api_docs/clients']                          = 'api/C_ApiDocs/ajax_clients';
$route['api_docs/clients/store']                    = 'api/C_ApiDocs/ajax_client_store';
$route['api_docs/clients/toggle']                   = 'api/C_ApiDocs/ajax_client_toggle';
$route['api_docs/clients/regenerate']               = 'api/C_ApiDocs/ajax_client_regenerate';
$route['api_docs/clients/delete']                   = 'api/C_ApiDocs/ajax_client_delete';
$route['api_docs/logs']                             = 'api/C_ApiDocs/ajax_logs';
$route['api_docs/logs/detail/(:num)']               = 'api/C_ApiDocs/ajax_log_detail/$1';
$route['api_docs/postman']                          = 'api/C_ApiDocs/download_postman_collection';
$route['api_docs/environment']                      = 'api/C_ApiDocs/ajax_set_environment';

// REST API v1 (MASTER BARANG, MASTER SUPPLIER & AUDIT LOG)
$route['api/v1']                                    = 'api/C_ApiMasterBarang/health';
$route['api/v1/health']                             = 'api/C_ApiMasterBarang/health';
$route['api/v1/change-logs']                        = 'api/C_ApiMasterSupplier/all_change_logs';
$route['api/v1/master-barang']                      = 'api/C_ApiMasterBarang/index';
$route['api/v1/master-barang/logs']                 = 'api/C_ApiMasterBarang/logs';
$route['api/v1/master-barang/kode/(:any)']          = 'api/C_ApiMasterBarang/by_kode/$1';
$route['api/v1/master-barang/(:num)/logs']          = 'api/C_ApiMasterBarang/logs/$1';
$route['api/v1/master-barang/(:num)']               = 'api/C_ApiMasterBarang/item/$1';
$route['api/v1/master-supplier']                    = 'api/C_ApiMasterSupplier/index';
$route['api/v1/master-supplier/logs']               = 'api/C_ApiMasterSupplier/logs';
$route['api/v1/master-supplier/kode/(:any)']        = 'api/C_ApiMasterSupplier/by_kode/$1';
$route['api/v1/master-supplier/(:num)/logs']        = 'api/C_ApiMasterSupplier/logs/$1';
$route['api/v1/master-supplier/(:num)']             = 'api/C_ApiMasterSupplier/item/$1';
$route['master_customer']                           = 'keuangan/C_Keuangan/master_customer';
$route['master_customer/list']                      = 'keuangan/C_Keuangan/master_customer_list';
$route['master_customer/detail']                    = 'keuangan/C_Keuangan/master_customer_detail';
$route['master_customer/store']                     = 'keuangan/C_Keuangan/master_customer_store';
$route['master_customer/update']                    = 'keuangan/C_Keuangan/master_customer_update';
$route['master_customer/delete']                    = 'keuangan/C_Keuangan/master_customer_delete';

// MASTER - USER MANAGEMENT
$route['master/user-management']                    = 'master/C_Usermanagement';
$route['master/user-management/list']               = 'master/C_Usermanagement/list';
$route['master/user-management/detail/(:num)']      = 'master/C_Usermanagement/detail/$1';
$route['master/user-management/save']               = 'master/C_Usermanagement/save';
$route['master/user-management/update/(:num)']      = 'master/C_Usermanagement/update/$1';
$route['master/user-management/delete/(:num)']      = 'master/C_Usermanagement/delete/$1';
$route['master/user-management/reset-password/(:num)'] = 'master/C_Usermanagement/reset_password/$1';
$route['master/user-management/toggle-status/(:num)'] = 'master/C_Usermanagement/toggle_status/$1';
$route['master/user-management/options']            = 'master/C_Usermanagement/select_options';
$route['master/user-facility']                      = 'master/C_Userfacility';
$route['master/user-facility/users']                = 'master/C_Userfacility/users';
$route['master/user-facility/matrix/(:num)']        = 'master/C_Userfacility/matrix/$1';
$route['master/user-facility/update']               = 'master/C_Userfacility/update';
$route['master/user-facility/clone']                = 'master/C_Userfacility/clone_facility';
$route['master/jobdesk']                            = 'master/C_Jobdesk';
$route['master/jobdesk/list']                       = 'master/C_Jobdesk/list';
$route['master/jobdesk/detail/(:num)']              = 'master/C_Jobdesk/detail/$1';
$route['master/jobdesk/save']                       = 'master/C_Jobdesk/save';
$route['master/jobdesk/update/(:num)']              = 'master/C_Jobdesk/update/$1';
$route['master/jobdesk/delete/(:num)']              = 'master/C_Jobdesk/delete/$1';
$route['master/akses-level']                        = 'master/C_Akseslevel';
$route['master/akses-level/list']                   = 'master/C_Akseslevel/list';
$route['master/akses-level/detail/(:num)']          = 'master/C_Akseslevel/detail/$1';
$route['master/akses-level/save']                   = 'master/C_Akseslevel/save';
$route['master/akses-level/update/(:num)']          = 'master/C_Akseslevel/update/$1';
$route['master/akses-level/delete/(:num)']          = 'master/C_Akseslevel/delete/$1';
$route['master/akses-level/matrix/(:num)']          = 'master/C_Akseslevel/matrix/$1';
$route['master/akses-level/update-permission']      = 'master/C_Akseslevel/update_permission';
$route['master/menu']                               = 'master/C_Menu';
$route['master/menu/list']                          = 'master/C_Menu/list';
$route['master/menu/detail/(:num)']                 = 'master/C_Menu/detail/$1';
$route['master/menu/save']                          = 'master/C_Menu/save';
$route['master/menu/update/(:num)']                 = 'master/C_Menu/update/$1';
$route['master/menu/delete/(:num)']                 = 'master/C_Menu/delete/$1';
$route['master/menu/sidebar']                       = 'master/C_Menu/sidebar';
$route['master/akses-dashboard']                    = 'master/C_Aksesdashboard';
$route['master/akses-dashboard/users']              = 'master/C_Aksesdashboard/users';
$route['master/akses-dashboard/matrix/(:num)']      = 'master/C_Aksesdashboard/matrix/$1';
$route['master/akses-dashboard/update']             = 'master/C_Aksesdashboard/update';
$route['master/akses-dashboard/update-action']      = 'master/C_Aksesdashboard/update_action';
$route['master/akses-dashboard/bulk']               = 'master/C_Aksesdashboard/bulk';
$route['master/akses-dashboard/reset/(:num)']       = 'master/C_Aksesdashboard/reset/$1';
$route['master/akses-dashboard/clone']              = 'master/C_Aksesdashboard/clone_access';
$route['master/menu-departemen']                    = 'master/C_Sectionmenu';
$route['master/menu-departemen/sections']           = 'master/C_Sectionmenu/sections';
$route['master/menu-departemen/detail/(:any)']      = 'master/C_Sectionmenu/detail/$1';
$route['master/menu-departemen/save']               = 'master/C_Sectionmenu/save';
$route['master/menu-departemen/reset']              = 'master/C_Sectionmenu/reset';

// LOGISTIK ICS
$route['ics']                                       = 'logistik/C_Ics';
$route['ics/dailycontrol']                          = 'logistik/C_IcsDailyControl/index';
$route['ics/dailycontrol/load']                     = 'logistik/C_IcsDailyControl/ajax_load_session';
$route['ics/dailycontrol/sync']                     = 'logistik/C_IcsDailyControl/ajax_sync_transactions';
$route['ics/dailycontrol/save-check']               = 'logistik/C_IcsDailyControl/ajax_save_check';
$route['ics/dailycontrol/quick-klop']               = 'logistik/C_IcsDailyControl/ajax_quick_klop';
$route['ics/dailycontrol/add-manual']               = 'logistik/C_IcsDailyControl/ajax_add_manual';
$route['ics/dailycontrol/delete-manual']            = 'logistik/C_IcsDailyControl/ajax_delete_manual';
$route['ics/dailycontrol/approve-selisih']          = 'logistik/C_IcsDailyControl/ajax_approve_selisih';
$route['ics/dailycontrol/close-session']            = 'logistik/C_IcsDailyControl/ajax_close_session';
$route['ics/dailycontrol/reopen-session']           = 'logistik/C_IcsDailyControl/ajax_reopen_session';
$route['ics/dailycontrol/logs']                     = 'logistik/C_IcsDailyControl/ajax_logs';
$route['ics/dailycontrol/history']                  = 'logistik/C_IcsDailyControl/ajax_history';
$route['ics/dailycontrol/search-barang']            = 'logistik/C_IcsDailyControl/ajax_search_barang';
$route['ics/dailycontrol/create-erp-trx']           = 'logistik/C_IcsDailyControl/ajax_create_erp_transaction';
$route['ics/dailycontrol/seed-erp-sample']          = 'logistik/C_IcsDailyControl/ajax_seed_erp_sample';
$route['ics/dailycontrol/update-time-window']       = 'logistik/C_IcsDailyControl/ajax_update_time_window';
$route['ics/dailycontrol/detail-trx']               = 'logistik/C_IcsDailyControl/ajax_detail_transactions';
$route['ics/dailycontrol/switch-mode']              = 'logistik/C_IcsDailyControl/ajax_switch_mode';
$route['ics/dailycontrol/clear-erp-sample']         = 'logistik/C_IcsDailyControl/ajax_clear_erp_sample';

$route['ics/master_barang']                         = 'logistik/C_Ics/master_barang';
$route['ics/save_mbarang']                          = 'logistik/C_Ics/add_master_barang';
$route['ics/save_edit_mbarang']                     = 'logistik/C_Ics/edit_master_barang';
$route['ics/get_detail_mbarang']                    = 'logistik/C_Ics/get_detail_mbarang';

$route['ics/updateinline']                          = 'logistik/C_Ics/update_inline';
$route['ics/sv_opname']                             = 'logistik/C_Ics/save_opname_ics';
$route['ics/icspo']                                 = 'logistik/C_Ics/ics_po';
$route['ics/data_lpb']                              = 'logistik/C_Ics/data_lpb';
$route['ics/stock_by_kodebr/(:any)']                = 'logistik/C_Ics/stock_by_kodebr/$1';
$route['ics/get_detail_by_exp']                     = 'logistik/C_Ics/get_detail_by_exp';
$route['ics/import_csv']                            = 'logistik/C_Ics/import_csv_po';
$route['ics/kalkulatorics']                         = 'logistik/C_Ics/kalkulator_operan';
$route['ics/detail_barang/(:any)']                  = 'logistik/C_Ics/view_detail_master_barang/$1';

$route['data_lpb_zahir']                            = 'logistik/C_Ics/data_lpb_zahir';
$route['ics/sync_po_pre_do']                        = 'logistik/C_Ics/sync_po_pre_do';
$route['save_qty_diterima']                         = 'logistik/C_Ics/save_qty_diterima';
$route['get_barang_by_po']                          = 'logistik/C_ics/get_barang_by_po';
$route['po_selesai']                                = 'logistik/C_Ics/po_selesai';
$route['riwayat_barang_masuk']                      = 'logistik/C_Ics/riwayat_barang_masuk';
$route['get_lpb']                                   = 'logistik/C_Ics/get_lpb';
$route['ics/detail_po']                             = 'logistik/C_Ics/detail_po';
$route['ics/ajax_get_detail_po_rows']               = 'logistik/C_Ics/ajax_get_detail_po_rows';
$route['ics/ajax_get_po_supplier_items']            = 'logistik/C_Ics/ajax_get_po_supplier_items';
$route['ics/detail_record_lpb']                     = 'logistik/C_Ics/detail_record_lpb';
$route['ics/lpb_manual']                            = 'logistik/C_Ics/lpb_manual';
$route['ics/lpb_manual/store']                      = 'logistik/C_Ics/ajax_lpb_manual_store';
$route['ics/lpb_manual/barang']                     = 'logistik/C_Ics/ajax_lpb_manual_barang';
$route['ics/lpb_report']                            = 'logistik/C_Ics/lpb_report';
$route['ics/lpb_report/json']                       = 'logistik/C_Ics/ajax_lpb_report_data';
$route['ics/lpb_report/export_excel']               = 'logistik/C_Ics/export_lpb_report_excel';
// Import Excel Purchasing ke LPB
$route['ics/import_lpb']                            = 'logistik/C_ImportLpb/index';
$route['ics/import_lpb/upload']                     = 'logistik/C_ImportLpb/upload';
$route['ics/import_lpb/process']                    = 'logistik/C_ImportLpb/process';
$route['ics/import_lpb/download_template']          = 'logistik/C_ImportLpb/download_template';
// Summary Hutang Purchasing (Per Faktur)
$route['ics/summary_hutang']                        = 'logistik/C_Ics/summary_hutang';
$route['ics/summary_hutang/json']                   = 'logistik/C_Ics/ajax_summary_hutang_data';
$route['ics/lpb_manual_log']                        = 'logistik/C_Ics/lpb_manual_log';
$route['ics/ajax_get_lpb_records_by_kd_po']         = 'logistik/C_Ics/ajax_get_lpb_records_by_kd_po';
$route['ics/ajax_get_lpb_record_detail']            = 'logistik/C_Ics/ajax_get_lpb_record_detail';
$route['ics/ajax_get_purchasing_po_detail']         = 'logistik/C_Ics/ajax_get_purchasing_po_detail';
$route['ics/ajax_get_pre_po_adjustment']            = 'logistik/C_Ics/ajax_get_pre_po_adjustment';
$route['ics/ajax_submit_adjustment']                = 'logistik/C_Ics/ajax_submit_adjustment';
$route['ics/ajax_update_lpb_detail_price']          = 'logistik/C_Ics/ajax_update_lpb_detail_price';
$route['ics/ajax_split_lpb_by_tax']                 = 'logistik/C_Ics/ajax_split_lpb_by_tax';
$route['ics/ajax_accept_lpb_detail_price']          = 'logistik/C_Ics/ajax_accept_lpb_detail_price';
$route['ics/ajax_bulk_accept_lpb_detail_price']     = 'logistik/C_Ics/ajax_bulk_accept_lpb_detail_price';
$route['ics/ajax_history_adjustment']               = 'logistik/C_Ics/ajax_history_adjustment';
$route['ics/ajax_history_invoice']                  = 'logistik/C_Ics/ajax_history_invoice';
$route['ics/ajax_history_diskon']                   = 'logistik/C_Ics/ajax_history_diskon';
$route['ics/ajax_update_invoice']                   = 'logistik/C_Ics/ajax_update_invoice';
$route['ics/ajax_split_lpb_multiple_invoice']       = 'logistik/C_Ics/ajax_split_lpb_multiple_invoice';
$route['ics/ajax_split_lpb_detail']                 = 'logistik/C_Ics/ajax_split_lpb_detail';
$route['ics/ajax_update_faktur_pajak']              = 'logistik/C_Ics/ajax_update_faktur_pajak';
$route['ics/ajax_update_lpb_type']                  = 'logistik/C_Ics/ajax_update_lpb_type';
$route['ics/ajax_unpost_lpb']                       = 'logistik/C_Ics/ajax_unpost_lpb';
$route['ics/ajax_post_lpb']                         = 'logistik/C_Ics/ajax_post_lpb';
$route['ics/ajax_update_lpb_identity']              = 'logistik/C_Ics/ajax_update_lpb_identity';
$route['ics/ajax_update_lpb_sj']                    = 'logistik/C_Ics/ajax_update_lpb_sj';
$route['ics/ajax_update_lpb_detail_receipt']        = 'logistik/C_Ics/ajax_update_lpb_detail_receipt';
$route['ics/ajax_generate_lpb_number']              = 'logistik/C_Ics/ajax_generate_lpb_number';
$route['ics/ajax_get_po_receipt_lots']              = 'logistik/C_Ics/ajax_get_po_receipt_lots';
$route['ics/ajax_get_tmp_po_received_item']         = 'logistik/C_Ics/ajax_get_tmp_po_received_item';
$route['ics/ajax_get_tmp_po_received_summary']      = 'logistik/C_Ics/ajax_get_tmp_po_received_summary';
$route['ics/ajax_save_tmp_po_received']             = 'logistik/C_Ics/ajax_save_tmp_po_received';
$route['ics/ajax_delete_tmp_po_received_row']       = 'logistik/C_Ics/ajax_delete_tmp_po_received_row';
$route['ics/ajax_finalize_tmp_po_received']         = 'logistik/C_Ics/ajax_finalize_tmp_po_received';


$route['api/v1/stock/(:any)']                       = 'logistik/C_Ics/api_stock/$1';

$route['ics/retur']                                 = 'logistik/C_Ics/dash_retur';
$route['ics/retur/pembelian']                       = 'logistik/C_Ics/retur_pembelian';
$route['ics/retur/faktur_select2']                  = 'logistik/C_Ics/ajax_retur_faktur_select2';
$route['ics/retur/barang_select2']                  = 'logistik/C_Ics/ajax_retur_barang_select2';
$route['ics/retur/lot_select2']                     = 'logistik/C_Ics/ajax_retur_lot_select2';
$route['ics/retur/exp_select2']                     = 'logistik/C_Ics/ajax_retur_exp_select2';
$route['ics/retur/add_detail']                      = 'logistik/C_Ics/ajax_retur_add_detail';
$route['ics/retur/list_detail']                     = 'logistik/C_Ics/ajax_retur_list_detail';
$route['ics/retur/delete_detail']                   = 'logistik/C_Ics/ajax_retur_delete_detail';
$route['ics/retur/rekam_penjualan']                 = 'logistik/C_Ics/ajax_retur_rekam_penjualan';
$route['ics/retur/rekam_pembelian']                 = 'logistik/C_Ics/ajax_retur_rekam_pembelian';
$route['ics/retur/detail_retur']                    = 'logistik/C_Ics/detail_retur';
$route['ics/retur/detail_retur/(:any)']             = 'logistik/C_Ics/detail_retur/$1';
$route['ics/retur/pembelian/faktur_select2']        = 'logistik/C_Ics/ajax_retur_pembelian_faktur_select2';
$route['ics/retur/pembelian/supplier_select2']      = 'logistik/C_Ics/ajax_retur_pembelian_supplier_select2';
$route['ics/retur/pembelian/gudang_barang_select2'] = 'logistik/C_Ics/ajax_retur_pembelian_gudang_barang_select2';
$route['ics/retur/pembelian/gudang_lot_select2']    = 'logistik/C_Ics/ajax_retur_pembelian_gudang_lot_select2';
$route['ics/retur/pembelian/gudang_exp_select2']    = 'logistik/C_Ics/ajax_retur_pembelian_gudang_exp_select2';
$route['ics/retur/pembelian/draft_list']            = 'logistik/C_Ics/ajax_retur_pembelian_draft_list';
$route['ics/retur/pembelian/draft_add']             = 'logistik/C_Ics/ajax_retur_pembelian_draft_add';
$route['ics/retur/pembelian/draft_delete']          = 'logistik/C_Ics/ajax_retur_pembelian_draft_delete';
$route['ics/retur/pembelian/draft_clear']           = 'logistik/C_Ics/ajax_retur_pembelian_draft_clear';
$route['ics/retur/pembelian/post_draft']            = 'logistik/C_Ics/ajax_retur_pembelian_post_draft';
$route['ics/retur/pembelian/barang_select2']        = 'logistik/C_Ics/ajax_retur_pembelian_barang_select2';
$route['ics/retur/pembelian/exp_select2']           = 'logistik/C_Ics/ajax_retur_pembelian_exp_select2';
$route['ics/retur/pembelian/add_detail']            = 'logistik/C_Ics/ajax_retur_pembelian_add_detail';
$route['ics/retur/pembelian/list_detail']           = 'logistik/C_Ics/ajax_retur_pembelian_list_detail';
$route['ics/retur/pembelian/delete_detail']         = 'logistik/C_Ics/ajax_retur_pembelian_delete_detail';
$route['ics/retur/pembelian/lpb_select2']           = 'logistik/C_Ics/ajax_retur_pembelian_lpb_select2';
$route['ics/retur/pembelian/lpb_detail']            = 'logistik/C_Ics/ajax_retur_pembelian_lpb_detail';
$route['ics/retur/pembelian/create_draft']          = 'logistik/C_Ics/ajax_retur_pembelian_create_draft';
$route['ics/retur/pembelian/submit']                = 'logistik/C_Ics/ajax_retur_pembelian_submit';
$route['ics/retur/pembelian/verify_purchasing']     = 'logistik/C_Ics/ajax_retur_pembelian_verify_purchasing';
$route['ics/retur/pembelian/verify_accounting']     = 'logistik/C_Ics/ajax_retur_pembelian_verify_accounting';
$route['ics/retur/pembelian/post']                  = 'logistik/C_Ics/ajax_retur_pembelian_post';
$route['ics/retur/pembelian/void']                  = 'logistik/C_Ics/ajax_retur_pembelian_void';
$route['ics/retur/pembelian/monitoring']                          = 'logistik/C_Ics/retur_pembelian_monitoring';
$route['ics/retur/pembelian/monitoring/detail/(:num)']           = 'logistik/C_Ics/ajax_retur_pembelian_monitoring_detail/$1';
$route['ics/retur/pembelian/monitoring/update_status']           = 'logistik/C_Ics/ajax_retur_pembelian_update_persiapan';
$route['ics/retur/pembelian/monitoring/toggle_item']             = 'logistik/C_Ics/ajax_retur_pembelian_toggle_item_persiapan';
$route['ics/retur/pembelian/adjustment']            = 'logistik/C_Ics/retur_pembelian_adjustment';
$route['ics/retur/pembelian/adjustment/lpb_select2'] = 'logistik/C_Ics/ajax_retur_pembelian_adjustment_lpb_select2';
$route['ics/retur/pembelian/adjustment/lpb_detail'] = 'logistik/C_Ics/ajax_retur_pembelian_adjustment_lpb_detail';
$route['ics/retur/pembelian/adjustment/post']       = 'logistik/C_Ics/ajax_retur_pembelian_adjustment_post';
$route['ics/lpb_revision']                          = 'logistik/C_Ics/lpb_revision';
$route['ics/lpb_revision/create']                   = 'logistik/C_Ics/ajax_lpb_revision_create';
$route['ics/lpb_revision/detail']                   = 'logistik/C_Ics/ajax_lpb_revision_detail';
$route['ics/lpb_revision/unpost_faktur']            = 'logistik/C_Ics/ajax_lpb_revision_unpost_faktur';
$route['ics/lpb_revision/unpost_lpb']               = 'logistik/C_Ics/ajax_lpb_revision_unpost_lpb';
$route['ics/lpb_revision/finish']                   = 'logistik/C_Ics/ajax_lpb_revision_finish';

// MUTASI BARANG GUDANG
$route['ics/mutasi_barang']                         = 'logistik/C_Ics/mutasi_barang';
$route['ics/mutasi_barang/input']                   = 'logistik/C_Ics/input_mutasi_barang';
$route['ics/mutasi_barang/list_barang']             = 'logistik/C_Ics/list_barang_mutasi';

$route['ics/ajax_barang_select2']                   = 'logistik/C_Ics/ajax_barang_select2';
$route['ics/ajax_expired_by_barang']                = 'logistik/C_Ics/ajax_expired_by_barang';

$route['ics/ajax_barang_by_gudang']                 = 'logistik/C_Ics/ajax_barang_by_gudang';
$route['ics/ajax_exp_by_gudang_barang']             = 'logistik/C_Ics/ajax_exp_by_gudang_barang';
$route['ics/ajax_get_qty_gudang']                   = 'logistik/C_Ics/ajax_get_qty_gudang';
$route['ics/ajax_list_barang_mutasi_gudang']        = 'logistik/C_Ics/ajax_list_barang_mutasi_gudang';
$route['ics/ajax_lot_tmp_mutasi']                   = 'logistik/C_Ics/ajax_lot_tmp_mutasi';
$route['ics/ajax_mutasi_lot_select2']               = 'logistik/C_Ics/ajax_mutasi_lot_select2';
$route['ics/ajax_mutasi_exp_select2']               = 'logistik/C_Ics/ajax_mutasi_exp_select2';
$route['ics/ajax_mutasi_lot_qty']                   = 'logistik/C_Ics/ajax_mutasi_lot_qty';
$route['ics/ajax_add_tmp_mutasi']                   = 'logistik/C_Ics/ajax_add_tmp_mutasi';
$route['ics/ajax_list_tmp_mutasi']                  = 'logistik/C_Ics/ajax_list_tmp_mutasi';
$route['ics/ajax_update_tmp_mutasi']                = 'logistik/C_Ics/ajax_update_tmp_mutasi';
$route['ics/ajax_update_tmp_mutasi_field']          = 'logistik/C_Ics/ajax_update_tmp_mutasi_field';
$route['ics/ajax_delete_tmp_mutasi']                = 'logistik/C_Ics/ajax_delete_tmp_mutasi';
$route['ics/ajax_rekam_mutasi']                     = 'logistik/C_Ics/ajax_rekam_mutasi';

$route['ics/ajax_detail_mutasi']                    = 'logistik/C_Ics/ajax_detail_mutasi';
$route['ics/ajax_rollback_mutasi']                  = 'logistik/C_Ics/ajax_rollback_mutasi';
$route['ics/ajax_delete_mutasi']                    = 'logistik/C_Ics/ajax_delete_mutasi';
$route['ics/ajax_unpost_mutasi']                    = 'logistik/C_Ics/ajax_unpost_mutasi';
$route['ics/ajax_filter_mutasi']                    = 'logistik/C_Ics/ajax_filter_mutasi';


$route['logistik/stock']                            = 'logistik/C_Ics/saldo_stock';
$route['logistik/lpb']                              = 'logistik/C_Ics/create_lpb';

// LOGISTIK - DISTRIBUSI
$route['logistik/distibusi']                        = 'logistik/C_Distribusi';
$route['logistik/distibusi/get_ploting_rute']       = 'logistik/C_Distribusi/get_ploting_rute';
$route['logistik/distibusi/driver_rute_matrix']     = 'logistik/C_Distribusi/driver_rute_matrix';
$route['logistik/distibusi/driver_ready']           = 'logistik/C_Distribusi/driver_ready';
$route['logistik/distibusi/list_total_kirim_do']    = 'logistik/C_Distribusi/list_total_kirim_do';
$route['logistik/distibusi/ajax_total_kirim_do']    = 'logistik/C_Distribusi/ajax_total_kirim_do';
$route['logistik/distibusi/export_total_kirim_do']    = 'logistik/C_Distribusi/export_total_kirim_do';
$route['logistik/distibusi/driver_productif']       = 'logistik/C_Distribusi/driver_productif';
$route['logistik/distibusi/ajax_driver_productif']  = 'logistik/C_Distribusi/ajax_driver_productif';
$route['logistik/distibusi/export_driver_productif']  = 'logistik/C_Distribusi/export_driver_productif';
$route['logistik/distibusi/ajax_detail_tonase_by_rute'] = 'logistik/C_Distribusi/ajax_detail_tonase_by_rute';
$route['logistik/distibusi/ajax_dashboard_distribusi'] = 'logistik/C_Distribusi/ajax_dashboard_distribusi';

$route['distibusi/detail_rute/(:any)']              = 'logistik/C_Distribusi/detail_rute/$1';
$route['detail_tonase/(:any)']                      = 'logistik/C_Distribusi/detail_tonase_by_rute/$1';


// LOGISTIK & OPNAME
$route['final_result']                              = 'logistik/C_Logistik/final_result_opname';
$route['ics/print_lpb_record/(:num)']               = 'logistik/C_Ics/print_lpb_record/$1';
$route['ics/print_lpb_records_all']                 = 'logistik/C_Ics/print_lpb_records_all';
// Route khusus sinkronisasi harus mendahului wildcard ICS.
$route['ics/po-sync-history']                       = 'api/C_PoSync/history';
$route['ics/po-sync-auto']                          = 'api/C_PoSync/poll';
$route['ics/po-sync-status']                        = 'api/C_PoSync/status';
$route['ics/po-sync-reconcile']                     = 'api/C_PoSync/reconcile';
$route['ics/po-sync-refresh']                       = 'api/C_PoSync/refresh';
$route['ics/(:any)']                                = 'logistik/C_Logistik/ics/$1';
$route['stockopname']                               = 'logistik/C_Logistik/stockopname';
$route['gudang']                                    = 'logistik/C_Logistik/module_gudang';
$route['detailbarang/(:any)']                       = 'logistik/C_Logistik/detailbarang/$1';
$route['forminput/(:any)/(:any)']                   = 'logistik/C_Logistik/forminput/$1/$2';
$route['insertopname']                              = 'logistik/C_Logistik/insertopname';
$route['stkopname_tracking']                        = 'logistik/C_Logistik/stkopname_tracking';
$route['admstocktracking']                          = 'logistik/C_Logistik/admstocktracking';
$route['searchbarang']                              = 'logistik/C_Logistik/searchbarang';
$route['search_get_exp_date']                       = 'logistik/C_Logistik/search_get_exp_date';
$route['save_opname']                               = 'logistik/C_Logistik/save_opname';
$route['save_edit_opname']                          = 'logistik/C_Logistik/save_edit_opname';
$route['request_opname']                            = 'logistik/C_Logistik/request_opname';
$route['cek_req_user_opname/(:any)/(:any)']         = 'logistik/C_Logistik/cek_req_user_opname/$1/$2';
$route['req_opname_acc/(:any)']                     = 'logistik/C_Logistik/req_opname_acc/$1';
$route['trackingtim/(:any)']                        = 'logistik/C_Logistik/admtrackingtim/$1';
$route['compare_opname']                            = 'logistik/C_Logistik/compare_opname';
$route['compare_wilayah/(:any)']                    = 'logistik/C_Logistik/compare_wilayah/$1';
$route['opname_datapending']                        = 'logistik/C_Logistik/opname_datapending';
$route['request_opname_admin']                      = 'logistik/C_Logistik/request_opname_admin';
$route['detailtrack/(:any)/(:any)']                 = 'logistik/C_Logistik/detail_tracking_input/$1/$2';
$route['export_compare_allbarang']                  = 'logistik/C_Logistik/export_compare_allbarang';
$route['usropname_input']                           = 'logistik/C_Logistik/usropname_input';
$route['delete_opname/(:any)']                      = 'logistik/C_Logistik/delete_opname/$1';
$route['data_final_input_opname']                   = 'logistik/C_Logistik/data_final_input_opname';

//LOGISTIK - DO
$route['data_preview_do']                           = 'logistik/C_Logistik/preview_csv';
$route['pre_do/insert_csv']                         = 'logistik/C_Logistik/insert_csv';
$route['logistik']                                  = 'logistik/C_Logistik/delivery_order';
$route['logistikprepare']                           = 'logistik/C_Logistik/delivery_order';
$route['logistik/so_siap_loading']                  = 'logistik/C_Logistik/so_siap_loading';
$route['logistik/so_online_rute']                   = 'logistik/C_Logistik/so_online_rute';
$route['logistik/so_online_rute/simpan']            = 'logistik/C_Logistik/simpan_so_online_rute';
$route['logistik/so_siap_loading/tambah']           = 'logistik/C_Logistik/tambah_so_siap_loading';
$route['logistik/so_siap_loading/tambah/(:any)']    = 'logistik/C_Logistik/simpan_tambah_so_siap_loading/$1';
$route['logistik/so_siap_loading/verifikasi/(:any)'] = 'logistik/C_Logistik/verifikasi_barang_so_siap_loading/$1';
$route['logistik/so_siap_loading/verifikasi/(:any)/simpan'] = 'logistik/C_Logistik/simpan_verifikasi_barang_so_siap_loading/$1';
$route['logistik/so_siap_loading/update_urutan']     = 'logistik/C_Logistik/update_urutan_so_siap_loading';
$route['logistik/so_siap_loading/siap_faktur']      = 'logistik/C_Logistik/siap_faktur_so_siap_loading';
$route['logistik/so_siap_loading/kembalikan/(:any)'] = 'logistik/C_Logistik/kembalikan_so_siap_loading/$1';
$route['create_do']                                 = 'logistik/C_Logistik/create_do';
$route['view_faktur_not_list']                      = 'logistik/C_Logistik/view_faktur_not_list';
$route['ajax_view_faktur_not_list']                 = 'logistik/C_Logistik/ajax_view_faktur_not_list';
$route['ajax_update_kd_barang_not_list']            = 'logistik/C_Logistik/ajax_update_kd_barang_not_list';
$route['faktur_on_site']                            = 'logistik/C_Logistik/faktur_on_site';
$route['edited_rute_do']                            = 'logistik/C_Logistik/edited_rute_do';
$route['insert_tmp']                                = 'logistik/C_Logistik/insert_tmp';
$route['insert_tmp/(:any)/(:any)']                  = 'logistik/C_Logistik/insert_tmp/$1/$2';
$route['revert_do']                                 = 'logistik/C_Logistik/revert_do';
$route['revert_do/(:any)/(:any)']                   = 'logistik/C_Logistik/revert_do/$1/$2';
$route['cancel_fk/(:any)/(:any)']                   = 'logistik/C_Logistik/cancel_fk/$1/$2';
$route['detail_fk']                                 = 'logistik/C_Logistik/detail_fk';
$route['detail_fk/(:any)']                          = 'logistik/C_Logistik/detail_fk/$1';
$route['insertfromdraft']                           = 'logistik/C_Logistik/insertfromdraft';
$route['insertfromdraft_batch']                     = 'logistik/C_Logistik/insertfromdraft_batch';
$route['insertfromdraft/(:any)/(:any)']             = 'logistik/C_Logistik/insertfromdraft/$1/$2';
$route['detail_do/(:any)']                          = 'logistik/C_Logistik/detail_do/$1';
$route['logistik/get_faktur']                       = 'logistik/C_Logistik/get_faktur';

$route['faktur_bintang']                            = 'logistik/C_Logistik/faktur_bintang';
$route['get_fktur_bintang']                         = 'logistik/C_Logistik/get_fktur_bintang';
$route['get_customer_bintang']                      = 'logistik/C_Logistik/get_customer_bintang';
$route['update_customer_faktur']                    = 'logistik/C_Logistik/update_customer_faktur';

$route['tonase_report']                             = 'logistik/C_Logistik/tonase_report';
$route['do/confirm_sales']              = 'logistik/C_Logistik/confirm_sales';
$route['get_list_faktur_ajax'] = 'logistik/C_Logistik/get_list_faktur_ajax';

// LOGISTIK - Checker
$route['checker']                                   = 'logistik/C_Checker/index';
$route['checker/so_loading']                        = 'logistik/C_Checker/so_loading';
$route['checker/so_loading/riwayat']                = 'logistik/C_Checker/so_loading_riwayat';
$route['checker/so_loading/riwayat_detail/(:num)']  = 'logistik/C_Checker/so_loading_riwayat_detail/$1';
$route['checker/so_loading/detail/(:any)']          = 'logistik/C_Checker/so_loading_detail/$1';
$route['checker/so_loading/start']                  = 'logistik/C_Checker/start_so_loading_rute';
$route['checker/so_loading/assign_checker']         = 'logistik/C_Checker/assign_checker_so_rute';
$route['checker/so_loading/cancel']                 = 'logistik/C_Checker/cancel_so_loading_rute';
$route['checker/so_loading/pause']                  = 'logistik/C_Checker/pause_so_loading_rute';
$route['checker/so_loading/prepare']                = 'logistik/C_Checker/prepare_so_loading_rute';
$route['checker/so_loading/open_additional']         = 'logistik/C_Checker/open_additional_load';
$route['checker/so_loading/close_trip']              = 'logistik/C_Checker/close_delivery_trip';
$route['checker/toggle_so_item_loaded']             = 'logistik/C_Checker/toggle_so_item_loaded';
$route['checker/selesai_loading_rute']              = 'logistik/C_Checker/selesai_loading_rute';
$route['checker/dashboard']                         = 'logistik/C_Checker/dashboard';
$route['checker/arsip']                             = 'logistik/C_Checker/arsip';
// Bongkaran
$route['checker/store']                             = 'logistik/C_Checker/store';
$route['checker/start']                             = 'logistik/C_Checker/start';
$route['checker/update_progres']                    = 'logistik/C_Checker/update_progres';
$route['checker/done']                              = 'logistik/C_Checker/done';
$route['checker/pause']                             = 'logistik/C_Checker/pause';
$route['checker/resume']                            = 'logistik/C_Checker/resume';
$route['checker/update_status_bongkaran']           = 'logistik/C_Checker/update_status_bongkaran';
$route['checker/archive_all_today']                 = 'logistik/C_Checker/archive_all_today';
$route['checker/ganti_checker']                     = 'logistik/C_Checker/ganti_checker';
$route['checker/add_checker_master']                = 'logistik/C_Checker/add_checker_master';
$route['checker/remove_checker_master']             = 'logistik/C_Checker/remove_checker_master';
// KK
$route['checker/store_kk']                          = 'logistik/C_Checker/store_kk';
$route['checker/edit_kk']                           = 'logistik/C_Checker/edit_kk';
$route['checker/hapus_kk']                          = 'logistik/C_Checker/hapus_kk';
$route['checker/siap_loading_kk']                   = 'logistik/C_Checker/siap_loading_kk';
$route['checker/update_kk']                         = 'logistik/C_Checker/update_kk';
$route['checker/start_kk']                          = 'logistik/C_Checker/start_kk';
$route['checker/update_progres_kk']                 = 'logistik/C_Checker/update_progres_kk';
$route['checker/done_kk']                           = 'logistik/C_Checker/done_kk';
$route['checker/pause_kk']                          = 'logistik/C_Checker/pause_kk';
$route['checker/resume_kk']                         = 'logistik/C_Checker/resume_kk';
$route['checker/ganti_checker_kk']                  = 'logistik/C_Checker/ganti_checker_kk';
$route['checker/assign_checker_kk']                 = 'logistik/C_Checker/assign_checker_kk';
$route['checker/detail_kk/(:any)']                  = 'logistik/C_Checker/detail_kk/$1';
// LK
$route['checker/store_lk']                          = 'logistik/C_Checker/store_lk';
$route['checker/edit_lk']                           = 'logistik/C_Checker/edit_lk';
$route['checker/hapus_lk']                          = 'logistik/C_Checker/hapus_lk';
$route['checker/siap_loading_lk']                   = 'logistik/C_Checker/siap_loading_lk';
$route['checker/update_lk']                         = 'logistik/C_Checker/update_lk';
$route['checker/start_lk']                          = 'logistik/C_Checker/start_lk';
$route['checker/update_progres_lk']                 = 'logistik/C_Checker/update_progres_lk';
$route['checker/done_lk']                           = 'logistik/C_Checker/done_lk';
$route['checker/pause_lk']                          = 'logistik/C_Checker/pause_lk';
$route['checker/resume_lk']                         = 'logistik/C_Checker/resume_lk';
$route['checker/ganti_checker_lk']                  = 'logistik/C_Checker/ganti_checker_lk';
$route['checker/assign_checker_lk']                 = 'logistik/C_Checker/assign_checker_lk';
$route['checker/detail_lk/(:any)']                  = 'logistik/C_Checker/detail_lk/$1';
// Siapkan Barang KK
$route['checker/start_siapkan_kk']                  = 'logistik/C_Checker/start_siapkan_kk';
$route['checker/update_progres_siapkan_kk']         = 'logistik/C_Checker/update_progres_siapkan_kk';
$route['checker/done_siapkan_kk']                   = 'logistik/C_Checker/done_siapkan_kk';
$route['checker/pause_siapkan_kk']                  = 'logistik/C_Checker/pause_siapkan_kk';
$route['checker/resume_siapkan_kk']                 = 'logistik/C_Checker/resume_siapkan_kk';
// Siapkan Barang LK
$route['checker/start_siapkan_lk']                  = 'logistik/C_Checker/start_siapkan_lk';
$route['checker/update_progres_siapkan_lk']         = 'logistik/C_Checker/update_progres_siapkan_lk';
$route['checker/done_siapkan_lk']                   = 'logistik/C_Checker/done_siapkan_lk';
$route['checker/pause_siapkan_lk']                  = 'logistik/C_Checker/pause_siapkan_lk';
$route['checker/resume_siapkan_lk']                 = 'logistik/C_Checker/resume_siapkan_lk';
// Notifikasi
$route['checker/push_notif']                        = 'logistik/C_Checker/push_notif';
$route['checker/get_notif']                         = 'logistik/C_Checker/get_notif';
$route['checker/read_notif']                        = 'logistik/C_Checker/read_notif';

//LOGISTIK - DO (FAKTUR PENDING)
$route['detail_fk_pnd/(:any)']                      = 'logistik/C_Logistik/detail_fk_pnd/$1';
$route['create_pending_do/(:any)']                  = 'logistik/C_Logistik/create_pending_do/$1';

// $route['list_faktur/(:any)/(:any)']              = 'logistik/C_Logistik/list_faktur_sortby_rute/$1/$2';

$route['list_faktur/(:any)']                        = 'logistik/C_Logistik/list_faktur_sortby_rute/$1';
$route['acc_check/(:any)/(:any)/(:any)']            = 'logistik/C_Logistik/acc_check/$1/$2/$3';
$route['rekam_order_check']                         = 'logistik/C_Logistik/rekam_order_check';
$route['do/update_urutan_faktur']                   = 'logistik/C_Logistik/update_urutan_faktur_do';
$route['do/repost_status']                          = 'logistik/C_Logistik/repost_status';
$route['do/delete_ics_do']                          = 'logistik/C_Logistik/delete_ics_do';
$route['print_do/(:any)']                           = 'logistik/C_Logistik/print_do/$1';
$route['print_regis/(:any)']                        = 'logistik/C_Logistik/print_regis/$1';
$route['print_checker/(:any)']                      = 'logistik/C_Logistik/print_checker/$1';
$route['pnd_br_detpo/(:any)/(:any)/(:any)']         = 'logistik/C_Logistik/pnd_br_detpo/$1/$2/$3';
$route['get_barang']                                = 'logistik/C_Logistik/get_barang';
$route['get_barang_pending_detail']                 = 'logistik/C_Logistik/get_barang_pending_detail';
$route['update_barang_pending']                     = 'logistik/C_Logistik/update_barang_pending';
$route['update_barang']                             = 'logistik/C_Logistik/update_barang';
$route['rekam_do']                                  = 'logistik/C_Logistik/rekam_do';
$route['truncatelog/(:any)/(:any)']                 = 'logistik/C_Logistik/truncatelog/$1/$2';
$route['get_tmp_do']                                = 'logistik/C_Logistik/get_tmp_do';
$route['get_tmpdonorut']                            = 'logistik/C_Logistik/get_tmpdonorut';
$route['update_norut']                              = 'logistik/C_Logistik/update_norut';
$route['save_do']                                   = 'logistik/C_Logistik/save_do';
$route['custupdate']                                = 'logistik/C_Logistik/custupdate';

// ---- Sales Order ----
$route['sales_order']                               = 'sales/C_SalesOrder/index';
$route['sales_order/create']                        = 'sales/C_SalesOrder/create';
$route['sales_order/store']                         = 'sales/C_SalesOrder/store';
$route['sales_order/detail/(:any)']                 = 'sales/C_SalesOrder/detail/$1';
$route['sales_order/edit/(:any)']                   = 'sales/C_SalesOrder/edit/$1';
$route['sales_order/update/(:any)']                 = 'sales/C_SalesOrder/update/$1';
$route['sales_order/cancel/(:any)']                 = 'sales/C_SalesOrder/cancel/$1';
$route['sales_order/delete/(:num)']                 = 'sales/C_SalesOrder/delete/$1';
$route['sales_order/rekam/(:any)']                  = 'sales/C_SalesOrder/rekam/$1';
$route['sales_order/approval']                      = 'sales/C_SalesOrder/approval';
$route['sales_order/approve']                       = 'sales/C_SalesOrder/approve';
$route['sales_order/get_stock']                     = 'sales/C_SalesOrder/get_stock';
$route['sales_order/get_barang']                    = 'sales/C_SalesOrder/get_barang';
$route['sales_order/open_plafon_sso']               = 'sales/C_SalesOrder/open_plafon_sso';
$route['sales_order/ajax_customer_piutang']          = 'sales/C_SalesOrder/ajax_customer_piutang';
$route['sales_order/activity_log']                  = 'sales/C_SalesOrder/activity_log';
$route['sales_order/activity_log_so/(:any)']        = 'sales/C_SalesOrder/activity_log_so/$1';  // tambahan
$route['sales_order/form_faktur/(:any)']            = 'sales/C_SalesOrder/admin_sc_pilih_barang/$1';       // faktur dibuat dari Admin SC
$route['sales_order/simpan_faktur/(:any)']          = 'sales/C_SalesOrder/simpan_faktur/$1';     // tambahan
$route['sales_order/detail_faktur/(:any)']          = 'sales/C_SalesOrder/detail_faktur/$1';     // tambahan
$route['sales_order/admin_sc']                      = 'sales/C_SalesOrder/admin_sc';
$route['sales_order/admin_sc/faktur']               = 'sales/C_SalesOrder/admin_sc_faktur';
$route['sales_order/admin_sc/faktur/print_rute']    = 'sales/C_SalesOrder/admin_sc_print_faktur_rute';
$route['sales_order/admin_sc/pilih_barang/(:any)']  = 'sales/C_SalesOrder/admin_sc_pilih_barang/$1';
$route['sales_order/admin_sc/form_faktur/(:any)']   = 'sales/C_SalesOrder/admin_sc_form_faktur/$1';
$route['sales_order/admin_sc/update_harga_faktur/(:any)'] = 'sales/C_SalesOrder/admin_sc_update_harga_faktur/$1';
$route['admin_sc']                                  = 'sales/C_SalesOrder/admin_sc';
$route['sales_order/faktur_rute']                   = 'sales/C_SalesOrder/faktur_rute';
$route['sales_order/so_rute']                       = 'sales/C_SalesOrder/so_rute';
$route['sales_order/riwayat_loading']               = 'sales/C_SalesOrder/riwayat_loading';
$route['sales_order/riwayat_loading_detail/(:num)'] = 'sales/C_SalesOrder/riwayat_loading_detail/$1';
$route['sales_order/bulk_update_so_rute']           = 'sales/C_SalesOrder/bulk_update_so_rute';
$route['sales_order/plot_online_to_trip']           = 'sales/C_SalesOrder/plot_online_to_trip';
$route['sales_order/confirm_online_trip_loading']   = 'sales/C_SalesOrder/confirm_online_trip_loading';
$route['sales_order/reset_so_rute']                 = 'sales/C_SalesOrder/reset_so_rute';
$route['sales_order/confirm_so_rute_loading']       = 'sales/C_SalesOrder/confirm_so_rute_loading';
$route['sales_order/list_do']                       = 'sales/C_SalesOrder/list_do';
$route['sales_order/detail_do/(:any)']              = 'sales/C_SalesOrder/detail_do/$1';
$route['sales_order/confirm_loading']               = 'sales/C_SalesOrder/confirm_loading';
$route['sales_order/confirm_rute_loading']          = 'sales/C_SalesOrder/confirm_rute_loading';
$route['sales_order/admin_sc/repost_faktur_item']   = 'sales/C_SalesOrder/repost_faktur_item';
$route['sales_order/admin_sc/get_faktur_detail_json'] = 'sales/C_SalesOrder/get_faktur_detail_json';
$route['sales_order/admin_sc/get_faktur_detail_info_json'] = 'sales/C_SalesOrder/get_faktur_detail_info_json';
$route['pecah_faktur']                              = 'sales/C_SalesOrder/pecah_faktur';
$route['sales_order/pecah_faktur']                  = 'sales/C_SalesOrder/pecah_faktur';
$route['sales_order/faktur_h_import']                = 'sales/C_SalesOrder/faktur_h_import';
$route['sales_order/faktur_h_import_datatable']      = 'sales/C_SalesOrder/faktur_h_import_datatable';
$route['faktur_h_import']                            = 'sales/C_SalesOrder/faktur_h_import';
$route['sales_order/import_faktur_h']                = 'sales/C_SalesOrder/import_faktur_h';
$route['sales_order/template_import_faktur_h']       = 'sales/C_SalesOrder/template_import_faktur_h';
$route['pecah_faktur/import_h']                      = 'sales/C_SalesOrder/import_faktur_h';
$route['pecah_faktur/template_import_h']             = 'sales/C_SalesOrder/template_import_faktur_h';
$route['sales_order/detail_faktur_h_import_json/(:any)'] = 'sales/C_SalesOrder/detail_faktur_h_import_json/$1';
$route['sales_order/cetak_faktur_h_import/(:any)']   = 'sales/C_SalesOrder/cetak_faktur_h_import/$1';
$route['pecah_faktur/cetak_import/(:any)']           = 'sales/C_SalesOrder/cetak_faktur_h_import/$1';
$route['sales_order/cetak_semua_faktur_h_import']    = 'sales/C_SalesOrder/cetak_semua_faktur_h_import';
$route['pecah_faktur/cetak_semua_import']            = 'sales/C_SalesOrder/cetak_semua_faktur_h_import';
$route['sales_order/hapus_faktur_h_import/(:any)']   = 'sales/C_SalesOrder/hapus_faktur_h_import/$1';
$route['pecah_faktur/hapus_import/(:any)']           = 'sales/C_SalesOrder/hapus_faktur_h_import/$1';
$route['sales_order/hapus_faktur_h_import_batch']    = 'sales/C_SalesOrder/hapus_faktur_h_import_batch';
$route['pecah_faktur/hapus_import_batch']            = 'sales/C_SalesOrder/hapus_faktur_h_import_batch';
$route['sales_order/template_import_pelunasan_faktur_h'] = 'sales/C_SalesOrder/template_import_pelunasan_faktur_h';
$route['sales_order/import_pelunasan_faktur_h']          = 'sales/C_SalesOrder/import_pelunasan_faktur_h';
$route['sales_order/lunasi_faktur_h_import']             = 'sales/C_SalesOrder/lunasi_faktur_h_import';
$route['sales_order/lunasi_faktur_h_import_batch']       = 'sales/C_SalesOrder/lunasi_faktur_h_import_batch';
$route['sales_order/unpost_pelunasan_faktur_h_import/(:any)'] = 'sales/C_SalesOrder/unpost_pelunasan_faktur_h_import/$1';
$route['sales_order/unpost_pelunasan_faktur_h_import_batch']  = 'sales/C_SalesOrder/unpost_pelunasan_faktur_h_import_batch';
$route['sales_order/jurnal_pelunasan_faktur_h_import_json/(:any)'] = 'sales/C_SalesOrder/jurnal_pelunasan_faktur_h_import_json/$1';
$route['sales_order/export_faktur_h_lunas']                    = 'sales/C_SalesOrder/export_faktur_h_lunas';
$route['sales_order/lunasi_faktur_z_pecah']                           = 'sales/C_SalesOrder/lunasi_faktur_z_pecah';
$route['pecah_faktur/lunasi_faktur_h']                               = 'sales/C_SalesOrder/lunasi_faktur_z_pecah';
$route['sales_order/lunasi_faktur_z_pecah_batch']                     = 'sales/C_SalesOrder/lunasi_faktur_z_pecah_batch';
$route['pecah_faktur/lunasi_faktur_h_batch']                         = 'sales/C_SalesOrder/lunasi_faktur_z_pecah_batch';
$route['sales_order/unpost_pelunasan_faktur_z_pecah/(:any)']         = 'sales/C_SalesOrder/unpost_pelunasan_faktur_z_pecah/$1';
$route['sales_order/unpost_pelunasan_faktur_z_pecah_batch']          = 'sales/C_SalesOrder/unpost_pelunasan_faktur_z_pecah_batch';
$route['sales_order/jurnal_pelunasan_faktur_z_pecah_json/(:any)']   = 'sales/C_SalesOrder/jurnal_pelunasan_faktur_z_pecah_json/$1';
$route['sales_order/jurnal_penjualan_faktur_z_pecah_json/(:any)']   = 'sales/C_SalesOrder/jurnal_penjualan_faktur_z_pecah_json/$1';
$route['sales_order/sinkronkan_jurnal_penjualan_faktur_h']           = 'sales/C_SalesOrder/sinkronkan_jurnal_penjualan_faktur_h';
$route['sales_order/export_faktur_z_pecah_lunas']                     = 'sales/C_SalesOrder/export_faktur_z_pecah_lunas';
$route['pecah_faktur/export_faktur_h_lunas']                          = 'sales/C_SalesOrder/export_faktur_z_pecah_lunas';
$route['pecah_faktur_kios/(:any)']                  = 'sales/C_SalesOrder/pecah_faktur_kios/$1';
$route['sales_order/pecah_faktur_kios/(:any)']      = 'sales/C_SalesOrder/pecah_faktur_kios/$1';
$route['sales_order/auto_split_kios/(:any)']        = 'sales/C_SalesOrder/auto_split_kios/$1';
$route['sales_order/split_faktur/(:any)']           = 'sales/C_SalesOrder/split_faktur/$1';
$route['sales_order/simpan_split_faktur/(:any)']     = 'sales/C_SalesOrder/simpan_split_faktur/$1';
$route['sales_order/split_faktur_batch']            = 'sales/C_SalesOrder/split_faktur_batch';
$route['sales_order/simpan_split_faktur_batch']     = 'sales/C_SalesOrder/simpan_split_faktur_batch';
$route['sales_order/detail_faktur_pecah/(:any)']     = 'sales/C_SalesOrder/detail_faktur_pecah/$1';
$route['sales_order/cetak_faktur_pecah/(:any)']          = 'sales/C_SalesOrder/cetak_faktur_pecah/$1';
$route['pecah_faktur/cetak/(:any)']                      = 'sales/C_SalesOrder/cetak_faktur_pecah/$1';
$route['sales_order/cetak_semua_faktur_pecah']           = 'sales/C_SalesOrder/cetak_semua_faktur_pecah';
$route['pecah_faktur/cetak_semua']                       = 'sales/C_SalesOrder/cetak_semua_faktur_pecah';
$route['sales_order/hapus_faktur_pecah/(:any)']          = 'sales/C_SalesOrder/hapus_faktur_pecah/$1';
$route['sales_order/hapus_faktur_z/(:any)']              = 'sales/C_SalesOrder/hapus_faktur_z/$1';
$route['pecah_faktur/hapus/(:any)']                      = 'sales/C_SalesOrder/hapus_faktur_pecah/$1';
$route['sales_order/unpost_faktur_pecah_batch']          = 'sales/C_SalesOrder/unpost_faktur_pecah_batch';
$route['pecah_faktur/unpost_batch']                      = 'sales/C_SalesOrder/unpost_faktur_pecah_batch';
$route['sales_order/ubah_customer_faktur_z']             = 'sales/C_SalesOrder/ubah_customer_faktur_z';
$route['pecah_faktur/ubah_customer']                     = 'sales/C_SalesOrder/ubah_customer_faktur_z';
$route['sales_order/customer_acak']                  = 'sales/C_SalesOrder/customer_acak';
$route['sales_order/import_customer_acak']          = 'sales/C_SalesOrder/import_customer_acak';
$route['sales_order/template_import_customer_acak'] = 'sales/C_SalesOrder/template_import_customer_acak';
$route['sales_order/export_customer_acak']           = 'sales/C_SalesOrder/export_customer_acak';
$route['sales_order/template_import_customer_acak']   = 'sales/C_SalesOrder/template_import_customer_acak';
$route['sales_order/import_customer_acak']            = 'sales/C_SalesOrder/import_customer_acak';
$route['sales_order/simpan_customer_acak']           = 'sales/C_SalesOrder/simpan_customer_acak';
$route['sales_order/update_customer_acak']           = 'sales/C_SalesOrder/update_customer_acak';
$route['sales_order/hapus_customer_acak/(:any)']      = 'sales/C_SalesOrder/hapus_customer_acak/$1';
$route['sales_order/get_next_kode_acak']             = 'sales/C_SalesOrder/get_next_kode_acak';
$route['sales_order/ajax_search_kios']               = 'sales/C_SalesOrder/ajax_search_kios';
$route['sales_order/export_faktur_pecah']              = 'sales/C_SalesOrder/export_faktur_pecah';
$route['pecah_faktur/export']                         = 'sales/C_SalesOrder/export_faktur_pecah';
$route['sales_order/export_faktur_z_belum']           = 'sales/C_SalesOrder/export_faktur_z_belum';
$route['pecah_faktur/export_belum']                   = 'sales/C_SalesOrder/export_faktur_z_belum';
$route['sales_order/export_faktur_z_selesai']         = 'sales/C_SalesOrder/export_faktur_z_selesai';
$route['pecah_faktur/export_selesai']                 = 'sales/C_SalesOrder/export_faktur_z_selesai';
$route['sales_order/reset_pecah_faktur_induk/(:any)'] = 'sales/C_SalesOrder/reset_pecah_faktur_induk/$1';
$route['sales_order/admin_sc/kembalikan_so_ke_sales'] = 'sales/C_SalesOrder/kembalikan_so_ke_sales';
$route['sales_order/admin_sc/get_faktur_activity_log_json'] = 'sales/C_SalesOrder/get_faktur_activity_log_json';
$route['sales_order/admin_sc/activity_log'] = 'sales/C_SalesOrder/admin_sc_activity_log';

// ---- Sales Order Loby (Direct Cash Sales) ----
$route['sales_order_loby']                                  = 'sales/C_SalesOrderLoby/index';
$route['sales_order_loby/create']                           = 'sales/C_SalesOrderLoby/create';
$route['sales_order_loby/store']                            = 'sales/C_SalesOrderLoby/store';
$route['sales_order_loby/detail/(:any)']                    = 'sales/C_SalesOrderLoby/detail/$1';
$route['sales_order_loby/edit/(:any)']                      = 'sales/C_SalesOrderLoby/edit/$1';
$route['sales_order_loby/update/(:any)']                    = 'sales/C_SalesOrderLoby/update/$1';
$route['sales_order_loby/cancel/(:any)']                    = 'sales/C_SalesOrderLoby/cancel/$1';
$route['sales_order_loby/delete/(:any)']                    = 'sales/C_SalesOrderLoby/delete/$1';
$route['sales_order_loby/unpost']                           = 'sales/C_SalesOrderLoby/unpost';
$route['sales_order_loby/unpost/(:any)']                    = 'sales/C_SalesOrderLoby/unpost/$1';
$route['sales_order_loby/form_faktur/(:any)']               = 'sales/C_SalesOrderLoby/form_faktur/$1';
$route['sales_order_loby/simpan_faktur/(:any)']             = 'sales/C_SalesOrderLoby/simpan_faktur/$1';
$route['sales_order_loby/detail_faktur/(:any)']             = 'sales/C_SalesOrderLoby/detail_faktur/$1';
$route['sales_order_loby/print_faktur/(:any)']              = 'sales/C_SalesOrderLoby/print_faktur/$1';
$route['sales/template-faktur']                             = 'sales/C_PrintTemplate/index';
$route['sales/template-faktur/get/(:num)']                  = 'sales/C_PrintTemplate/ajax_get_template/$1';
$route['sales/template-faktur/save']                        = 'sales/C_PrintTemplate/ajax_save';
$route['sales/template-faktur/save-as']                     = 'sales/C_PrintTemplate/ajax_save_as';
$route['sales/template-faktur/set-default']                 = 'sales/C_PrintTemplate/ajax_set_default';
$route['sales/template-faktur/reset-default']               = 'sales/C_PrintTemplate/ajax_reset_default';
$route['sales/template-faktur/delete']                      = 'sales/C_PrintTemplate/ajax_delete';
$route['sales_order_loby/detail_jurnal_ajax/(:any)']        = 'sales/C_SalesOrderLoby/detail_jurnal_ajax/$1';
$route['sales_order_loby/get_stock']                        = 'sales/C_SalesOrderLoby/get_stock';
$route['sales_order_loby/get_barang']                       = 'sales/C_SalesOrderLoby/get_barang';



// ---- Retur Penjualan (SPR) ----
$route['retur_penjualan']                                    = 'sales/C_ReturPenjualan/index';
$route['retur_penjualan/create']                             = 'sales/C_ReturPenjualan/create';
$route['retur_penjualan/store']                              = 'sales/C_ReturPenjualan/store';
$route['retur_penjualan/edit/(:any)']                        = 'sales/C_ReturPenjualan/edit/$1';
$route['retur_penjualan/update/(:any)']                      = 'sales/C_ReturPenjualan/update/$1';
$route['retur_penjualan/delete/(:any)']                      = 'sales/C_ReturPenjualan/delete/$1';
$route['retur_penjualan/detail/(:any)']                      = 'sales/C_ReturPenjualan/detail/$1';
$route['retur_penjualan/submit/(:any)']                      = 'sales/C_ReturPenjualan/submit/$1';
$route['retur_penjualan/print/(:any)']                       = 'sales/C_ReturPenjualan/print_spr/$1';
$route['retur_penjualan/ajax/search_barang']                 = 'sales/C_ReturPenjualan/ajax_search_barang';
$route['retur_penjualan/ajax/search_customer']               = 'sales/C_ReturPenjualan/ajax_search_customer';
$route['retur_penjualan/ajax/search_faktur']                 = 'sales/C_ReturPenjualan/ajax_search_faktur';
// Manager SC (Mng SC)
$route['retur_penjualan/mngsc/verifikasi/(:any)']          = 'sales/C_ReturPenjualan/mngsc_verifikasi/$1';
$route['retur_penjualan/mngsc/simpan/(:any)']              = 'sales/C_ReturPenjualan/mngsc_simpan/$1';
// Kadep UB (Jagung)
$route['retur_penjualan/kadepub/verifikasi/(:any)']          = 'sales/C_ReturPenjualan/kadepub_verifikasi/$1';
$route['retur_penjualan/kadepub/simpan/(:any)']              = 'sales/C_ReturPenjualan/kadepub_simpan/$1';
// Admin Retur (Adm Retur)
$route['retur_penjualan/admretur/cek/(:any)']                = 'sales/C_ReturPenjualan/admretur_cek/$1';
$route['retur_penjualan/admretur/simpan/(:any)']             = 'sales/C_ReturPenjualan/admretur_simpan/$1';
// Kadep SC
$route['retur_penjualan/kadep_sc/approve/(:any)']            = 'sales/C_ReturPenjualan/kadep_sc_approve/$1';
$route['retur_penjualan/kadep_sc/simpan/(:any)']             = 'sales/C_ReturPenjualan/kadep_sc_simpan/$1';
// Logistik
$route['retur_penjualan/logistik/proses/(:any)']             = 'sales/C_ReturPenjualan/logistik_proses/$1';
$route['retur_penjualan/logistik/simpan/(:any)']             = 'sales/C_ReturPenjualan/logistik_simpan/$1';
$route['retur_penjualan/history']                            = 'sales/C_ReturPenjualan/history';

// ---- ADMLPB — Buat Retur dari SPR disetujui Kadep ----
$route['retur_penjualan/admlpb']                             = 'sales/C_ReturPenjualan/admlpb2_index';
$route['retur_penjualan/admlpb2']                            = 'sales/C_ReturPenjualan/admlpb2_index';
$route['retur_penjualan/retur/buat/(:any)']                  = 'sales/C_ReturPenjualan/retur_buat/$1';
$route['retur_penjualan/retur/simpan/(:any)']                = 'sales/C_ReturPenjualan/retur_simpan/$1';
$route['retur_penjualan/retur/request_adjustment/(:any)']    = 'sales/C_ReturPenjualan/retur_request_adjustment/$1';
$route['retur_penjualan/retur/adjustment/(:any)']            = 'sales/C_ReturPenjualan/retur_adjustment_review/$1';
$route['retur_penjualan/retur/adjustment_approve/(:any)']    = 'sales/C_ReturPenjualan/retur_adjustment_approve/$1';
$route['retur_penjualan/retur/adjustment_reject/(:any)']     = 'sales/C_ReturPenjualan/retur_adjustment_reject/$1';
$route['retur_penjualan/retur/edit/(:any)']                  = 'sales/C_ReturPenjualan/retur_edit/$1';
$route['retur_penjualan/retur/update/(:any)']                = 'sales/C_ReturPenjualan/retur_update/$1';
$route['retur_penjualan/retur/submit/(:any)']                = 'sales/C_ReturPenjualan/retur_submit/$1';

// ---- Retur Penjualan ----
$route['retur_penjualan/retur']                              = 'sales/C_ReturPenjualan/retur_list';
$route['retur_penjualan/retur/detail/(:any)']                = 'sales/C_ReturPenjualan/retur_detail/$1';
$route['retur_penjualan/retur/approve/(:any)']               = 'sales/C_ReturPenjualan/retur_approve/$1';
$route['retur_penjualan/retur/approve_simpan/(:any)']        = 'sales/C_ReturPenjualan/retur_approve_simpan/$1';
$route['retur_penjualan/retur/print/(:any)']                 = 'sales/C_ReturPenjualan/retur_print/$1';
$route['retur_penjualan/retur/history']                       = 'sales/C_ReturPenjualan/retur_history';
// Admin Stock
$route['retur_penjualan/retur/verifikasi/(:any)']            = 'sales/C_ReturPenjualan/retur_verifikasi/$1';
$route['retur_penjualan/retur/verifikasi_simpan/(:any)']     = 'sales/C_ReturPenjualan/retur_verifikasi_simpan/$1';
// Collection
$route['retur_penjualan/retur/collection/(:any)']            = 'sales/C_ReturPenjualan/retur_collection/$1';
$route['retur_penjualan/retur/collection_simpan/(:any)']     = 'sales/C_ReturPenjualan/retur_collection_simpan/$1';
// Kasir
$route['retur_penjualan/retur/kasir/(:any)']                 = 'sales/C_ReturPenjualan/retur_kasir/$1';
$route['retur_penjualan/retur/kasir_simpan/(:any)']          = 'sales/C_ReturPenjualan/retur_kasir_simpan/$1';
$route['retur_penjualan/activity_log']                       = 'sales/C_ReturPenjualan/activity_log';
$route['retur_penjualan/get_pending_notifications']          = 'sales/C_ReturPenjualan/get_pending_notifications';
$route['retur_penjualan/setting_approval']                   = 'sales/C_ReturPenjualan/setting_approval';
$route['retur_penjualan/setting_approval/save']              = 'sales/C_ReturPenjualan/setting_approval_save';

// COBA API
$route['getdata_kiupo']                             = 'api/C_Api';
$route['sync_pre_po_erp']                          = 'api/C_Api/sync_pre_po_erp';
$route['po-sync/run']                              = 'api/C_PoSync/run';
$route['po-sync/status']                           = 'api/C_PoSync/status';
$route['po-sync/preflight']                        = 'api/C_PoSync/preflight';
$route['po-sync/preflight/remote']                 = 'api/C_PoSync/preflight/remote';
$route['po-sync/resume']                           = 'api/C_PoSync/resume';
$route['po-sync/verify']                           = 'api/C_PoSync/verify';
$route['po-sync/verify-hosting']                   = 'api/C_PoSync/verify_hosting';

//SCHEDULE DIREKTUR
$route['schedule_direktur']                         = 'schedule/C_Schedule';
$route['act_schedule/(:any)']                       = 'schedule/C_Schedule/act_schedule/$1';

// DEVELOPMENT 
$route['development']                               = 'schedule/C_Development/dashboard_do';

// EXTRAVAGANZA - UNDIAN
$route['extravaganza']                              = 'extravaganza/C_Extravaganza';
$route['extravaganza_undian']                       = 'extravaganza/C_Extravaganza/undian';
$route['extravaganza_savewin']                      = 'extravaganza/C_Extravaganza/save_win';

// EXTRAVAGANZA - REGISTRASI
$route['extravaganza_registrasi']                   = 'extravaganza/C_Extravaganza/registrasi_tamu';

// USER REPORT
$route['user_report']                               = 'karyawan_report/C_Report';

// PRICELIST - ONLINE & INTEGRATED MODULE
$route['pricelist_online']                          = 'keuangan/C_Keuangan/pricelist_online';
$route['pricelist']                                 = 'C_Pricelist/index';
$route['pricelist/kpi']                             = 'C_Pricelist/ajax_kpi';
$route['pricelist/data']                            = 'C_Pricelist/ajax_data';
$route['pricelist/hpp_data']                        = 'C_Pricelist/ajax_hpp_data';
$route['pricelist/inline_edit']                     = 'C_Pricelist/inline_edit';
$route['pricelist/save_item']                       = 'C_Pricelist/save_item';
$route['pricelist/qty_headers']                     = 'C_Pricelist/ajax_qty_headers';
$route['pricelist/save_qty_header']                 = 'C_Pricelist/save_qty_header';
$route['pricelist/sync_master']                     = 'C_Pricelist/sync_master';
$route['pricelist/search_master_barang']            = 'C_Pricelist/search_master_barang';
$route['pricelist/import_excel']                    = 'C_Pricelist/import_excel';
$route['pricelist/export_excel']                    = 'C_Pricelist/export_excel';
$route['pricelist/recalculate']                     = 'C_Pricelist/recalculate_all';
$route['pricelist/history']                         = 'C_Pricelist/history';
$route['pricelist/save_view_config']                = 'C_Pricelist/save_view_config';
$route['pricelist/delete_view_config']              = 'C_Pricelist/delete_view_config';

// SALES TONASE KUBIKASI

// EXPORT

// SALES KIU KATALOG
$route['kiu_katalog']                               = 'sales/C_ExportStock/export';

//IndeksNilaiKepuasanPelanggan
$route['kepuasan_pelanggan']                        = 'pelanggan/C_Pelanggan';
$route['nilai_ipkp/(:any)']                         = 'pelanggan/C_Pelanggan/input_nilai/$1';
$route['ratingreview']                              = 'pelanggan/C_Pelanggan/rating_review';

// LPB
$route['ics/print_lpb_record/(:num)']               = 'logistik/C_Ics/print_lpb_record/$1';
$route['ics/print_lpb_records_all']                 = 'logistik/C_Ics/print_lpb_records_all';

//LOGISTIK - Checker
$route['checker/edit_kk']                           = 'logistik/C_Checker/edit_kk';
$route['checker/hapus_kk']                          = 'logistik/C_Checker/hapus_kk';
$route['checker/edit_lk']                           = 'logistik/C_Checker/edit_lk';
$route['checker/hapus_lk']                          = 'logistik/C_Checker/hapus_lk';
$route['checker/pause']                             = 'logistik/C_Checker/pause';
$route['checker/resume']                            = 'logistik/C_Checker/resume';
$route['checker/pause_kk']                          = 'logistik/C_Checker/pause_kk';
$route['checker/resume_kk']                         = 'logistik/C_Checker/resume_kk';
$route['checker/pause_lk']                          = 'logistik/C_Checker/pause_lk';
$route['checker/resume_lk']                         = 'logistik/C_Checker/resume_lk';
$route['checker/start_siapkan_kk']                  = 'logistik/C_Checker/start_siapkan_kk';
$route['checker/update_progres_siapkan_kk']         = 'logistik/C_Checker/update_progres_siapkan_kk';
$route['checker/done_siapkan_kk']                   = 'logistik/C_Checker/done_siapkan_kk';
$route['checker/pause_siapkan_kk']                  = 'logistik/C_Checker/pause_siapkan_kk';
$route['checker/resume_siapkan_kk']                 = 'logistik/C_Checker/resume_siapkan_kk';
$route['checker/start_siapkan_lk']                  = 'logistik/C_Checker/start_siapkan_lk';
$route['checker/update_progres_siapkan_lk']         = 'logistik/C_Checker/update_progres_siapkan_lk';
$route['checker/done_siapkan_lk']                   = 'logistik/C_Checker/done_siapkan_lk';
$route['checker/pause_siapkan_lk']                  = 'logistik/C_Checker/pause_siapkan_lk';
$route['checker/resume_siapkan_lk']                 = 'logistik/C_Checker/resume_siapkan_lk';
$route['checker/detail_kk/(:any)']                  = 'logistik/C_Checker/detail_kk/$1';
$route['checker/detail_lk/(:any)']                  = 'logistik/C_Checker/detail_lk/$1';

// BUKU BESAR & JURNAL UMUM
$route['buku_besar/jurnal_umum']                    = 'keuangan/C_BukuBesar/jurnal_umum';
$route['buku_besar/jurnal_umum_list']               = 'keuangan/C_BukuBesar/jurnal_umum_list';
$route['buku_besar/jurnal_umum_store']              = 'keuangan/C_BukuBesar/jurnal_umum_store';
$route['buku_besar/jurnal_umum_delete']             = 'keuangan/C_BukuBesar/jurnal_umum_delete';
$route['buku_besar/jurnal_umum_detail']             = 'keuangan/C_BukuBesar/jurnal_umum_detail';
$route['buku_besar/jurnal_umum_next_ref']           = 'keuangan/C_BukuBesar/get_next_ref';
// APPROVAL EDIT HARGA SALES ORDER
$route['sales_order/admin_sc/minta_approval_harga/(:num)']  = 'sales/C_SalesOrder/admin_sc_minta_approval_harga/$1';
$route['sales_order/admin_sc/get_approval_status/(:num)']    = 'sales/C_SalesOrder/admin_sc_get_approval_status/$1';
$route['sales_order/admin_sc/approve_harga']                 = 'sales/C_SalesOrder/admin_sc_approve_harga';
$route['sales_order/admin_sc/reject_harga']                  = 'sales/C_SalesOrder/admin_sc_reject_harga';
$route['sales_order/admin_sc/get_pending_approvals']         = 'sales/C_SalesOrder/admin_sc_get_pending_approvals';

// Pembatalan Sisa Barang (Partial)
$route['sales_order/get_partial_items/(:any)']             = 'sales/C_SalesOrder/get_partial_items/$1';
$route['sales_order/request_cancel_partial']               = 'sales/C_SalesOrder/request_cancel_partial';
$route['sales_order/admin_sc_get_pending_cancel_requests'] = 'sales/C_SalesOrder/admin_sc_get_pending_cancel_requests';
$route['sales_order/admin_sc_approve_cancel_partial']      = 'sales/C_SalesOrder/admin_sc_approve_cancel_partial';
$route['sales_order/admin_sc_reject_cancel_partial']       = 'sales/C_SalesOrder/admin_sc_reject_cancel_partial';

// Pembatalan Sales Order (Cancel SO dengan Approval Atasan)
$route['sales_order/get_pending_cancel_so_requests']        = 'sales/C_SalesOrder/get_pending_cancel_so_requests';
$route['sales_order/request_cancel_so']                     = 'sales/C_SalesOrder/request_cancel_so';
$route['sales_order/approve_cancel_so']                     = 'sales/C_SalesOrder/approve_cancel_so';
$route['sales_order/reject_cancel_so']                      = 'sales/C_SalesOrder/reject_cancel_so';
$route['sales_order/approve_return_to_sales']               = 'sales/C_SalesOrder/approve_return_to_sales';
$route['sales_order/reject_return_to_sales']                = 'sales/C_SalesOrder/reject_return_to_sales';

// dashboard_penilaian
$route['dashboard_penilaian']                       = 'hrd/C_Hrd/dashboard_penilaian';

// Mobile ERP modern UI
$route['mobile-erp']                                = 'hrd/C_Hrd/mobile_erp_dashboard';
$route['mobile-erp/list']                           = 'hrd/C_Hrd/mobile_erp_list';
$route['mobile-erp/detail/(:num)']                  = 'hrd/C_Hrd/mobile_erp_detail/$1';
$route['mobile-erp/profile']                        = 'hrd/C_Hrd/mobile_erp_profile';

// Penilaian Lingkungan Kantor
$route['penilaian_lingkungan']                     = 'hrd/C_Hrd/penilaian_lingkungan';
$route['hrd/penilaian_lingkungan/admin']           = 'hrd/C_Hrd/penilaian_lingkungan_admin';
$route['hrd/penilaian_lingkungan/monitoring']      = 'hrd/C_Hrd/penilaian_lingkungan_monitoring';
$route['hrd/penilaian_lingkungan/submit']          = 'hrd/C_Hrd/submit_environment_issue';
$route['hrd/penilaian_lingkungan/list']            = 'hrd/C_Hrd/get_environment_issue_list';
$route['hrd/penilaian_lingkungan/detail/(:num)']   = 'hrd/C_Hrd/get_environment_issue_detail/$1';
$route['hrd/penilaian_lingkungan/update']          = 'hrd/C_Hrd/update_environment_issue';
$route['hrd/penilaian_lingkungan/stats']           = 'hrd/C_Hrd/get_environment_issue_stats';
$route['hrd/penilaian_lingkungan/breakdown']       = 'hrd/C_Hrd/get_environment_issue_breakdown';
$route['hrd/penilaian_lingkungan/locations']       = 'hrd/C_Hrd/get_hrd_locations';
$route['hrd/penilaian_lingkungan/locations/save']  = 'hrd/C_Hrd/save_hrd_location';
$route['hrd/penilaian_lingkungan/locations/delete'] = 'hrd/C_Hrd/delete_hrd_location';
$route['hrd/penilaian_lingkungan/ratings']         = 'hrd/C_Hrd/get_hrd_ratings';
$route['hrd/penilaian_lingkungan/ratings/save']    = 'hrd/C_Hrd/save_hrd_rating';
$route['hrd/penilaian_lingkungan/ratings/delete']  = 'hrd/C_Hrd/delete_hrd_rating';

// Faktur Penjualan (Telah dialihkan ke Modul Transaksi)
$route['faktur_penjualan']                         = 'admin/C_Transaksi/index';
$route['faktur_penjualan/activity_log']            = 'admin/C_Transaksi/index';
$route['faktur_penjualan/edit_qty/(:any)']         = 'admin/C_Transaksi/index';
$route['faktur_penjualan/update_qty/(:any)']       = 'admin/C_Transaksi/index';

// =========================================================================
// MODUL PAKET BUNDLING (PURCHASING & LOGISTIK)
// =========================================================================

// Purchasing - Request Paket Bundling
$route['purchasing/bundling/request']                       = 'purchasing/C_BundlingRequest/index';
$route['purchasing/bundling/request/create']                = 'purchasing/C_BundlingRequest/create';
$route['purchasing/bundling/request/save']                  = 'purchasing/C_BundlingRequest/save';
$route['purchasing/bundling/request/detail/(:num)']         = 'purchasing/C_BundlingRequest/detail/$1';
$route['purchasing/bundling/request/cancel/(:num)']         = 'purchasing/C_BundlingRequest/cancel/$1';
$route['purchasing/bundling/request/delete/(:num)']         = 'purchasing/C_BundlingRequest/delete/$1';
$route['purchasing/bundling/request/update_packaging_cost'] = 'purchasing/C_BundlingRequest/update_packaging_cost';

// Purchasing - Master Formula Paket Bundling
$route['purchasing/bundling/formula']               = 'purchasing/C_BundlingRequest/formula';
$route['purchasing/bundling/formula/save']          = 'purchasing/C_BundlingRequest/formula_save';
$route['purchasing/bundling/formula/detail_ajax']   = 'purchasing/C_BundlingRequest/ajax_get_formula_detail';
$route['purchasing/bundling/ajax_search_barang']    = 'purchasing/C_BundlingRequest/ajax_search_barang';
$route['purchasing/bundling/ajax_item_hpp']          = 'purchasing/C_BundlingRequest/ajax_item_hpp';

// Logistik - Monitoring, Mutasi Bahan & Realisasi Pembuatan (Assembly)
$route['logistik/bundling']                         = 'logistik/C_BundlingLogistik/index';
$route['logistik/bundling/detail/(:num)']           = 'logistik/C_BundlingLogistik/detail/$1';
$route['logistik/bundling/mutasi_bahan/(:num)']     = 'logistik/C_BundlingLogistik/mutasi_bahan/$1';
$route['logistik/bundling/execute_mutasi']          = 'logistik/C_BundlingLogistik/execute_mutasi';
$route['logistik/bundling/assembly/(:num)']         = 'logistik/C_BundlingLogistik/form_assembly/$1';
$route['logistik/bundling/save_assembly']           = 'logistik/C_BundlingLogistik/save_assembly';

// Logistik - Riwayat & Bukti Transaksi
$route['logistik/bundling/history']                 = 'logistik/C_BundlingLogistik/history';
$route['logistik/bundling/assembly_detail/(:num)']  = 'logistik/C_BundlingLogistik/detail_assembly/$1';


// =========================================================================
// MODUL BARANG KONSINYASI (PURCHASING) — Penyelesaian Tagihan (Settlement)
// =========================================================================
$route['purchasing/konsinyasi']                              = 'purchasing/C_Konsinyasi/index';
$route['purchasing/konsinyasi/ajax_detail']                  = 'purchasing/C_Konsinyasi/ajax_detail';
$route['purchasing/konsinyasi/ajax_post_settlement']         = 'purchasing/C_Konsinyasi/ajax_post_settlement';
$route['purchasing/konsinyasi/ajax_sync']                    = 'purchasing/C_Konsinyasi/ajax_sync';
$route['purchasing/konsinyasi/ajax_view_journal']            = 'purchasing/C_Konsinyasi/ajax_view_journal';
$route['purchasing/konsinyasi/export-barang-laku']            = 'purchasing/C_Konsinyasi/export_barang_laku';
$route['purchasing/konsinyasi/export-riwayat-lunas']          = 'purchasing/C_Konsinyasi/export_riwayat_lunas';
$route['purchasing/konsinyasi/(:any)']                       = 'purchasing/C_Konsinyasi/$1';

// Backward-compat: URL lama tetap berfungsi
$route['purchasing/konsinyasi_settlement']                   = 'purchasing/C_Konsinyasi/index';
$route['purchasing/konsinyasi_settlement/detail']            = 'purchasing/C_Konsinyasi/ajax_detail';
$route['purchasing/konsinyasi_settlement/post']              = 'purchasing/C_Konsinyasi/ajax_post_settlement';
$route['purchasing/konsinyasi_settlement/sync']              = 'purchasing/C_Konsinyasi/ajax_sync';
$route['purchasing/konsinyasi_settlement/journal']           = 'purchasing/C_Konsinyasi/ajax_view_journal';

// =========================================================================
// ADMIN — Monitoring Log Perangkat & Akses Pengguna (Hostinger & Local)
// =========================================================================
$route['admin/access_log']                                   = 'admin/C_Access_log/index';
$route['admin/access_log/purge']                             = 'admin/C_Access_log/purge';
$route['admin/access_log/update_location']                   = 'admin/C_Access_log/update_location';




$route['po-sync/adopt-legacy'] = 'api/C_PoSync/adopt_legacy';

$route['po-sync/verify-live'] = 'api/C_PoSync/verify_live';
