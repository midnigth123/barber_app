<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
$qs       = http_build_query(array_filter(['start_date' => $start_date ?? '', 'end_date' => $end_date ?? '']));
$total    = 0.0;
foreach ($expenses as $e) {
    $total += (float) $e['amount'];
}
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Laporan Pengeluaran Operasional</h5>
        <p class="text-muted small mb-0">Rekap biaya operasional barbershop per periode, siap cetak atau ekspor CSV.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/reports/expenses/export' . ($qs ? '?' . $qs : '')) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/reports/expenses') ?>" class="row g-2 align-items-end">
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
                <a href="<?= base_url('admin/reports/expenses') ?>" class="btn btn-light btn-sm px-3">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
            <div class="fw-bold small">LAPORAN PENGELUARAN OPERASIONAL</div>
            <div class="text-muted small">
                <?= ($start_date || $end_date) ? esc(($start_date ?: 'Awal') . ' s/d ' . ($end_date ?: 'Sekarang')) : 'Semua Periode' ?>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Judul Pengeluaran</th>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th class="text-end">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($expenses)): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted small">Belum ada data pengeluaran pada periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($expenses as $row): ?>
                        <tr>
                            <td class="small"><?= esc(date('d M Y', strtotime($row['expense_date']))) ?></td>
                            <td class="fw-semibold small"><?= esc($row['title']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($row['category']) ?></span></td>
                            <td class="small text-muted"><?= esc($row['description'] ?: '-') ?></td>
                            <td class="text-end fw-bold text-danger">Rp <?= number_format((float) $row['amount'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="4" class="text-end">TOTAL PENGELUARAN</th>
                        <th class="text-end text-danger fs-6">Rp <?= number_format($total, 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
