<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<!-- Active Shift Panel -->
<?php if (! empty($active_shift)): ?>
<div class="card border-0 shadow-sm rounded-4 mb-4 text-white" style="background: linear-gradient(135deg, #111111, #232323);">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div>
                <span class="badge bg-success rounded-pill mb-2"><i class="bi bi-broadcast me-1"></i> SHIFT AKTIF</span>
                <h5 class="fw-bold mb-1"><?= esc($active_shift['shift_code']) ?></h5>
                <small class="text-white-50">Dibuka pada: <?= esc(date('d M Y H:i', strtotime($active_shift['opened_at']))) ?> WIB</small>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('admin/pos') ?>" class="btn btn-gold btn-sm px-3 py-2">
                    <i class="bi bi-cart-check me-1"></i> Lanjut Transaksi POS
                </a>
                <button type="button" class="btn btn-outline-danger btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#closeShiftModal">
                    <i class="bi bi-lock-fill me-1"></i> Tutup Kasir (Rekonsiliasi)
                </button>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.06);">
                    <div class="small text-white-50">Modal Awal Laci</div>
                    <div class="fw-bold fs-6">Rp <?= number_format((float) $active_shift['opening_cash'], 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.06);">
                    <div class="small text-white-50">Penjualan Tunai (<?= (int) $live_stats['trx_count'] ?> trx)</div>
                    <div class="fw-bold fs-6 text-warning">Rp <?= number_format((float) $live_stats['cash_sales'], 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.06);">
                    <div class="small text-white-50">Non-Tunai (QRIS/Transfer)</div>
                    <div class="fw-bold fs-6 text-info">Rp <?= number_format((float) $live_stats['non_cash_sales'], 0, ',', '.') ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3" style="background: rgba(212,175,55,0.16); border: 1px solid rgba(212,175,55,0.35);">
                    <div class="small text-warning">Ekspektasi Kas Laci</div>
                    <div class="fw-bold fs-5 text-warning">Rp <?= number_format((float) $live_stats['expected_cash'], 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <h5 class="fw-bold mb-1">Belum Ada Shift Kasir Aktif</h5>
            <p class="text-muted small mb-0">Buka dan tutup shift kasir sekarang langsung dilakukan saat membuka menu <strong>Kasir (POS)</strong>. Halaman ini menampilkan riwayat &amp; rekonsiliasi shift.</p>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="<?= base_url('admin/pos') ?>" class="btn btn-dark-gold rounded-3 px-4 py-2">
                <i class="bi bi-cart-check-fill me-1"></i> Buka Menu Kasir (POS)
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- History Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3 pb-0">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-warning me-2"></i>Riwayat Shift & Tutup Kasir</h6>
    </div>
    <div class="card-body p-0 mt-2">
        <?php if (empty($shifts)): ?>
            <div class="text-center py-5 text-muted small">Belum ada riwayat shift kasir.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Shift & Kasir</th>
                            <th>Buka / Tutup</th>
                            <th class="text-end">Modal Awal</th>
                            <th class="text-end">Kas Ekspektasi</th>
                            <th class="text-end">Kas Fisik</th>
                            <th class="text-end">Selisih</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shifts as $s): ?>
                        <?php
                            $closed = $s['status'] === 'closed';
                            $diff   = (float) ($s['cash_difference'] ?? 0);
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($s['shift_code']) ?></div>
                                <small class="text-muted"><?= esc($s['cashier_name'] ?? '-') ?> · <?= (int) $s['total_transactions'] ?> trx</small>
                            </td>
                            <td class="small">
                                <div><?= esc(date('d/m/Y H:i', strtotime($s['opened_at']))) ?></div>
                                <small class="text-muted"><?= $s['closed_at'] ? esc(date('d/m/Y H:i', strtotime($s['closed_at']))) : 'Masih berjalan' ?></small>
                            </td>
                            <td class="text-end small">Rp <?= number_format((float) $s['opening_cash'], 0, ',', '.') ?></td>
                            <td class="text-end small fw-semibold">Rp <?= number_format((float) $s['expected_cash'], 0, ',', '.') ?></td>
                            <td class="text-end small fw-bold"><?= $s['actual_cash'] !== null ? 'Rp ' . number_format((float) $s['actual_cash'], 0, ',', '.') : '-' ?></td>
                            <td class="text-end small fw-bold <?= ! $closed ? 'text-muted' : ($diff == 0 ? 'text-success' : ($diff > 0 ? 'text-info' : 'text-danger')) ?>">
                                <?= ! $closed ? '-' : (($diff > 0 ? '+' : '') . 'Rp ' . number_format($diff, 0, ',', '.')) ?>
                            </td>
                            <td class="text-center pe-4">
                                <span class="badge <?= $closed ? 'bg-secondary bg-opacity-10 text-dark' : 'bg-success' ?> rounded-pill px-3">
                                    <?= $closed ? 'Ditutup' : 'Aktif' ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL BUKA SHIFT -->
<div class="modal fade" id="openShiftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Buka Shift Kasir</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/shifts/open') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="shifts">
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Modal Awal Laci Kasir (Rp) *</label>
                        <input type="number" name="opening_cash" class="form-control" min="0" step="1000" value="200000" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Shift Pagi / Sore">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold btn-sm">Buka Shift</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (! empty($active_shift)): ?>
<!-- MODAL TUTUP SHIFT -->
<div class="modal fade" id="closeShiftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tutup Kasir & Rekonsiliasi Kas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/shifts/close/' . (int) $active_shift['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        Modal Awal: <strong>Rp <?= number_format((float) $active_shift['opening_cash'], 0, ',', '.') ?></strong><br>
                        Penjualan Tunai: <strong>Rp <?= number_format((float) $live_stats['cash_sales'], 0, ',', '.') ?></strong><br>
                        Ekspektasi Kas di Laci: <strong class="text-success">Rp <?= number_format((float) $live_stats['expected_cash'], 0, ',', '.') ?></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah Uang Tunai Fisik di Laci (Rp) *</label>
                        <input type="number" name="actual_cash" class="form-control fw-bold" min="0" step="500" value="<?= round((float) $live_stats['expected_cash']) ?>" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan Penutupan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Jelaskan bila ada selisih kas..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Tutup Shift Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
