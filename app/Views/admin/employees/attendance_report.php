<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
$queryStr = http_build_query(array_filter([
    'start_date'  => $start_date,
    'end_date'    => $end_date,
    'employee_id' => $employee_id > 0 ? $employee_id : null,
    'late_only'   => $late_only ? '1' : null,
]));
$exportUrl = base_url('admin/employees/reports/attendance/export?' . $queryStr);

$fmtDuration = static function (int $minutes): string {
    if ($minutes <= 0) {
        return '0 mnt';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h > 0 && $m > 0) {
        return $h . ' jam ' . $m . ' mnt';
    }
    if ($h > 0) {
        return $h . ' jam';
    }
    return $m . ' mnt';
};
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Rekap Absensi &amp; Keterlambatan Pegawai</h5>
        <p class="text-muted small mb-0">Pantau tingkat kedisiplinan, frekuensi keterlambatan, total menit telat, estimasi potongan, dan bukti foto scan wajah.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('admin/employees/attendance') ?>" class="btn btn-outline-secondary btn-sm rounded-3 px-3">
            <i class="bi bi-person-bounding-box me-1"></i> Scan Wajah
        </a>
        <a href="<?= esc($exportUrl) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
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
        <form method="get" action="<?= base_url('admin/employees/reports/attendance') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date) ?>">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold mb-1">Pegawai</label>
                <select name="employee_id" class="form-select form-select-sm">
                    <option value="">-- Semua Pegawai --</option>
                    <?php foreach ($employees ?? [] as $emp): ?>
                        <option value="<?= (int) $emp['id'] ?>" <?= (int) $employee_id === (int) $emp['id'] ? 'selected' : '' ?>>
                            <?= esc($emp['name']) ?> (<?= esc($emp['position']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <div class="form-check mb-1">
                    <input class="form-check-input" type="checkbox" name="late_only" value="1" id="lateOnlyCheck" <?= $late_only ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="lateOnlyCheck">Hanya yg telat</label>
                </div>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm px-3 flex-grow-1">Tampilkan</button>
                <a href="<?= base_url('admin/employees/reports/attendance') ?>" class="btn btn-light btn-sm px-3">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="small text-muted mb-1"><i class="bi bi-calendar-check text-success me-1"></i>Total Kehadiran</div>
                <div class="fw-bold fs-4 text-dark"><?= (int) ($summary['total_attendance'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">hari</span></div>
                <small class="text-success"><?= (int) ($summary['total_present'] ?? 0) ?> hadir tepat waktu</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="small text-muted mb-1"><i class="bi bi-alarm text-warning me-1"></i>Total Kejadian Telat</div>
                <div class="fw-bold fs-4 text-warning"><?= (int) ($summary['total_late_events'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">kali</span></div>
                <small class="text-muted">Dari <?= (int) ($summary['total_employees'] ?? 0) ?> pegawai</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="small text-muted mb-1"><i class="bi bi-hourglass-split text-danger me-1"></i>Akumulasi Menit Telat</div>
                <div class="fw-bold fs-4 text-danger"><?= (int) ($summary['total_late_minutes'] ?? 0) ?> <span class="fs-6 fw-normal text-muted">mnt</span></div>
                <small class="text-muted"><?= esc($fmtDuration((int) ($summary['total_late_minutes'] ?? 0))) ?></small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="small text-muted mb-1"><i class="bi bi-cash-coin text-dark me-1"></i>Est. Potongan Telat</div>
                <div class="fw-bold fs-4 text-dark">Rp <?= number_format((float) ($summary['total_late_penalty'] ?? 0), 0, ',', '.') ?></div>
                <small class="text-muted">Otomatis masuk Payroll</small>
            </div>
        </div>
    </div>
</div>

<!-- Table 1: Rekap Keterlambatan per Pegawai -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
            <div class="fw-bold small">REKAP KEHADIRAN &amp; KETERLAMBATAN PEGAWAI (SCAN WAJAH)</div>
            <div class="text-muted small">Periode: <?= esc(date('d M Y', strtotime($start_date))) ?> s/d <?= esc(date('d M Y', strtotime($end_date))) ?></div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pegawai &amp; Jadwal</th>
                        <th class="text-center">Total Hadir</th>
                        <th class="text-center">Tepat Waktu</th>
                        <th class="text-center">Terlambat</th>
                        <th class="text-center">Total Menit Telat</th>
                        <th class="text-center">Rata-rata Telat</th>
                        <th class="text-end">Est. Potongan</th>
                        <th class="text-center">Ketepatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted small">Tidak ada data pegawai sesuai filter.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                        <?php
                            $lateDays = (int) $r['late_days'];
                            $lateMin  = (int) $r['total_late_minutes'];
                            $rate     = (float) $r['on_time_rate'];
                            $rateCls  = $rate >= 90 ? 'bg-success bg-opacity-10 text-success' : ($rate >= 70 ? 'bg-warning text-dark' : 'bg-danger bg-opacity-10 text-danger');
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold small"><?= esc($r['name']) ?></div>
                                <small class="text-muted"><?= esc($r['employee_code']) ?> · <?= esc($r['position']) ?> · Masuk <?= esc(substr((string) $r['shift_start'], 0, 5)) ?></small>
                            </td>
                            <td class="text-center fw-bold small"><?= (int) $r['total_attendance_days'] ?> hari</td>
                            <td class="text-center"><span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2"><?= (int) $r['present_days'] ?></span></td>
                            <td class="text-center">
                                <span class="badge <?= $lateDays > 0 ? 'bg-warning text-dark' : 'bg-light text-muted' ?> rounded-pill px-2">
                                    <?= $lateDays ?>x
                                </span>
                            </td>
                            <td class="text-center small">
                                <?php if ($lateMin > 0): ?>
                                    <div class="fw-bold text-danger"><?= $lateMin ?> mnt</div>
                                    <small class="text-muted"><?= esc($fmtDuration($lateMin)) ?></small>
                                <?php else: ?>
                                    <span class="text-muted">0 mnt</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center small text-muted">
                                <?= $lateDays > 0 ? number_format((float) $r['avg_late_minutes'], 1) . ' mnt' : '-' ?>
                            </td>
                            <td class="text-end small fw-semibold <?= (float) $r['estimated_late_penalty'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                Rp <?= number_format((float) $r['estimated_late_penalty'], 0, ',', '.') ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $rateCls ?> rounded-pill px-2"><?= number_format($rate, 0) ?>%</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Table 2: Rincian Log Keterlambatan per Tanggal -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-exclamation-octagon-fill text-danger me-2"></i>Rincian Kejadian Keterlambatan
        </h6>
        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill"><?= count($late_logs ?? []) ?> kejadian</span>
    </div>
    <div class="card-body p-0 mt-2">
        <?php if (empty($late_logs)): ?>
            <div class="text-center py-4 text-muted small">
                <i class="bi bi-check-circle text-success fs-3 d-block mb-1"></i>
                Tidak ada keterlambatan pada periode ini.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Pegawai</th>
                            <th class="text-center">Jadwal Masuk</th>
                            <th class="text-center">Jam Scan Masuk</th>
                            <th class="text-center">Keterlambatan</th>
                            <th class="text-center pe-4">Bukti Scan Wajah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($late_logs as $log): ?>
                        <tr>
                            <td class="ps-4 small fw-semibold"><?= esc(date('d M Y', strtotime($log['attendance_date']))) ?></td>
                            <td>
                                <div class="fw-bold small"><?= esc($log['employee_name']) ?></div>
                                <small class="text-muted"><?= esc($log['employee_code']) ?> · <?= esc($log['position']) ?></small>
                            </td>
                            <td class="text-center small text-muted"><?= esc(substr((string) $log['shift_start'], 0, 5)) ?> WIB</td>
                            <td class="text-center small fw-bold text-danger"><?= $log['check_in'] ? esc(substr((string) $log['check_in'], 0, 5)) . ' WIB' : '-' ?></td>
                            <td class="text-center">
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-2 fw-bold">
                                    +<?= (int) $log['late_minutes'] ?> menit
                                </span>
                            </td>
                            <td class="text-center pe-4 small">
                                <?php if (! empty($log['check_in_photo'])): ?>
                                    <a href="<?= esc(media_url($log['check_in_photo'])) ?>" target="_blank" class="d-inline-flex align-items-center gap-1 text-decoration-none">
                                        <img src="<?= esc(media_url($log['check_in_photo'])) ?>" alt="Bukti" class="rounded-2 border" style="width: 32px; height: 32px; object-fit: cover;">
                                        <?php if ($log['face_match_score'] !== null): ?>
                                            <span class="badge bg-dark text-warning"><?= number_format((float) $log['face_match_score'], 0) ?>%</span>
                                        <?php endif; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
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
<?= $this->endSection() ?>
