<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
$shopAddr = $setting['address'] ?? '';
$isPaid   = ($payroll['status'] ?? 'draft') === 'paid';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Slip Gaji') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon-scissors.svg') ?>?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #f3f4f6; padding: 24px 12px; font-family: system-ui, -apple-system, sans-serif; }
        .slip-card { max-width: 640px; margin: 0 auto; background: #fff; border-radius: 16px; padding: 32px; box-shadow: 0 12px 30px rgba(0,0,0,0.08); }
        @media print {
            body { background: #fff !important; padding: 0 !important; }
            .slip-card { box-shadow: none !important; border-radius: 0 !important; max-width: 100% !important; padding: 12px !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="slip-card">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
                <?php if ($shopAddr !== ''): ?>
                    <div class="text-muted small"><?= esc($shopAddr) ?></div>
                <?php endif; ?>
            </div>
            <div class="text-end">
                <div class="fw-bold fs-5">SLIP GAJI PEGAWAI</div>
                <div class="small text-muted"><?= esc($payroll['payroll_code']) ?></div>
                <span class="badge <?= $isPaid ? 'bg-success' : 'bg-warning text-dark' ?> mt-1"><?= $isPaid ? 'LUNAS / DIBAYAR' : 'DRAFT' ?></span>
            </div>
        </div>

        <div class="row g-2 small mb-4">
            <div class="col-6"><strong>Nama Pegawai:</strong> <?= esc($payroll['employee_name']) ?></div>
            <div class="col-6"><strong>Periode:</strong> <?= esc($payroll['period_month']) ?></div>
            <div class="col-6"><strong>Kode / Jabatan:</strong> <?= esc($payroll['employee_code']) ?> · <?= esc($payroll['position']) ?></div>
            <div class="col-6"><strong>Absensi:</strong> <?= (int) $payroll['present_days'] ?> Hadir, <?= (int) $payroll['late_days'] ?> Telat, <?= (int) $payroll['absent_days'] ?> Alpha</div>
            <div class="col-6"><strong>Metode Bayar:</strong> <?= esc($payroll['payment_method']) ?></div>
            <div class="col-6"><strong>Tgl Bayar:</strong> <?= $payroll['paid_at'] ? esc(date('d M Y H:i', strtotime($payroll['paid_at']))) : '-' ?></div>
        </div>

        <table class="table table-sm align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th>Komponen Penghasilan & Potongan</th>
                    <th class="text-end">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>Gaji Pokok</td><td class="text-end">Rp <?= number_format((float) $payroll['base_salary'], 0, ',', '.') ?></td></tr>
                <tr><td>Tunjangan Tetap</td><td class="text-end">Rp <?= number_format((float) $payroll['allowance'], 0, ',', '.') ?></td></tr>
                <tr><td>Komisi Layanan Kapster</td><td class="text-end text-success">+ Rp <?= number_format((float) $payroll['commission_amount'], 0, ',', '.') ?></td></tr>
                <tr><td>Upah Lembur (Disetujui)</td><td class="text-end text-success">+ Rp <?= number_format((float) $payroll['overtime_amount'], 0, ',', '.') ?></td></tr>
                <?php if ((float) $payroll['bonus_amount'] > 0): ?>
                <tr><td>Bonus Tambahan</td><td class="text-end text-success">+ Rp <?= number_format((float) $payroll['bonus_amount'], 0, ',', '.') ?></td></tr>
                <?php endif; ?>
                <tr><td>Potongan Keterlambatan & Alpha</td><td class="text-end text-danger">- Rp <?= number_format((float) $payroll['deduction_amount'], 0, ',', '.') ?></td></tr>
                <tr class="table-dark">
                    <th class="py-2">TOTAL GAJI BERSIH (TAKE HOME PAY)</th>
                    <th class="text-end py-2 text-warning fs-5">Rp <?= number_format((float) $payroll['net_salary'], 0, ',', '.') ?></th>
                </tr>
            </tbody>
        </table>

        <?php if (! empty($payroll['notes'])): ?>
            <div class="small text-muted mb-4"><strong>Catatan:</strong> <?= esc($payroll['notes']) ?></div>
        <?php endif; ?>

        <div class="row text-center small mt-4 pt-3">
            <div class="col-6">
                <div>Penerima,</div>
                <div class="mt-5 pt-2 fw-bold border-top d-inline-block px-4"><?= esc($payroll['employee_name']) ?></div>
            </div>
            <div class="col-6">
                <div>Mengetahui,</div>
                <div class="mt-5 pt-2 fw-bold border-top d-inline-block px-4"><?= esc($shopName) ?></div>
            </div>
        </div>
    </div>

    <div class="text-center mt-4 no-print">
        <button type="button" onclick="window.print()" class="btn btn-dark px-4"><i class="bi bi-printer me-1"></i> Cetak Slip Gaji</button>
        <a href="<?= base_url('admin/employees/payroll?month=' . urlencode($payroll['period_month'])) ?>" class="btn btn-outline-secondary ms-2">Kembali</a>
    </div>
</body>
</html>
