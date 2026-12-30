<div class="modal fade" id="modalReceiptLot" tabindex="-1" role="dialog" aria-labelledby="receiptLotTitle" aria-hidden="true" style="z-index:1070;">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="receiptLotTitle">Pilih Lot Penerimaan Barang</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="font-weight-bold" id="receiptLotItem"></p>
                <div class="row">
                    <div class="form-group col-md-6">
                        <label for="receiptLotWarehouse">Gudang sumber lot</label>
                        <select class="form-control" id="receiptLotWarehouse">
                            <option value="">Semua gudang</option>
                            <?php foreach (($list_gudang ?? []) as $warehouse) : ?>
                                <option value="<?= htmlspecialchars($warehouse['id_gudang'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($warehouse['nama_gudang'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="receiptLotSearch">Cari lot / expired date</label>
                        <input type="search" class="form-control" id="receiptLotSearch" placeholder="Ketik nomor lot atau tanggal">
                    </div>
                </div>
                <small class="d-block text-muted mb-2">Daftar dari ledger dan stok gudang, satu pilihan per pasangan lot dan expired date. Riwayat lot dengan stok habis tetap dapat dipakai untuk penerimaan baru.</small>
                <div id="receiptLotError" class="alert alert-danger" role="alert" style="display:none;"></div>
                <div class="table-responsive" style="max-height:320px; overflow:auto;">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-light"><tr><th>No Lot</th><th>Expired Date</th><th>Gudang</th><th>Sumber</th><th>Aksi</th></tr></thead>
                        <tbody id="receiptLotRows"></tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-outline-success" id="receiptLotAdd"><i class="fas fa-plus mr-1"></i>Tambah Data Lot Baru</button>
                <form id="receiptLotNewForm" class="border rounded p-3 mt-3" style="display:none;">
                    <div class="form-group">
                        <label for="receiptLotNewNumber">No Lot Baru</label>
                        <input type="text" class="form-control" id="receiptLotNewNumber" maxlength="50" required>
                    </div>
                    <div class="form-group">
                        <label for="receiptLotNewExpiry">Expired Date</label>
                        <input type="date" class="form-control" id="receiptLotNewExpiry" min="1000-01-01" max="9999-12-31" required>
                    </div>
                    <small class="text-muted d-block mb-2">Lot baru disimpan bersama draft. Stok dan ledger diperbarui saat penerimaan difinalisasi.</small>
                    <button type="submit" class="btn btn-success">Gunakan Lot Baru</button>
                </form>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>
