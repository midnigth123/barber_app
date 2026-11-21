<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Performa Kapster & Rekap Komisi</h5>
        <p class="text-muted small mb-0">
            <?= $is_barber ? 'Pantau pencapaian layanan dan riwayat pencairan komisi pribadi Anda.' : 'Pantau performa layanan, omzet per kapster, saldo komisi tertahan, dan pencairan komisi.' ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/barbers/commissions/export?start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date)) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <?php if (! $is_barber): ?>
        <a href="<?= base_url('admin/services/commissions') ?>" class="btn btn-outline-dark btn-sm rounded-3 px-3">
            <i class="bi bi-percent me-1"></i> Atur Tarif Komisi
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Periode -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/barbers/commissions') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date) ?>">
            </div>
            <div class="col-12 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm px-3"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                <a href="<?= base_url('admin/barbers/commissions') ?>" class="btn btn-light btn-sm px-3">Bulan Ini</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Table per Kapster -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 pt-3 pb-0">
        <h6 class="fw-bold mb-0"><i class="bi bi-award-fill text-warning me-2"></i>Ringkasan Performa Kapster (<?= esc(date('d M Y', strtotime($start_date))) ?> - <?= esc(date('d M Y', strtotime($end_date))) ?>)</h6>
    </div>
    <div class="card-body">
        <?php if (empty($summary)): ?>
            <div class="text-center text-muted py-4 small">Belum ada data kapster atau layanan tercatat.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Kapster</th>
                            <th class="text-center">Jml Layanan</th>
                            <th class="text-end">Omzet Jasa (Periode)</th>
                            <th class="text-end">Komisi (Periode)</th>
                            <th class="text-end">Bagian Toko</th>
                            <th class="text-end">Sisa Belum Cair (Total)</th>
                            <?php $isAdmin = strtolower((string) session()->get('role')) === 'admin'; ?>
                            <?php if ($isAdmin): ?>
                            <th class="text-end">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary as $row): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= esc($row['barber_name']) ?></div>
                                <small class="text-muted">@<?= esc($row['username']) ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-dark text-warning rounded-pill px-3"><?= (int) $row['total_services'] ?>x</span>
                            </td>
                            <td class="text-end fw-semibold">Rp <?= number_format((float) $row['total_omzet'], 0, ',', '.') ?></td>
                            <td class="text-end fw-bold text-success">Rp <?= number_format((float) $row['period_commission'], 0, ',', '.') ?></td>
                            <td class="text-end text-muted">Rp <?= number_format((float) $row['shop_share'], 0, ',', '.') ?></td>
                            <td class="text-end">
                                <span class="fw-bold <?= $row['unpaid_balance'] > 0 ? 'text-danger' : 'text-success' ?>">
                                    Rp <?= number_format((float) $row['unpaid_balance'], 0, ',', '.') ?>
                                </span>
                            </td>
                            <?php if ($isAdmin): ?>
                            <td class="text-end">
                                <button type="button"
                                    class="btn btn-sm btn-gold btn-payout"
                                    data-barber-id="<?= (int) $row['barber_id'] ?>"
                                    data-barber-name="<?= esc($row['barber_name']) ?>"
                                    data-unpaid="<?= (float) $row['unpaid_balance'] ?>"
                                    data-services="<?= (int) $row['total_services'] ?>"
                                    <?= $row['unpaid_balance'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-wallet2 me-1"></i> Cairkan
                                </button>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Tabs: Rincian Layanan & Riwayat Pencairan -->
<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-bold mb-0"><i class="bi bi-scissors text-dark me-2"></i>Rincian Layanan Periode Ini</h6>
            </div>
            <div class="card-body">
                <?php if (empty($details)): ?>
                    <div class="text-center text-muted py-4 small">Belum ada layanan pada periode ini.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal / Inv</th>
                                    <th>Layanan</th>
                                    <th>Kapster</th>
                                    <th class="text-end">Komisi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($details as $d): ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-semibold"><?= esc($d['invoice_code']) ?></div>
                                        <small class="text-muted"><?= esc(date('d/m H:i', strtotime($d['created_at']))) ?></small>
                                    </td>
                                    <td class="small">
                                        <?= esc($d['service_name'] ?? 'Layanan') ?>
                                        <span class="text-muted">x<?= (int) $d['quantity'] ?></span>
                                    </td>
                                    <td class="small"><?= esc($d['barber_name'] ?? '-') ?></td>
                                    <td class="text-end small fw-bold text-success">
                                        Rp <?= number_format((float) $d['commission_earned'], 0, ',', '.') ?>
                                        <?php if ((float) ($d['commission_rate'] ?? 0) > 0): ?>
                                            <div class="text-muted fw-normal" style="font-size: 0.7rem;">(<?= (float) $d['commission_rate'] ?>%)</div>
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
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-warning me-2"></i>Riwayat Pencairan Komisi</h6>
            </div>
            <div class="card-body">
                <?php if (empty($payouts)): ?>
                    <div class="text-center text-muted py-4 small">Belum ada pencairan komisi yang dicatat.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($payouts as $p): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold small"><?= esc($p['barber_name'] ?? '-') ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <?= esc($p['payout_code']) ?> · <?= esc($p['payment_method']) ?> · <?= esc(date('d M Y H:i', strtotime($p['paid_at'] ?: $p['created_at']))) ?>
                                    </div>
                                    <?php if (! empty($p['notes'])): ?>
                                        <small class="text-muted fst-italic">"<?= esc($p['notes']) ?>"</small>
                                    <?php endif; ?>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success fw-bold">
                                    Rp <?= number_format((float) $p['total_commission'], 0, ',', '.') ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (! $is_barber): ?>
<!-- MODAL CAIRKAN KOMISI -->
<div class="modal fade" id="payoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-wallet2 text-warning me-2"></i>Catat Pencairan Komisi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/barbers/commissions/payout') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="barber_id" id="payoutBarberId">
                <input type="hidden" name="total_services" id="payoutTotalServices">
                <input type="hidden" name="period_start" value="<?= esc($start_date) ?>">
                <input type="hidden" name="period_end" value="<?= esc($end_date) ?>">

                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        Kapster: <strong id="payoutBarberName">-</strong><br>
                        Saldo Komisi Belum Cair: <strong class="text-danger" id="payoutUnpaidText">Rp 0</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal Dicairkan (Rp) *</label>
                        <input type="number" name="total_commission" id="payoutAmount" class="form-control" min="1" step="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Metode Pembayaran *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="Cash">Tunai (Cash)</option>
                            <option value="Transfer">Transfer Bank</option>
                            <option value="QRIS">QRIS / E-Wallet</option>
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Komisi periode minggu ke-3">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Pencairan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-payout').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('payoutBarberId').value = this.dataset.barberId;
            document.getElementById('payoutBarberName').textContent = this.dataset.barberName;
            document.getElementById('payoutTotalServices').value = this.dataset.services;
            const unpaid = parseFloat(this.dataset.unpaid || '0');
            document.getElementById('payoutUnpaidText').textContent = 'Rp ' + unpaid.toLocaleString('id-ID');
            document.getElementById('payoutAmount').value = Math.round(unpaid);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('payoutModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
