<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h5 class="fw-bold mb-1">Log Aktivitas Sistem (Audit Trail)</h5>
    <p class="text-muted small mb-0">Rekam jejak otomatis seluruh login, transaksi POS, pembatalan, perubahan stok, komisi, dan pengaturan sistem.</p>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/users/logs') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Pengguna</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">Semua Pengguna</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= ((string) ($user_id ?? '') === (string) $u['id']) ? 'selected' : '' ?>>
                            <?= esc($u['name']) ?> (<?= esc($u['role']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Kata Kunci</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= esc($keyword ?? '') ?>" placeholder="Cari aktivitas / invoice...">
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm flex-fill">Filter</button>
                <a href="<?= base_url('admin/users/logs') ?>" class="btn btn-light btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
            <div class="text-center py-5 text-muted small">Belum ada catatan aktivitas yang cocok dengan filter.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 170px;">Waktu</th>
                            <th style="width: 180px;">Pengguna</th>
                            <th>Aktivitas</th>
                            <th class="pe-4 text-end" style="width: 130px;">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="ps-4 small text-muted"><?= esc(date('d M Y H:i:s', strtotime($log['created_at']))) ?></td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($log['user_name'] ?? 'Sistem / Tamu') ?></div>
                                <?php if (! empty($log['role'])): ?>
                                    <span class="badge bg-light text-dark border" style="font-size: 0.68rem;"><?= esc(strtoupper($log['role'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= esc($log['activity']) ?></td>
                            <td class="pe-4 text-end small text-muted"><code><?= esc($log['ip_address'] ?? '-') ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (isset($pager)): ?>
                <div class="p-3 border-top d-flex justify-content-end">
                    <?= $pager->links('logs', 'default_full') ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
