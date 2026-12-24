    <!-- MODAL FILTER DATA -->
    <div class="modal fade zahir-modal" id="modalFilter" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Filter Data</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formFilterKas">
                    <div class="modal-body">
                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label text-right">Tanggal :</label>
                            <div class="col-sm-4">
                                <input type="date" class="form-control form-control-sm" name="date_from" id="filter-date-from" value="<?= date('Y-m-01') ?>">
                            </div>
                            <div class="col-sm-1 text-center mt-1">
                                <button type="button" class="btn btn-link btn-sm p-0 text-muted js-date-range-copy" data-date-source="#filter-date-from" data-date-target="#filter-date-to" title="Samakan tanggal akhir dengan tanggal mulai" aria-label="Samakan tanggal akhir dengan tanggal mulai"><i class="fas fa-chevron-right"></i></button>
                            </div>
                            <div class="col-sm-4">
                                <input type="date" class="form-control form-control-sm" name="date_to" id="filter-date-to" value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label text-right">Departemen :</label>
                            <div class="col-sm-4">
                                <select class="form-control form-control-sm" id="filter-dept-from" disabled>
                                    <option value="0">0</option>
                                </select>
                            </div>
                            <div class="col-sm-1 text-center mt-1">
                                <i class="fas fa-chevron-right text-muted"></i>
                            </div>
                            <div class="col-sm-4">
                                <select class="form-control form-control-sm" id="filter-dept-to" disabled>
                                    <option value="999999999">999999999</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label text-right">Proyek :</label>
                            <div class="col-sm-4">
                                <input type="text" class="form-control form-control-sm" value="0" disabled>
                            </div>
                            <div class="col-sm-1 text-center mt-1">
                                <i class="fas fa-chevron-right text-muted"></i>
                            </div>
                            <div class="col-sm-4">
                                <input type="text" class="form-control form-control-sm" value="999999999" disabled>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label text-right">Status :</label>
                            <div class="col-sm-9">
                                <select class="form-control form-control-sm" name="status" id="filter-status">
                                    <option value="Semua">Semua</option>
                                    <option value="DRAFT">DRAFT</option>
                                    <option value="POSTED">POSTED</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary" id="btn-submit-filter">OK</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
