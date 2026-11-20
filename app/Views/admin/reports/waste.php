<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName  = $setting['shop_name'] ?? 'Barber App';
$qs        = http_build_query(array_filter(['start_date' => $start_date ?? '', 'end_date' => $end_date ?? '']));
$totalQty  = 0;
$totalLoss = 0.0;
foreach ($wastes as $w) {
    $totalQty  += (int) $w['qty_waste'];
    $totalLoss += (float) ($w['estimated_loss'] ?? 0);
}
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Laporan Produk Rusak / Kedaluwarsa (Waste)</h5>
        <p class="text-muted small mb-0">Rekap barang rusak/kedaluwarsa lengkap dengan nomor batch dan estimasi nilai kerugian.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/reports/waste/export' . ($qs ? '?' . $qs : '')) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/reports/waste') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date ?? '') ?>">
            </div>
            <div class="col-12 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm px-3">Filter</button>
                <a href="<?= base_url('admin/reports/waste') ?>" class="btn btn-light btn-sm px-3">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
            <div class="fw-bold small">LAPORAN PRODUK WASTE / KERUGIAN STOK</div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode & Tanggal</th>
                        <th>Produk & Batch</th>
                        <th>Alasan</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Estimasi Kerugian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($wastes)): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted small">Tidak ada data waste pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($wastes as $row): ?>
                        <tr>
                            <td class="small">
                                <div class="fw-bold"><?= esc($row['waste_code']) ?></div>
                                <small class="text-muted"><?= esc(date('d M Y', strtotime($row['waste_date']))) ?></small>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($row['product_name'] ?? '-') ?></div>
                                <small class="text-muted">Batch: <?= esc($row['batch_number'] ?? '-') ?></small>
                            </td>
                            <td class="small">
                                <div><?= esc($row['reason']) ?></div>
                                <?php if (! empty($row['notes'])): ?>
                                    <small class="text-muted"><?= esc($row['notes']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-bold text-danger"><?= (int) $row['qty_waste'] ?> pcs</td>
                            <td class="text-end fw-bold text-danger">Rp <?= number_format((float) ($row['estimated_loss'] ?? 0), 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="3" class="text-end">TOTAL WASTE</th>
                        <th class="text-center text-danger"><?= $totalQty ?> pcs</th>
                        <th class="text-end text-danger">Rp <?= number_format($totalLoss, 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
