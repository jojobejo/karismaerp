-- Indeks untuk mempercepat filter kode barang dan gudang pada agregasi ledger stok.
ALTER TABLE `tberp_stock_ledger`
  ADD KEY `idx_stock_ledger_barang_gudang` (`kd_barang`, `gudang_id`);
