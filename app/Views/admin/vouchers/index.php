<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Voucher & Promo Diskon POS</h5>
        <p class="text-muted small mb-0">Buat kode promo diskon persen atau nominal dengan batas minimal belanja, kuota, dan masa berlaku otomatis di Kasir (POS).</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addVoucherModal">
        <i class="bi bi-ticket-perforated-fill me-1"></i> Tambah Voucher
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($vouchers)): ?>
            <div class="text-center py-5 text-muted small">Belum ada voucher promo yang dibuat.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode & Nama Promo</th>
                            <th>Nilai Diskon</th>
                            <th class="text-end">Min. Belanja</th>
                            <th class="text-center">Kuota Terpakai</th>
                            <th>Masa Berlaku</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vouchers as $v): ?>
                        <?php $active = (int) $v['is_active'] === 1; ?>
                        <tr class="<?= $active ? '' : 'table-light text-muted' ?>">
                            <td class="ps-4">
                                <span class="badge bg-dark text-warning mb-1"><?= esc($v['code']) ?></span>
                                <div class="fw-semibold small"><?= esc($v['name']) ?></div>
                            </td>
                            <td class="fw-bold text-success small">
                                <?php if ($v['discount_type'] === 'percent'): ?>
                                    <?= (float) $v['discount_value'] ?>%
                                    <?php if ($v['max_discount'] !== null && (float) $v['max_discount'] > 0): ?>
                                        <div class="text-muted fw-normal" style="font-size:0.72rem;">Maks. Rp <?= number_format((float) $v['max_discount'], 0, ',', '.') ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    Rp <?= number_format((float) $v['discount_value'], 0, ',', '.') ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-end small">Rp <?= number_format((float) $v['min_purchase'], 0, ',', '.') ?></td>
                            <td class="text-center small fw-semibold">
                                <?= (int) $v['used_count'] ?> / <?= $v['usage_limit'] !== null ? (int) $v['usage_limit'] : '&infin;' ?>
                            </td>
                            <td class="small text-muted">
                                <?= $v['valid_from'] ? esc($v['valid_from']) : 'Sekarang' ?> s/d <?= $v['valid_until'] ? esc($v['valid_until']) : 'Selamanya' ?>
                            </td>
                            <td class="text-center">
                                <?php
                                    $today     = date('Y-m-d');
                                    $isExpired = ! empty($v['valid_until']) && $today > $v['valid_until'];
                                    $isFull    = $v['usage_limit'] !== null && (int) $v['used_count'] >= (int) $v['usage_limit'];
                                ?>
                                <?php if (! $active): ?>
                                    <span class="badge bg-secondary bg-opacity-25 text-secondary">Nonaktif</span>
                                <?php elseif ($isExpired): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Kedaluwarsa</span>
                                <?php elseif ($isFull): ?>
                                    <span class="badge bg-warning text-dark">Kuota Habis</span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-voucher"
                                    data-id="<?= (int) $v['id'] ?>"
                                    data-code="<?= esc($v['code']) ?>"
                                    data-name="<?= esc($v['name']) ?>"
                                    data-type="<?= esc($v['discount_type']) ?>"
                                    data-value="<?= (float) $v['discount_value'] ?>"
                                    data-min="<?= (float) $v['min_purchase'] ?>"
                                    data-max="<?= $v['max_discount'] !== null ? (float) $v['max_discount'] : '' ?>"
                                    data-limit="<?= $v['usage_limit'] !== null ? (int) $v['usage_limit'] : '' ?>"
                                    data-from="<?= esc($v['valid_from'] ?? '') ?>"
                                    data-until="<?= esc($v['valid_until'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="<?= base_url('admin/vouchers/delete/' . (int) $v['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $active ? 'Nonaktifkan voucher ini?' : 'Aktifkan kembali voucher ini?' ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $active ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                        <i class="bi <?= $active ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                    </button>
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

<!-- MODAL TAMBAH VOUCHER -->
<div class="modal fade" id="addVoucherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Buat Voucher Promo Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/vouchers/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Kode Voucher *</label>
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="HEMAT10" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Nama Promo *</label>
                            <input type="text" name="name" class="form-control" placeholder="Diskon Akhir Pekan" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tipe Diskon *</label>
                            <select name="discount_type" class="form-select" required>
                                <option value="percent">Persentase (%)</option>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Nilai Diskon *</label>
                            <input type="number" name="discount_value" class="form-control" min="1" step="0.5" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Min. Belanja</label>
                            <input type="number" name="min_purchase" class="form-control" min="0" value="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Maks. Potongan</label>
                            <input type="number" name="max_discount" class="form-control" min="0" placeholder="Opsional">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Batas Kuota</label>
                            <input type="number" name="usage_limit" class="form-control" min="1" placeholder="Unlimited">
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Berlaku Dari</label>
                            <input type="date" name="valid_from" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Berlaku Sampai</label>
                            <input type="date" name="valid_until" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Voucher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT VOUCHER -->
<div class="modal fade" id="editVoucherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Voucher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editVoucherForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Kode Voucher *</label>
                            <input type="text" name="code" id="edVCode" class="form-control text-uppercase" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Nama Promo *</label>
                            <input type="text" name="name" id="edVName" class="form-control" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tipe Diskon *</label>
                            <select name="discount_type" id="edVType" class="form-select" required>
                                <option value="percent">Persentase (%)</option>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Nilai Diskon *</label>
                            <input type="number" name="discount_value" id="edVVal" class="form-control" min="1" step="0.5" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Min. Belanja</label>
                            <input type="number" name="min_purchase" id="edVMin" class="form-control" min="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Maks. Potongan</label>
                            <input type="number" name="max_discount" id="edVMax" class="form-control" min="0">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Batas Kuota</label>
                            <input type="number" name="usage_limit" id="edVLimit" class="form-control" min="1">
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Berlaku Dari</label>
                            <input type="date" name="valid_from" id="edVFrom" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Berlaku Sampai</label>
                            <input type="date" name="valid_until" id="edVUntil" class="form-control">
                        </div>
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
    document.querySelectorAll('.btn-edit-voucher').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editVoucherForm').action = '<?= base_url('admin/vouchers/update') ?>/' + this.dataset.id;
            document.getElementById('edVCode').value = this.dataset.code;
            document.getElementById('edVName').value = this.dataset.name;
            document.getElementById('edVType').value = this.dataset.type;
            document.getElementById('edVVal').value = this.dataset.value;
            document.getElementById('edVMin').value = this.dataset.min;
            document.getElementById('edVMax').value = this.dataset.max;
            document.getElementById('edVLimit').value = this.dataset.limit;
            document.getElementById('edVFrom').value = this.dataset.from;
            document.getElementById('edVUntil').value = this.dataset.until;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editVoucherModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
