<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Daftar Layanan Cukur & Grooming</h5>
        <p class="text-muted small mb-0">Atur harga layanan, kategori, dan persentase komisi kapster yang otomatis dipakai di Kasir (POS).</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addServiceModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Layanan
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($services)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data layanan.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nama Layanan</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Komisi Kapster</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                        <?php $active = (int) $s['is_active'] === 1; ?>
                        <tr class="<?= $active ? '' : 'table-light text-muted' ?>">
                            <td class="ps-4 fw-semibold"><?= esc($s['service_name']) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= esc($s['category_name'] ?? 'Tanpa Kategori') ?></span>
                            </td>
                            <td class="text-end fw-bold">Rp <?= number_format((float) $s['price'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge bg-warning bg-opacity-25 text-dark"><?= (float) ($s['commission_rate'] ?? 30) ?>%</span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $active ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-25 text-secondary' ?>">
                                    <?= $active ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button"
                                    class="btn btn-sm btn-outline-dark btn-edit-service"
                                    data-id="<?= (int) $s['id'] ?>"
                                    data-name="<?= esc($s['service_name']) ?>"
                                    data-category="<?= (int) ($s['category_id'] ?? 0) ?>"
                                    data-price="<?= (float) $s['price'] ?>"
                                    data-commission="<?= (float) ($s['commission_rate'] ?? 30) ?>"
                                    data-active="<?= $active ? 1 : 0 ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <form action="<?= base_url('admin/services/delete/' . (int) $s['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $active ? 'Nonaktifkan layanan ini?' : 'Aktifkan kembali layanan ini?' ?>')">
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

<!-- MODAL TAMBAH LAYANAN -->
<div class="modal fade" id="addServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Layanan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/services/create') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Layanan *</label>
                        <input type="text" name="service_name" class="form-control" placeholder="Contoh: Regular Haircut" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Tanpa Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= esc($cat['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Harga (Rp) *</label>
                            <input type="number" name="price" class="form-control" min="0" step="500" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Komisi Kapster (%)</label>
                            <input type="number" name="commission_rate" class="form-control" min="0" max="100" step="0.5" value="30">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Layanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT LAYANAN -->
<div class="modal fade" id="editServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Layanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editServiceForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Layanan *</label>
                        <input type="text" name="service_name" id="editSrvName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category_id" id="editSrvCategory" class="form-select">
                            <option value="">-- Tanpa Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= esc($cat['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Harga (Rp) *</label>
                            <input type="number" name="price" id="editSrvPrice" class="form-control" min="0" step="500" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Komisi (%)</label>
                            <input type="number" name="commission_rate" id="editSrvCommission" class="form-control" min="0" max="100" step="0.5">
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="is_active" id="editSrvActive" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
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
    document.querySelectorAll('.btn-edit-service').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editServiceForm').action = '<?= base_url('admin/services/update') ?>/' + this.dataset.id;
            document.getElementById('editSrvName').value = this.dataset.name;
            document.getElementById('editSrvCategory').value = this.dataset.category === '0' ? '' : this.dataset.category;
            document.getElementById('editSrvPrice').value = this.dataset.price;
            document.getElementById('editSrvCommission').value = this.dataset.commission;
            document.getElementById('editSrvActive').value = this.dataset.active;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editServiceModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
