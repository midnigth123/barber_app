<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
$qs       = http_build_query(array_filter(['start_date' => $start_date ?? '', 'end_date' => $end_date ?? '']));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Laporan Stok Opname</h5>
        <p class="text-muted small mb-0">Riwayat penyesuaian stok fisik vs sistem per batch yang telah diselesaikan.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/reports/stock-opname/export' . ($qs ? '?' . $qs : '')) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/reports/stock-opname') ?>" class="row g-2 align-items-end">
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
                <a href="<?= base_url('admin/reports/stock-opname') ?>" class="btn btn-light btn-sm px-3">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
            <div class="fw-bold small">LAPORAN STOK OPNAME</div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode & Tanggal</th>
                        <th>Produk & Batch</th>
                        <th class="text-center">Sistem</th>
                        <th class="text-center">Fisik</th>
                        <th class="text-center">Selisih</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($opnames)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted small">Belum ada laporan stok opname selesai pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($opnames as $row): ?>
                        <?php $diff = (int) ($row['difference'] ?? 0); ?>
                        <tr>
                            <td class="small">
                                <div class="fw-bold"><?= esc($row['opname_code'] ?? '-') ?></div>
                                <small class="text-muted"><?= ! empty($row['opname_date']) ? esc(date('d M Y H:i', strtotime($row['opname_date']))) : '-' ?></small>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($row['product_name'] ?? '-') ?></div>
                                <small class="text-muted">Batch: <?= esc($row['batch_number'] ?? '-') ?></small>
                            </td>
                            <td class="text-center"><?= (int) ($row['system_stock'] ?? 0) ?></td>
                            <td class="text-center fw-bold"><?= (int) ($row['physical_stock'] ?? 0) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $diff === 0 ? 'bg-success bg-opacity-10 text-success' : ($diff > 0 ? 'bg-info bg-opacity-10 text-info' : 'bg-danger bg-opacity-10 text-danger') ?>">
                                    <?= $diff > 0 ? '+' . $diff : $diff ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= esc($row['notes'] ?: '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
