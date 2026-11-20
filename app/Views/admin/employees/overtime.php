<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Manajemen Lembur (Overtime)</h5>
        <p class="text-muted small mb-0">Lembur berstatus <strong>Disetujui</strong> otomatis masuk ke perhitungan gaji periode terkait.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addOvertimeModal" <?= empty($employees) ? 'disabled' : '' ?>>
        <i class="bi bi-clock-history me-1"></i> Catat / Ajukan Lembur
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($overtimes)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data pengajuan lembur.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tanggal & Pegawai</th>
                            <th class="text-center">Durasi</th>
                            <th class="text-end">Total Upah Lembur</th>
                            <th>Alasan</th>
                            <th class="text-center">Status</th>
                            <?php if ($is_hr_admin): ?>
                            <th class="text-end pe-4">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overtimes as $o): ?>
                        <?php
                            $st = $o['status'];
                            $badge = match ($st) {
                                'approved' => 'bg-success bg-opacity-10 text-success',
                                'rejected' => 'bg-danger bg-opacity-10 text-danger',
                                default    => 'bg-warning text-dark',
                            };
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($o['employee_name']) ?></div>
                                <small class="text-muted"><?= esc(date('d M Y', strtotime($o['overtime_date']))) ?> · <?= esc($o['position']) ?></small>
                            </td>
                            <td class="text-center fw-semibold small"><?= (float) $o['hours'] ?> jam</td>
                            <td class="text-end fw-bold text-success small">Rp <?= number_format((float) $o['total_pay'], 0, ',', '.') ?></td>
                            <td class="small text-muted"><?= esc($o['reason'] ?: '-') ?></td>
                            <td class="text-center">
                                <span class="badge <?= $badge ?> rounded-pill px-3 text-uppercase"><?= esc($st) ?></span>
                            </td>
                            <?php if ($is_hr_admin): ?>
                            <td class="text-end pe-4">
                                <?php if ($st === 'pending'): ?>
                                    <form action="<?= base_url('admin/employees/overtime/status/' . (int) $o['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn btn-sm btn-success" title="Setujui"><i class="bi bi-check-lg"></i></button>
                                    </form>
                                    <form action="<?= base_url('admin/employees/overtime/status/' . (int) $o['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Tolak"><i class="bi bi-x-lg"></i></button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= base_url('admin/employees/overtime/delete/' . (int) $o['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus data lembur ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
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

<!-- MODAL TAMBAH LEMBUR -->
<div class="modal fade" id="addOvertimeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Catat / Ajukan Lembur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/employees/overtime/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pegawai *</label>
                        <select name="employee_id" class="form-select" required>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= (int) $emp['id'] ?>">
                                    <?= esc($emp['name']) ?> (Rp <?= number_format((float) $emp['overtime_rate_per_hour'], 0, ',', '.') ?>/jam)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal *</label>
                            <input type="date" name="overtime_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Durasi (Jam) *</label>
                            <input type="number" name="hours" class="form-control" min="0.5" max="24" step="0.5" value="2" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Alasan / Pekerjaan</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Contoh: Antrean ramai menjelang akhir pekan"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Lembur</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
