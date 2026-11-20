<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Master Supplier / Pemasok</h5>
        <p class="text-muted small mb-0">Kelola data pemasok produk retail & perlengkapan barbershop yang terhubung langsung ke form Penerimaan (Restock).</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
        <i class="bi bi-building-add me-1"></i> Tambah Supplier
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($suppliers)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data supplier.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nama Supplier</th>
                            <th>Kontak & Alamat</th>
                            <th class="text-center">Restock</th>
                            <th class="text-end">Total Pembelian</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suppliers as $s): ?>
                        <?php $active = (int) $s['is_active'] === 1; ?>
                        <tr class="<?= $active ? '' : 'table-light text-muted' ?>">
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($s['name']) ?></div>
                                <small class="text-muted"><?= esc($s['supplier_code']) ?><?= ! empty($s['contact_person']) ? ' · CP: ' . esc($s['contact_person']) : '' ?></small>
                            </td>
                            <td class="small text-muted">
                                <div><?= esc($s['phone'] ?: '-') ?><?= ! empty($s['email']) ? ' · ' . esc($s['email']) : '' ?></div>
                                <?php if (! empty($s['address'])): ?>
                                    <small><?= esc($s['address']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small fw-semibold"><?= (int) ($s['purchase_count'] ?? 0) ?>x</td>
                            <td class="text-end small fw-bold">Rp <?= number_format((float) ($s['total_purchased'] ?? 0), 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $active ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-25 text-secondary' ?>">
                                    <?= $active ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-sup"
                                    data-id="<?= (int) $s['id'] ?>"
                                    data-name="<?= esc($s['name']) ?>"
                                    data-cp="<?= esc($s['contact_person'] ?? '') ?>"
                                    data-phone="<?= esc($s['phone'] ?? '') ?>"
                                    data-email="<?= esc($s['email'] ?? '') ?>"
                                    data-addr="<?= esc($s['address'] ?? '') ?>"
                                    data-notes="<?= esc($s['notes'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="<?= base_url('admin/suppliers/delete/' . (int) $s['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $active ? 'Nonaktifkan supplier ini?' : 'Aktifkan kembali supplier ini?' ?>')">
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

<!-- MODAL TAMBAH SUPPLIER -->
<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Supplier Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/suppliers/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Supplier / Perusahaan *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">No. Telepon / WA</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan</label>
                        <input type="text" name="notes" class="form-control">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT SUPPLIER -->
<div class="modal fade" id="editSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editSupForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Supplier *</label>
                        <input type="text" name="name" id="edSupName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Contact Person</label>
                            <input type="text" name="contact_person" id="edSupCp" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">No. Telepon / WA</label>
                            <input type="text" name="phone" id="edSupPhone" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="edSupEmail" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <textarea name="address" id="edSupAddr" class="form-control" rows="2"></textarea>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan</label>
                        <input type="text" name="notes" id="edSupNotes" class="form-control">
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
    document.querySelectorAll('.btn-edit-sup').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editSupForm').action = '<?= base_url('admin/suppliers/update') ?>/' + this.dataset.id;
            document.getElementById('edSupName').value = this.dataset.name;
            document.getElementById('edSupCp').value = this.dataset.cp;
            document.getElementById('edSupPhone').value = this.dataset.phone;
            document.getElementById('edSupEmail').value = this.dataset.email;
            document.getElementById('edSupAddr').value = this.dataset.addr;
            document.getElementById('edSupNotes').value = this.dataset.notes;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editSupplierModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
