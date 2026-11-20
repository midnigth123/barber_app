<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<!-- Header & Quick Action -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Antrean Walk-in & Booking Jadwal</h5>
        <p class="text-muted small mb-0">Kelola antrean kursi cukur harian dan proses langsung ke Kasir (POS) dalam 1 klik.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addQueueModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Antrean / Booking
    </button>
</div>

<!-- Status KPI Counters -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Menunggu</div>
                <h3 class="fw-bold mb-0 text-warning"><?= (int) ($counts['waiting'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-primary">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Sedang Dilayani</div>
                <h3 class="fw-bold mb-0 text-primary"><?= (int) ($counts['in_service'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Selesai</div>
                <h3 class="fw-bold mb-0 text-success"><?= (int) ($counts['completed'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="text-muted small fw-semibold">Dibatalkan</div>
                <h3 class="fw-bold mb-0 text-danger"><?= (int) ($counts['cancelled'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/queues') ?>" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Tanggal</label>
                <input type="date" name="date" class="form-control form-control-sm" value="<?= esc($filter_date) ?>">
            </div>
            <div class="col-6 col-sm-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Tipe</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Semua Tipe</option>
                    <option value="walk_in" <?= $filter_type === 'walk_in' ? 'selected' : '' ?>>Walk-in</option>
                    <option value="booking" <?= $filter_type === 'booking' ? 'selected' : '' ?>>Booking</option>
                </select>
            </div>
            <div class="col-6 col-sm-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="waiting" <?= $filter_status === 'waiting' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="in_service" <?= $filter_status === 'in_service' ? 'selected' : '' ?>>Sedang Dilayani</option>
                    <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Selesai</option>
                    <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Batal</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-5 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm px-3"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="<?= base_url('admin/queues') ?>" class="btn btn-light btn-sm px-3">Hari Ini</a>
                <?php if (strtolower((string) session()->get('role')) === 'barber'): ?>
                    <a href="<?= base_url('admin/queues?date=' . urlencode($filter_date) . '&mine=' . ($only_mine ? '0' : '1')) ?>" class="btn btn-sm <?= $only_mine ? 'btn-gold' : 'btn-outline-dark' ?>">
                        <i class="bi bi-person-check me-1"></i> Antrean Saya
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Queue Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($queues)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-calendar2-x fs-1 d-block mb-2 opacity-50"></i>
                <p class="mb-1 fw-semibold">Belum ada antrean atau booking untuk tanggal <?= esc(date('d M Y', strtotime($filter_date))) ?>.</p>
                <small>Klik tombol "Tambah Antrean / Booking" untuk mencatat pelanggan baru.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode & Tipe</th>
                            <th>Pelanggan</th>
                            <th>Layanan & Kapster</th>
                            <th>Jadwal</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi Operasional</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($queues as $q): ?>
                        <?php
                            $st = $q['status'];
                            $badgeMap = [
                                'waiting'    => 'bg-warning text-dark',
                                'in_service' => 'bg-primary',
                                'completed'  => 'bg-success',
                                'cancelled'  => 'bg-danger',
                            ];
                            $labelMap = [
                                'waiting'    => 'Menunggu',
                                'in_service' => 'Sedang Dilayani',
                                'completed'  => 'Selesai',
                                'cancelled'  => 'Dibatalkan',
                            ];
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($q['queue_code']) ?></div>
                                <span class="badge <?= $q['queue_type'] === 'booking' ? 'bg-info bg-opacity-10 text-info border border-info' : 'bg-secondary bg-opacity-10 text-dark' ?>" style="font-size: 0.7rem;">
                                    <?= $q['queue_type'] === 'booking' ? 'Booking' : 'Walk-in' ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= esc($q['customer_name']) ?></div>
                                <?php if (! empty($q['customer_phone'])): ?>
                                    <small class="text-muted"><i class="bi bi-telephone me-1"></i><?= esc($q['customer_phone']) ?></small>
                                <?php endif; ?>
                                <?php if (! empty($q['notes'])): ?>
                                    <div class="text-muted fst-italic" style="font-size: 0.75rem;">"<?= esc($q['notes']) ?>"</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= esc($q['service_name'] ?? 'Belum dipilih') ?></div>
                                <small class="text-muted">
                                    <i class="bi bi-person-badge me-1"></i><?= esc($q['barber_name'] ?? 'Kapster Bebas') ?>
                                </small>
                            </td>
                            <td class="small text-muted">
                                <?= esc(date('H:i', strtotime($q['scheduled_at'] ?: $q['created_at']))) ?> WIB
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $badgeMap[$st] ?? 'bg-secondary' ?> rounded-pill px-3">
                                    <?= esc($labelMap[$st] ?? $st) ?>
                                </span>
                                <?php if (! empty($q['invoice_code'])): ?>
                                    <div class="mt-1">
                                        <a href="<?= base_url('admin/pos/receipt/' . (int) $q['transaction_id']) ?>" class="badge bg-light text-dark text-decoration-none border">
                                            <i class="bi bi-receipt"></i> <?= esc($q['invoice_code']) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <?php if ($st === 'waiting'): ?>
                                        <form action="<?= base_url('admin/queues/status/' . (int) $q['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="in_service">
                                            <button type="submit" class="btn btn-sm btn-primary" title="Mulai Layani">
                                                <i class="bi bi-play-fill"></i> Layani
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($st, ['waiting', 'in_service'], true)): ?>
                                        <a href="<?= base_url('admin/pos?queue_id=' . (int) $q['id']) ?>" class="btn btn-sm btn-gold" title="Proses Bayar di POS">
                                            <i class="bi bi-cart-check"></i> Ke Kasir
                                        </a>
                                        <form action="<?= base_url('admin/queues/status/' . (int) $q['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan antrean ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Batalkan">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (empty($q['transaction_id']) && $st === 'cancelled'): ?>
                                        <form action="<?= base_url('admin/queues/delete/' . (int) $q['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus permanen antrean dibatalkan ini?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-light text-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL TAMBAH ANTREAN / BOOKING -->
<div class="modal fade" id="addQueueModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-plus text-warning me-2"></i>Tambah Antrean / Booking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/queues/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tipe Kedatangan</label>
                        <select name="queue_type" id="queueTypeSelect" class="form-select" required>
                            <option value="walk_in">Walk-in (Langsung Datang)</option>
                            <option value="booking">Booking / Reservasi Jadwal</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nama Pelanggan *</label>
                            <input type="text" name="customer_name" class="form-control" placeholder="Contoh: Budi Santoso" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="customer_phone" class="form-control" placeholder="0812xxxx">
                        </div>
                    </div>

                    <div class="row g-2 mb-3 d-none" id="bookingScheduleWrap">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Booking</label>
                            <input type="date" name="scheduled_date" class="form-control" value="<?= esc($filter_date) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Booking</label>
                            <input type="time" name="scheduled_time" class="form-control" value="<?= date('H:i', strtotime('+30 minutes')) ?>">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Layanan Utama</label>
                            <select name="service_id" class="form-select">
                                <option value="">-- Pilih Layanan --</option>
                                <?php foreach ($services as $srv): ?>
                                    <option value="<?= (int) $srv['id'] ?>">
                                        <?= esc($srv['service_name']) ?> (Rp <?= number_format((float) $srv['price'], 0, ',', '.') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pilih Kapster / Barber</label>
                            <select name="barber_id" class="form-select">
                                <option value="">Kapster Bebas</option>
                                <?php foreach ($barbers as $b): ?>
                                    <option value="<?= (int) $b['id'] ?>"><?= esc($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Catatan Model Rambut / Request</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Opsional: Taper fade, cuci rambut, dll."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Antrean</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.getElementById('queueTypeSelect').addEventListener('change', function () {
        document.getElementById('bookingScheduleWrap').classList.toggle('d-none', this.value !== 'booking');
    });
</script>
<?= $this->endSection() ?>
