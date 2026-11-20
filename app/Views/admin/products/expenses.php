<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Pengeluaran Operasional Barbershop</h5>
        <p class="text-muted small mb-0">Catat biaya listrik, air, sewa tempat, perlengkapan cukur, dan biaya operasional barbershop lainnya.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Pengeluaran
    </button>
</div>

<!-- Filter & Total Summary -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body py-3">
                <form method="get" action="<?= base_url('admin/products/expenses') ?>" class="row g-2 align-items-end">
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date ?? '') ?>">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date ?? '') ?>">
                    </div>
                    <div class="col-12 col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-dark btn-sm flex-fill">Filter</button>
                        <a href="<?= base_url('admin/products/expenses') ?>" class="btn btn-light btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 bg-dark text-white h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-white-50">Total Pengeluaran</div>
                    <h4 class="fw-bold mb-0 text-warning">Rp <?= number_format((float) ($totalExpense ?? 0), 0, ',', '.') ?></h4>
                </div>
                <i class="bi bi-wallet2 fs-2 text-warning opacity-75"></i>
            </div>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($expenses)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data pengeluaran operasional.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Judul Pengeluaran</th>
                            <th>Kategori</th>
                            <th class="text-end">Nominal</th>
                            <th>Keterangan</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $e): ?>
                        <tr>
                            <td class="ps-4 small"><?= esc(date('d M Y', strtotime($e['expense_date']))) ?></td>
                            <td class="fw-semibold small"><?= esc($e['title']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($e['category']) ?></span></td>
                            <td class="text-end fw-bold text-danger">Rp <?= number_format((float) $e['amount'], 0, ',', '.') ?></td>
                            <td class="small text-muted fst-italic"><?= esc($e['description'] ?: '-') ?></td>
                            <td class="text-end pe-4">
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-expense"
                                    data-id="<?= (int) $e['id'] ?>"
                                    data-date="<?= esc($e['expense_date']) ?>"
                                    data-title="<?= esc($e['title']) ?>"
                                    data-category="<?= esc($e['category']) ?>"
                                    data-amount="<?= round((float) $e['amount'], 2) ?>"
                                    data-desc="<?= esc($e['description'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="<?= base_url('admin/products/expenses/delete/' . (int) $e['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus data pengeluaran ini?')">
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

<!-- MODAL TAMBAH PENGELUARAN -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Pengeluaran Operasional</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/products/expenses/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal *</label>
                            <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kategori *</label>
                            <select name="category" class="form-select" required>
                                <option value="Operasional">Operasional</option>
                                <option value="Listrik & Air">Listrik & Air</option>
                                <option value="Perlengkapan Cukur">Perlengkapan Cukur</option>
                                <option value="Sewa Tempat">Sewa Tempat</option>
                                <option value="Marketing">Marketing / Promo</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Judul Pengeluaran *</label>
                        <input type="text" name="title" class="form-control" placeholder="Contoh: Beli Silet & Handuk" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal (Rp) *</label>
                        <input type="number" name="amount" class="form-control" min="1" step="100" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Keterangan</label>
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

<!-- MODAL EDIT PENGELUARAN -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Pengeluaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editExpenseForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal *</label>
                            <input type="date" name="expense_date" id="editExpDate" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kategori *</label>
                            <input type="text" name="category" id="editExpCategory" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Judul Pengeluaran *</label>
                        <input type="text" name="title" id="editExpTitle" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal (Rp) *</label>
                        <input type="number" name="amount" id="editExpAmount" class="form-control" min="1" step="100" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <textarea name="description" id="editExpDesc" class="form-control" rows="2"></textarea>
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
    document.querySelectorAll('.btn-edit-expense').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editExpenseForm').action = '<?= base_url('admin/products/expenses/update') ?>/' + this.dataset.id;
            document.getElementById('editExpDate').value = this.dataset.date;
            document.getElementById('editExpCategory').value = this.dataset.category;
            document.getElementById('editExpTitle').value = this.dataset.title;
            document.getElementById('editExpAmount').value = this.dataset.amount;
            document.getElementById('editExpDesc').value = this.dataset.desc;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editExpenseModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
