<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Manajemen Produk Rusak / Kedaluwarsa (Waste)</h5>
        <p class="text-muted small mb-0">Catat barang rusak, pecah, atau kedaluwarsa agar stok batch FEFO dan laporan kerugian tetap akurat.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addWasteModal">
        <i class="bi bi-plus-circle me-1"></i> Catat Waste Produk
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($wastes)): ?>
            <div class="text-center py-5 text-muted small">Belum ada catatan produk waste.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode & Tanggal</th>
                            <th>Produk & Batch</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Est. Kerugian</th>
                            <th>Alasan & Catatan</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wastes as $w): ?>
                        <?php $loss = (int) $w['qty_waste'] * (float) ($w['unit_cost'] ?? 0); ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($w['waste_code']) ?></div>
                                <small class="text-muted"><?= esc(date('d M Y', strtotime($w['waste_date']))) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= esc($w['product_name'] ?? '-') ?></div>
                                <small class="text-muted">Batch: <?= esc($w['batch_number'] ?? '-') ?></small>
                            </td>
                            <td class="text-center"><span class="badge bg-danger bg-opacity-10 text-danger fw-bold">-<?= (int) $w['qty_waste'] ?> pcs</span></td>
                            <td class="text-end small fw-semibold text-danger">Rp <?= number_format($loss, 0, ',', '.') ?></td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($w['reason']) ?></div>
                                <?php if (! empty($w['notes'])): ?>
                                    <small class="text-muted"><?= esc($w['notes']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-waste"
                                    data-id="<?= (int) $w['id'] ?>"
                                    data-batch-id="<?= (int) $w['batch_id'] ?>"
                                    data-qty="<?= (int) $w['qty_waste'] ?>"
                                    data-reason="<?= esc($w['reason']) ?>"
                                    data-notes="<?= esc($w['notes'] ?? '') ?>"
                                    data-date="<?= esc($w['waste_date']) ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="<?= base_url('admin/products/waste/delete/' . (int) $w['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus catatan waste ini? Stok akan dikembalikan ke batch terkait.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL TAMBAH WASTE -->
<div class="modal fade" id="addWasteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Catat Waste Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/products/waste/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Batch Produk *</label>
                        <select name="batch_id" id="addWasteBatch" class="form-select" required>
                            <option value="">-- Pilih Batch Aktif --</option>
                            <?php foreach ($batches as $b): ?>
                                <option value="<?= (int) $b['batch_id'] ?>" data-max="<?= (int) $b['qty_remaining'] ?>">
                                    <?= esc($b['product_name']) ?> — <?= esc($b['batch_number']) ?> (Sisa: <?= (int) $b['qty_remaining'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jumlah Waste *</label>
                            <input type="number" name="qty_waste" id="addWasteQty" class="form-control" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal *</label>
                            <input type="date" name="waste_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan *</label>
                        <select name="reason" class="form-select" required>
                            <option value="Kedaluwarsa (Expired)">Kedaluwarsa (Expired)</option>
                            <option value="Kemasan Rusak / Pecah">Kemasan Rusak / Pecah</option>
                            <option value="Hilang / Selisih">Hilang / Selisih</option>
                            <option value="Dipakai Internal (Tester)">Dipakai Internal (Tester)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan Tambahan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Waste</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT WASTE -->
<div class="modal fade" id="editWasteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Catatan Waste</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editWasteForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Batch Produk *</label>
                        <select name="batch_id" id="editWasteBatch" class="form-select" required>
                            <?php foreach ($allBatches as $b): ?>
                                <option value="<?= (int) $b['batch_id'] ?>">
                                    <?= esc($b['product_name']) ?> — <?= esc($b['batch_number']) ?> (Sisa: <?= (int) $b['qty_remaining'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jumlah Waste *</label>
                            <input type="number" name="qty_waste" id="editWasteQty" class="form-control" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal *</label>
                            <input type="date" name="waste_date" id="editWasteDate" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan *</label>
                        <input type="text" name="reason" id="editWasteReason" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="notes" id="editWasteNotes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.getElementById('addWasteBatch').addEventListener('change', function () {
        const max = this.options[this.selectedIndex]?.dataset.max;
        const qtyInput = document.getElementById('addWasteQty');
        if (max) {
            qtyInput.max = max;
        } else {
            qtyInput.removeAttribute('max');
        }
    });

    document.querySelectorAll('.btn-edit-waste').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editWasteForm').action = '<?= base_url('admin/products/waste/update') ?>/' + this.dataset.id;
            document.getElementById('editWasteBatch').value = this.dataset.batchId;
            document.getElementById('editWasteQty').value = this.dataset.qty;
            document.getElementById('editWasteDate').value = this.dataset.date;
            document.getElementById('editWasteReason').value = this.dataset.reason;
            document.getElementById('editWasteNotes').value = this.dataset.notes;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editWasteModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
