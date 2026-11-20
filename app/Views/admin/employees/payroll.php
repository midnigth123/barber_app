<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Penggajian & Slip Gaji (Payroll)</h5>
        <p class="text-muted small mb-0">Hitung gaji otomatis: <strong>Gaji Pokok + Tunjangan + Komisi Kapster + Lembur + Bonus − Potongan Telat/Alpha</strong>.</p>
    </div>
    <?php if ($is_hr_admin): ?>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/employees/payroll/export?month=' . urlencode($month)) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" class="btn btn-dark-gold btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#generatePayrollModal">
            <i class="bi bi-calculator me-1"></i> Generate Gaji Periode Ini
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Month Filter & Summary -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body py-3">
                <form method="get" action="<?= base_url('admin/employees/payroll') ?>" class="d-flex align-items-end gap-2">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold mb-1">Periode Bulan</label>
                        <input type="month" name="month" class="form-control form-control-sm" value="<?= esc($month) ?>">
                    </div>
                    <button type="submit" class="btn btn-dark btn-sm px-3">Pilih</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="text-muted small">Total Draft (Belum Dibayar)</div>
                <h5 class="fw-bold text-warning mb-0">Rp <?= number_format((float) ($total_draft ?? 0), 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="text-muted small">Total Gaji Dibayar (<?= esc($month) ?>)</div>
                <h5 class="fw-bold text-success mb-0">Rp <?= number_format((float) ($total_paid ?? 0), 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>
</div>

<!-- Payroll Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($payrolls)): ?>
            <div class="text-center py-5 text-muted small">
                Belum ada slip gaji untuk periode <strong><?= esc($month) ?></strong>.
                <?php if ($is_hr_admin): ?>
                    Klik <strong>"Generate Gaji Periode Ini"</strong> untuk menghitung otomatis.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Slip & Pegawai</th>
                            <th class="text-center">Absensi (H/T/A)</th>
                            <th class="text-end">Pokok + Tunj.</th>
                            <th class="text-end">Komisi + Lembur</th>
                            <th class="text-end">Potongan</th>
                            <th class="text-end">Gaji Bersih</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payrolls as $p): ?>
                        <?php $isPaid = $p['status'] === 'paid'; ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($p['employee_name']) ?></div>
                                <small class="text-muted"><?= esc($p['payroll_code']) ?> · <?= esc($p['position']) ?></small>
                            </td>
                            <td class="text-center small">
                                <span class="badge bg-light text-dark border"><?= (int) $p['present_days'] ?>H / <?= (int) $p['late_days'] ?>T / <?= (int) $p['absent_days'] ?>A</span>
                            </td>
                            <td class="text-end small">
                                Rp <?= number_format((float) $p['base_salary'] + (float) $p['allowance'], 0, ',', '.') ?>
                            </td>
                            <td class="text-end small text-success">
                                + Rp <?= number_format((float) $p['commission_amount'] + (float) $p['overtime_amount'] + (float) $p['bonus_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="text-end small text-danger">
                                - Rp <?= number_format((float) $p['deduction_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="text-end fw-bold">
                                Rp <?= number_format((float) $p['net_salary'], 0, ',', '.') ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $isPaid ? 'bg-success bg-opacity-10 text-success' : 'bg-warning text-dark' ?> rounded-pill px-3">
                                    <?= $isPaid ? 'Dibayar' : 'Draft' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= base_url('admin/employees/payroll/slip/' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-dark" title="Cetak Slip Gaji">
                                    <i class="bi bi-printer"></i> Slip
                                </a>
                                <?php if ($is_hr_admin && ! $isPaid): ?>
                                    <button type="button" class="btn btn-sm btn-gold btn-pay-salary"
                                        data-id="<?= (int) $p['id'] ?>"
                                        data-name="<?= esc($p['employee_name']) ?>"
                                        data-net="<?= number_format((float) $p['net_salary'], 0, ',', '.') ?>">
                                        <i class="bi bi-cash-coin"></i> Bayar
                                    </button>
                                    <form action="<?= base_url('admin/employees/payroll/delete/' . (int) $p['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus draft slip gaji ini?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                    </form>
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

<?php if ($is_hr_admin): ?>
<!-- MODAL GENERATE PAYROLL -->
<div class="modal fade" id="generatePayrollModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Generate Slip Gaji Otomatis</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/employees/payroll/generate') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Periode Bulan *</label>
                        <input type="month" name="period_month" class="form-control" value="<?= esc($month) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pegawai</label>
                        <select name="employee_id" class="form-select">
                            <option value="">-- Semua Pegawai Aktif --</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>"><?= esc($emp['name']) ?> (<?= esc($emp['position']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Bonus Tambahan (Khusus per Pegawai, Rp)</label>
                        <input type="number" name="bonus_amount" class="form-control" min="0" step="10000" value="0">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan Slip</label>
                        <input type="text" name="notes" class="form-control" placeholder="Opsional: Gaji bulan berjalan">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Hitung & Generate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL BAYAR GAJI -->
<div class="modal fade" id="paySalaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold">Konfirmasi Bayar Gaji</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="paySalaryForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        Pegawai: <strong id="payEmpName">-</strong><br>
                        Gaji Bersih: <strong class="text-success" id="payNetAmt">Rp 0</strong>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Metode Pembayaran</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="Cash">Tunai (Cash)</option>
                            <option value="Transfer">Transfer Bank</option>
                            <option value="QRIS">QRIS / E-Wallet</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold btn-sm">Bayar Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-pay-salary').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('paySalaryForm').action = '<?= base_url('admin/employees/payroll/pay') ?>/' + this.dataset.id;
            document.getElementById('payEmpName').textContent = this.dataset.name;
            document.getElementById('payNetAmt').textContent = 'Rp ' + this.dataset.net;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('paySalaryModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
