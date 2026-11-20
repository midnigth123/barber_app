<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
$qs       = http_build_query(array_filter([
    'product_id' => $product_id ?? '',
    'source'     => $source_filter ?? '',
    'start_date' => $start_date ?? '',
    'end_date'   => $end_date ?? '',
]));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Kartu Stok (Histori Barang Masuk &amp; Keluar)</h5>
        <p class="text-muted small mb-0">Lacak setiap mutasi stok secara real-time: Import CSV Master, Penerimaan (Restock), Penjualan POS, Void, Opname, dan Waste.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/products/stock-card/export' . ($qs ? '?' . $qs : '')) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/products/stock-card') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold mb-1">Produk</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">Semua Produk</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= ((int) ($product_id ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= esc($p['product_name']) ?> (Stok: <?= (int) $p['stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Sumber Mutasi</label>
                <select name="source" class="form-select form-select-sm">
                    <option value="">Semua Sumber</option>
                    <?php foreach ($source_labels as $key => $label): ?>
                        <option value="<?= esc($key) ?>" <?= ($source_filter ?? '') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-fill">Filter</button>
                <a href="<?= base_url('admin/products/stock-card') ?>" class="btn btn-light btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="text-muted small">Total Barang Masuk</div>
                <h4 class="fw-bold text-success mb-0">+<?= (int) ($total_in ?? 0) ?> pcs</h4>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="text-muted small">Total Barang Keluar</div>
                <h4 class="fw-bold text-danger mb-0">-<?= (int) ($total_out ?? 0) ?> pcs</h4>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-dark">
            <div class="card-body py-3">
                <div class="text-muted small">Total Transaksi Mutasi</div>
                <h4 class="fw-bold text-dark mb-0"><?= count($movements) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Stock Card Ledger -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($movements)): ?>
            <div class="text-center py-5 text-muted small">
                <i class="bi bi-card-list fs-1 d-block mb-2 opacity-50"></i>
                Belum ada riwayat mutasi di Kartu Stok untuk filter ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Waktu &amp; Ref</th>
                            <th>Produk &amp; Batch</th>
                            <th>Sumber Mutasi</th>
                            <th class="text-center">Masuk</th>
                            <th class="text-center">Keluar</th>
                            <th class="text-center">Saldo Akhir</th>
                            <th class="pe-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $m): ?>
                        <?php $isIn = $m['movement_type'] === 'in'; ?>
                        <tr>
                            <td class="ps-4 small">
                                <div class="fw-semibold"><?= esc(date('d M Y H:i', strtotime($m['created_at']))) ?></div>
                                <small class="text-muted"><code><?= esc($m['reference_code'] ?: '-') ?></code></small>
                            </td>
                            <td class="small">
                                <div class="fw-bold"><?= esc($m['product_name'] ?? '-') ?></div>
                                <small class="text-muted">Batch: <?= esc($m['batch_number'] ?: '-') ?></small>
                            </td>
                            <td class="small">
                                <span class="badge <?= $isIn ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' ?> rounded-pill px-2">
                                    <?= $isIn ? 'Barang Masuk' : 'Barang Keluar' ?>
                                </span>
                                <div class="text-muted mt-1" style="font-size: 0.74rem;">
                                    <?= esc($source_labels[$m['source']] ?? $m['source']) ?>
                                </div>
                            </td>
                            <td class="text-center fw-bold text-success">
                                <?= (int) $m['qty_in'] > 0 ? '+' . (int) $m['qty_in'] : '-' ?>
                            </td>
                            <td class="text-center fw-bold text-danger">
                                <?= (int) $m['qty_out'] > 0 ? '-' . (int) $m['qty_out'] : '-' ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-dark text-warning rounded-pill px-3"><?= (int) $m['balance_after'] ?> pcs</span>
                            </td>
                            <td class="pe-4 small text-muted">
                                <div><?= esc($m['notes'] ?: '-') ?></div>
                                <small>Oleh: <?= esc($m['operator_name'] ?? 'Sistem') ?></small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
