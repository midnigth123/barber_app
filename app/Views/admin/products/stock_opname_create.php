<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$hasBatches = false;
foreach ($products as $prod) {
    if (! empty($prod['batches'])) {
        $hasBatches = true;
        break;
    }
}
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Input Stok Fisik — <?= esc($opnameSession['opname_code']) ?></h5>
        <p class="text-muted small mb-0">Masukkan jumlah stok fisik aktual untuk setiap batch produk. Sistem otomatis menghitung selisih & menyinkronkan stok.</p>
    </div>
    <a href="<?= base_url('admin/products/stock-opname') ?>" class="btn btn-light btn-sm rounded-3 px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<form action="<?= base_url('admin/products/stock-opname/store/' . (int) $opnameSession['id']) ?>" method="post" onsubmit="return confirm('Selesaikan sesi stok opname ini? Stok sistem akan disesuaikan dengan stok fisik yang diinput.')">
    <?= csrf_field() ?>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-0">
            <?php if (! $hasBatches): ?>
                <div class="text-center py-5 text-muted small">
                    Belum ada batch produk aktif. Lakukan penerimaan produk (<em>Restock</em>) terlebih dahulu.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Produk</th>
                                <th>No. Batch</th>
                                <th>Expired Date</th>
                                <th class="text-center">Stok Sistem</th>
                                <th style="width: 170px;" class="pe-4">Stok Fisik Aktual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $prod): ?>
                                <?php foreach ($prod['batches'] as $batch): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold"><?= esc($prod['product_name']) ?></td>
                                    <td class="small"><?= esc($batch['batch_number']) ?></td>
                                    <td class="small text-muted"><?= $batch['expired_date'] ? esc(date('d M Y', strtotime($batch['expired_date']))) : '-' ?></td>
                                    <td class="text-center fw-bold"><?= (int) $batch['qty_remaining'] ?></td>
                                    <td class="pe-4">
                                        <input type="number" name="opname[<?= (int) $batch['id'] ?>][physical_stock]"
                                               class="form-control form-control-sm text-center fw-bold"
                                               value="<?= (int) $batch['qty_remaining'] ?>" min="0" required>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
            <div class="flex-grow-1">
                <label class="form-label small fw-semibold mb-1">Catatan Stok Opname (Opsional)</label>
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Opname bulanan akhir bulan">
            </div>
            <button type="submit" class="btn btn-dark-gold px-4 py-2" <?= $hasBatches ? '' : 'disabled' ?>>
                <i class="bi bi-check2-all me-1"></i> Simpan & Selesaikan Opname
            </button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
