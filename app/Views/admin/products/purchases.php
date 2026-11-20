<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Penerimaan Produk (Restock & Batch FEFO)</h5>
        <p class="text-muted small mb-0">Catat pembelian produk dari supplier lalu konfirmasi untuk mengaktifkan batch FEFO dan menambah stok.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addPurchaseModal">
        <i class="bi bi-plus-circle me-1"></i> Catat Penerimaan Baru
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($purchases)): ?>
            <div class="text-center py-5 text-muted small">Belum ada riwayat penerimaan produk.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">No. Batch / Invoice</th>
                            <th>Produk & Supplier</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Harga Beli / Unit</th>
                            <th class="text-center">Kedaluwarsa</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchases as $row): ?>
                        <?php $isConfirmed = $row['status'] === 'confirmed'; ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($row['batch_number']) ?></div>
                                <small class="text-muted"><?= esc($row['invoice_number'] ?: '-') ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= esc($row['product_name'] ?? 'Produk Dihapus') ?></div>
                                <small class="text-muted"><?= esc($row['supplier_name'] ?: 'Supplier Umum') ?></small>
                            </td>
                            <td class="text-center fw-bold"><?= (int) $row['qty_received'] ?> pcs</td>
                            <td class="text-end small">Rp <?= number_format((float) $row['purchase_price'], 0, ',', '.') ?></td>
                            <td class="text-center small"><?= $row['expired_date'] ? esc(date('d M Y', strtotime($row['expired_date']))) : '-' ?></td>
                            <td class="text-center">
                                <span class="badge <?= $isConfirmed ? 'bg-success bg-opacity-10 text-success' : 'bg-warning text-dark' ?>">
                                    <?= $isConfirmed ? 'Dikonfirmasi' : 'Pending' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <?php if (! $isConfirmed): ?>
                                    <form action="<?= base_url('admin/products/receiving/confirm/' . (int) $row['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Konfirmasi penerimaan ini? Batch FEFO akan dibuat dan stok produk bertambah.')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-gold">
                                            <i class="bi bi-check-lg me-1"></i> Konfirmasi
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small"><i class="bi bi-check2-all text-success"></i> Masuk Stok</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL TAMBAH PENERIMAAN -->
<div class="modal fade" id="addPurchaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Catat Penerimaan Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/products/receiving/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Produk *</label>
                        <select name="product_id" class="form-select" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= (int) $p['id'] ?>"><?= esc($p['product_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Pilih Supplier</label>
                            <select name="supplier_id" class="form-select">
                                <option value="">-- Ketik Manual / Umum --</option>
                                <?php foreach ($suppliers ?? [] as $sup): ?>
                                    <option value="<?= (int) $sup['id'] ?>"><?= esc($sup['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Atau Nama Supplier Manual</label>
                            <input type="text" name="supplier_name" class="form-control" placeholder="Opsional">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">No. Faktur / Invoice</label>
                        <input type="text" name="invoice_number" class="form-control" placeholder="Opsional">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Jumlah *</label>
                            <input type="number" name="qty_received" class="form-control" min="1" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Harga Beli/Unit *</label>
                            <input type="number" name="purchase_price" class="form-control" min="0" step="100" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Expired Date</label>
                            <input type="date" name="expired_date" class="form-control">
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Penerimaan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
