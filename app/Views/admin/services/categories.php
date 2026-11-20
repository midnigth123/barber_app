<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Kategori Layanan</h5>
        <p class="text-muted small mb-0">Kelompokkan layanan cukur, grooming, dan pewarnaan agar cepat dicari di Kasir (POS).</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($categories)): ?>
            <div class="text-center py-5 text-muted small">Belum ada kategori layanan.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Jumlah Layanan</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="ps-4 fw-semibold"><?= esc($cat['category_name']) ?></td>
                            <td class="text-muted small"><?= esc($cat['description'] ?: '-') ?></td>
                            <td class="text-center">
                                <span class="badge bg-dark text-warning rounded-pill px-3"><?= (int) ($cat['service_count'] ?? 0) ?> layanan</span>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button"
                                    class="btn btn-sm btn-outline-dark btn-edit-cat"
                                    data-id="<?= (int) $cat['id'] ?>"
                                    data-name="<?= esc($cat['category_name']) ?>"
                                    data-desc="<?= esc($cat['description'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <form action="<?= base_url('admin/services/categories/delete/' . (int) $cat['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini? Layanan di dalamnya akan tetap aman tanpa kategori.')">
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

<!-- MODAL TAMBAH KATEGORI -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Kategori Layanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/services/categories/create') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori *</label>
                        <input type="text" name="category_name" class="form-control" placeholder="Contoh: Haircut, Shaving, Coloring" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT KATEGORI -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Kategori Layanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editCatForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Kategori *</label>
                        <input type="text" name="category_name" id="editCatName" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea name="description" id="editCatDesc" class="form-control" rows="2"></textarea>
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
    document.querySelectorAll('.btn-edit-cat').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editCatForm').action = '<?= base_url('admin/services/categories/update') ?>/' + this.dataset.id;
            document.getElementById('editCatName').value = this.dataset.name;
            document.getElementById('editCatDesc').value = this.dataset.desc;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editCategoryModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
