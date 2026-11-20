<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Pengaturan Tarif Komisi Layanan</h5>
        <p class="text-muted small mb-0">Persentase komisi ini langsung digunakan secara otomatis pada setiap checkout layanan di Kasir (POS).</p>
    </div>
    <a href="<?= base_url('admin/barbers/commissions') ?>" class="btn btn-outline-dark btn-sm rounded-3 px-3">
        <i class="bi bi-award me-1"></i> Lihat Rekap Komisi Kapster
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($services)): ?>
            <div class="text-center py-5 text-muted small">Belum ada layanan aktif.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Layanan</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga Layanan</th>
                            <th class="text-end">Estimasi Komisi</th>
                            <th style="width: 240px;" class="pe-4">Tarif Komisi (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                        <?php
                            $rate = (float) ($s['commission_rate'] ?? 30);
                            $est  = (float) $s['price'] * ($rate / 100);
                        ?>
                        <tr>
                            <td class="ps-4 fw-semibold"><?= esc($s['service_name']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($s['category_name'] ?? 'Umum') ?></span></td>
                            <td class="text-end">Rp <?= number_format((float) $s['price'], 0, ',', '.') ?></td>
                            <td class="text-end fw-bold text-success">Rp <?= number_format($est, 0, ',', '.') ?></td>
                            <td class="pe-4">
                                <form action="<?= base_url('admin/services/commissions/update/' . (int) $s['id']) ?>" method="post" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="commission_rate" class="form-control" value="<?= $rate ?>" min="0" max="100" step="0.5" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-dark-gold">Simpan</button>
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
<?= $this->endSection() ?>
