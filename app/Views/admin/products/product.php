<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Master Produk & Kontrol Batch (FEFO)</h5>
        <p class="text-muted small mb-0">Kelola master barang retail. Penambahan barang manual mulai dari stok 0 (masuk lewat Penerimaan), atau gunakan <strong>Import CSV</strong> untuk unggah massal.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('admin/products/stock-card') ?>" class="btn btn-outline-secondary btn-sm rounded-3 px-3 py-2">
            <i class="bi bi-card-list me-1"></i> Kartu Stok
        </a>
        <button type="button" class="btn btn-outline-success btn-sm rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#importCsvModal">
            <i class="bi bi-file-earmark-arrow-up me-1"></i> Import CSV
        </button>
        <a href="<?= base_url('admin/products/receiving') ?>" class="btn btn-outline-dark btn-sm rounded-3 px-3 py-2">
            <i class="bi bi-truck me-1"></i> Penerimaan (Restock)
        </a>
        <button type="button" class="btn btn-dark-gold btn-sm rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addProductModal">
            <i class="bi bi-plus-circle me-1"></i> Tambah Produk
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($products)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data produk. Tambahkan secara manual atau gunakan tombol <strong>Import CSV</strong>.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Nama Produk</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-center">Stok Tersedia</th>
                            <th class="text-center">Min. Stok</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <?php
                            $stock    = (int) ($p['stock'] ?? 0);
                            $minStock = (int) ($p['min_stock'] ?? 5);
                            $isActive = (int) ($p['is_active'] ?? 1) === 1;
                        ?>
                        <tr class="<?= $isActive ? '' : 'table-light text-muted' ?>">
                            <td class="ps-4">
                                <div class="fw-semibold"><?= esc($p['product_name']) ?></div>
                                <small class="text-muted"><?= (int) ($p['active_batches'] ?? 0) ?> batch aktif</small>
                            </td>
                            <td class="text-end fw-bold">Rp <?= number_format((float) $p['selling_price'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <?php if ($stock <= 0): ?>
                                    <span class="badge bg-danger">Habis (0)</span>
                                <?php elseif ($stock <= $minStock): ?>
                                    <span class="badge bg-warning text-dark">Menipis (<?= $stock ?>)</span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success fw-bold"><?= $stock ?> pcs</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small text-muted"><?= $minStock ?> pcs</td>
                            <td class="text-center">
                                <span class="badge <?= $isActive ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-25 text-secondary' ?>">
                                    <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= base_url('admin/products/stock-card?product_id=' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Lihat Kartu Stok">
                                    <i class="bi bi-card-list"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-view-batches"
                                    data-id="<?= (int) $p['id'] ?>"
                                    data-name="<?= esc($p['product_name']) ?>" title="Lihat Batch FEFO">
                                    <i class="bi bi-layers"></i> Batch
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-product"
                                    data-id="<?= (int) $p['id'] ?>"
                                    data-name="<?= esc($p['product_name']) ?>"
                                    data-price="<?= (float) $p['selling_price'] ?>"
                                    data-min-stock="<?= $minStock ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <form action="<?= base_url('admin/products/delete/' . (int) $p['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $isActive ? 'Nonaktifkan produk ini?' : 'Aktifkan kembali produk ini?' ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                        <i class="bi <?= $isActive ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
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

<!-- MODAL TAMBAH PRODUK (TANPA INPUT STOK AWAL) -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Master Produk Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/products/create') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        <i class="bi bi-info-circle-fill text-warning me-1"></i>
                        Stok awal otomatis <strong>0</strong>. Penambahan stok barang wajib dilakukan melalui menu <strong>Penerimaan (Restock)</strong> agar batch FEFO &amp; Kartu Stok tercatat akurat.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Produk *</label>
                        <input type="text" name="product_name" class="form-control" placeholder="Contoh: Pomade Waterbased 100g" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Harga Jual (Rp) *</label>
                            <input type="number" name="price" class="form-control" min="0" step="500" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Batas Stok Min.</label>
                            <input type="number" name="min_stock" class="form-control" min="0" value="5">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Master Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL IMPORT CSV MASTER PRODUK -->
<div class="modal fade" id="importCsvModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>Import Master Barang (CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/products/import-csv') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        <div class="fw-semibold mb-1">Format Kolom CSV:</div>
                        <code>product_name, selling_price, min_stock, initial_stock, unit_cost, expired_date, supplier_name</code>
                        <div class="mt-2 text-muted">
                            Jika kolom <code>initial_stock &gt; 0</code>, sistem otomatis membuat penerimaan terkonfirmasi, batch FEFO, dan mencatat <strong>Barang Masuk</strong> pada <strong>Kartu Stok</strong>.
                        </div>
                        <div class="mt-2">
                            <a href="<?= base_url('admin/products/import-template') ?>" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-download me-1"></i> Download Template CSV
                            </a>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pilih File CSV (maks. 2MB) *</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-semibold">
                        <i class="bi bi-upload me-1"></i> Unggah &amp; Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT PRODUK -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editProductForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Produk *</label>
                        <input type="text" name="product_name" id="editProdName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Harga Jual (Rp) *</label>
                            <input type="number" name="price" id="editProdPrice" class="form-control" min="0" step="500" required>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Batas Stok Min.</label>
                            <input type="number" name="min_stock" id="editProdMinStock" class="form-control" min="0">
                        </div>
                    </div>
                    <div class="form-text small">
                        <i class="bi bi-info-circle me-1"></i>Perubahan jumlah stok dilakukan melalui menu <strong>Penerimaan (Restock)</strong>, <strong>Stok Opname</strong>, atau <strong>Waste</strong> agar batch FEFO &amp; Kartu Stok selalu sinkron.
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

<!-- MODAL DETAIL BATCH FEFO -->
<div class="modal fade" id="batchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Batch Aktif (Urutan FEFO): <span id="batchProductTitle" class="text-warning"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Batch</th>
                                <th class="text-center">Stok Awal</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-end">HPP / Unit</th>
                                <th class="text-end">Kedaluwarsa</th>
                            </tr>
                        </thead>
                        <tbody id="batchTableBody">
                            <tr><td colspan="5" class="text-center py-3 text-muted">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-edit-product').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editProductForm').action = '<?= base_url('admin/products/update') ?>/' + this.dataset.id;
            document.getElementById('editProdName').value = this.dataset.name;
            document.getElementById('editProdPrice').value = this.dataset.price;
            document.getElementById('editProdMinStock').value = this.dataset.minStock;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editProductModal')).show();
        });
    });

    document.querySelectorAll('.btn-view-batches').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.dataset.id;
            document.getElementById('batchProductTitle').textContent = this.dataset.name;
            const tbody = document.getElementById('batchTableBody');
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">Memuat batch...</td></tr>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('batchModal')).show();

            try {
                const res = await fetch('<?= base_url('admin/products/get-batches') ?>/' + id, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const batches = await res.json();
                if (!Array.isArray(batches) || batches.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">Tidak ada batch dengan sisa stok &gt; 0.</td></tr>';
                    return;
                }
                tbody.innerHTML = batches.map(b => `
                    <tr>
                        <td class="fw-semibold">${escapeHtml(b.batch_number)}</td>
                        <td class="text-center">${Number(b.qty_initial || 0)}</td>
                        <td class="text-center"><span class="badge bg-success bg-opacity-10 text-success">${Number(b.qty_remaining || 0)} pcs</span></td>
                        <td class="text-end">Rp ${Math.round(Number(b.unit_cost || 0)).toLocaleString('id-ID')}</td>
                        <td class="text-end">${escapeHtml(b.expired_date || 'Tidak ada')}</td>
                    </tr>
                `).join('');
            } catch (err) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-danger">Gagal memuat data batch.</td></tr>';
            }
        });
    });
</script>
<?= $this->endSection() ?>
