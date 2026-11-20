<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Manajemen Stok Opname (FEFO Batch)</h5>
        <p class="text-muted small mb-0">Lakukan pencocokan stok fisik gudang dengan stok sistem per batch secara berkala.</p>
    </div>
    <form action="<?= base_url('admin/products/stock-opname/start') ?>" method="post" onsubmit="return confirm('Mulai sesi stok opname baru sekarang?')">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-dark-gold rounded-3 px-3 py-2">
            <i class="bi bi-clipboard2-plus me-1"></i> Mulai Stok Opname Baru
        </button>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($opnameList)): ?>
            <div class="text-center py-5 text-muted small">Belum ada riwayat sesi stok opname.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode Opname</th>
                            <th>Mulai</th>
                            <th>Selesai</th>
                            <th>Petugas</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($opnameList as $op): ?>
                        <?php $done = $op['status'] === 'completed'; ?>
                        <tr>
                            <td class="ps-4 fw-bold small"><?= esc($op['opname_code']) ?></td>
                            <td class="small"><?= $op['start_date'] ? esc(date('d M Y H:i', strtotime($op['start_date']))) : '-' ?></td>
                            <td class="small"><?= $op['end_date'] ? esc(date('d M Y H:i', strtotime($op['end_date']))) : '-' ?></td>
                            <td class="small text-muted"><?= esc($op['created_by_name'] ?? '-') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $done ? 'bg-success bg-opacity-10 text-success' : 'bg-warning text-dark' ?>">
                                    <?= $done ? 'Selesai' : 'Berjalan' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <?php if (! $done): ?>
                                    <a href="<?= base_url('admin/products/stock-opname/process/' . (int) $op['id']) ?>" class="btn btn-sm btn-gold">
                                        <i class="bi bi-pencil-square me-1"></i> Lanjutkan
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-dark btn-opname-detail" data-id="<?= (int) $op['id'] ?>">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </button>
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

<!-- MODAL DETAIL OPNAME -->
<div class="modal fade" id="opnameDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Detail Stok Opname: <span id="opnameCodeTitle" class="text-warning"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <div id="opnameDetailBody" class="small">Memuat...</div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-opname-detail').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.dataset.id;
            const body = document.getElementById('opnameDetailBody');
            document.getElementById('opnameCodeTitle').textContent = '';
            body.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Memuat detail opname...</div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('opnameDetailModal')).show();

            try {
                const res = await fetch('<?= base_url('admin/products/stock-opname/detail') ?>/' + id, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                if (!data.status) {
                    body.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(data.message || 'Gagal memuat data.')}</div>`;
                    return;
                }
                document.getElementById('opnameCodeTitle').textContent = data.opnameSession?.opname_code || '';
                const products = data.products || [];
                if (products.length === 0) {
                    body.innerHTML = '<div class="text-center text-muted py-4">Tidak ada rincian batch tercatat.</div>';
                    return;
                }

                let rowsHtml = '';
                products.forEach(p => {
                    (p.batches || []).forEach(b => {
                        const diff = Number(b.difference || 0);
                        const diffBadge = diff === 0
                            ? '<span class="badge bg-success bg-opacity-10 text-success">0 (Sesuai)</span>'
                            : (diff > 0
                                ? `<span class="badge bg-info bg-opacity-10 text-info">+${diff}</span>`
                                : `<span class="badge bg-danger bg-opacity-10 text-danger">${diff}</span>`);

                        rowsHtml += `
                            <tr>
                                <td class="fw-semibold">${escapeHtml(p.product_name)}</td>
                                <td>${escapeHtml(b.batch_number)}</td>
                                <td class="text-center">${Number(b.system_stock || 0)}</td>
                                <td class="text-center fw-bold">${Number(b.qty_remaining || 0)}</td>
                                <td class="text-center">${diffBadge}</td>
                            </tr>
                        `;
                    });
                });

                body.innerHTML = `
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th>Batch</th>
                                    <th class="text-center">Sistem</th>
                                    <th class="text-center">Fisik</th>
                                    <th class="text-center">Selisih</th>
                                </tr>
                            </thead>
                            <tbody>${rowsHtml}</tbody>
                        </table>
                    </div>
                `;
            } catch (err) {
                body.innerHTML = '<div class="alert alert-danger mb-0">Gagal memuat detail opname. Coba muat ulang halaman.</div>';
            }
        });
    });
</script>
<?= $this->endSection() ?>
