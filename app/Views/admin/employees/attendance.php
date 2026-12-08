<?= $this->extend('admin/layout/main') ?>

<?= $this->section('styles') ?>
<style>
    .face-stage {
        position: relative;
        background: #0d0d0d;
        border-radius: 16px;
        overflow: hidden;
        aspect-ratio: 4 / 3;
        border: 2px solid rgba(212, 175, 55, 0.35);
    }
    .face-stage video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1);
    }
    .face-stage canvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
    }
    .face-guide-ring {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 52%;
        height: 74%;
        transform: translate(-50%, -50%);
        border: 2px dashed rgba(212, 175, 55, 0.55);
        border-radius: 50%;
        pointer-events: none;
    }
    .scan-mode-btn {
        border: 1px solid rgba(255, 255, 255, 0.16);
        color: rgba(255, 255, 255, 0.8);
        background: rgba(255, 255, 255, 0.05);
        font-weight: 600;
    }
    .scan-mode-btn.active {
        background: #d4af37 !important;
        color: #111111 !important;
        border-color: #d4af37 !important;
    }
    .att-thumb {
        width: 38px;
        height: 38px;
        object-fit: cover;
        border-radius: 10px;
        cursor: pointer;
        border: 1px solid #e5e7eb;
        transition: transform 0.15s ease;
    }
    .att-thumb:hover {
        transform: scale(1.08);
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if ($is_hr_admin && (int) $enrolled_count === 0): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
    <div class="small">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Belum ada pegawai yang mendaftarkan wajah.</strong> Daftarkan wajah pegawai terlebih dahulu agar absensi scan wajah dapat mengenali pegawai.
    </div>
    <a href="<?= base_url('admin/employees') ?>" class="btn btn-dark btn-sm rounded-3 px-3 flex-shrink-0">
        <i class="bi bi-person-bounding-box me-1"></i> Daftarkan Wajah di Data Pegawai
    </a>
</div>
<?php elseif (! $is_hr_admin && empty($my_employee)): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 small mb-4">
    <i class="bi bi-info-circle me-1"></i> Akun Anda belum ditautkan ke Data Pegawai oleh Admin sehingga absensi scan wajah belum aktif.
</div>
<?php elseif (! $is_hr_admin && empty($my_employee['face_descriptor'])): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 small mb-4">
    <i class="bi bi-person-bounding-box me-1"></i> Data wajah Anda belum terdaftar. Hubungi Admin untuk mendaftarkan wajah Anda di menu <strong>Data Pegawai</strong>.
</div>
<?php endif; ?>

<!-- FACE RECOGNITION SCANNER PANEL -->
<div class="card border-0 shadow-sm rounded-4 mb-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #111111, #232323);">
    <div class="card-body p-3 p-md-4">
        <div class="row g-4 align-items-center">
            <!-- Left: Live Camera -->
            <div class="col-12 col-lg-6 col-xl-5">
                <div class="face-stage">
                    <video id="attVideo" autoplay muted playsinline></video>
                    <canvas id="attOverlay"></canvas>
                    <div class="face-guide-ring"></div>
                    <div class="position-absolute top-0 start-0 end-0 p-2 d-flex justify-content-between align-items-center" style="background: linear-gradient(rgba(0,0,0,0.65), transparent);">
                        <span class="badge bg-dark bg-opacity-75 text-white rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                            <i class="bi bi-shield-check text-warning me-1"></i>Biometrik Wajah
                        </span>
                        <span id="liveClockBadge" class="badge bg-dark bg-opacity-75 text-warning rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                            <?= date('H:i:s') ?> WIB
                        </span>
                    </div>
                    <div class="position-absolute bottom-0 start-0 end-0 p-2 text-center" style="background: linear-gradient(transparent, rgba(0,0,0,0.78));">
                        <span id="camStatusBadge" class="badge bg-dark bg-opacity-75 text-warning px-3 py-2 rounded-pill">
                            <span class="spinner-border spinner-border-sm me-1"></span> Menyiapkan kamera &amp; AI wajah...
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right: Controls & Live Result -->
            <div class="col-12 col-lg-6 col-xl-7">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1">
                        <i class="bi bi-person-bounding-box me-1"></i>
                        <?= $is_hr_admin ? 'Mode Kiosk Semua Pegawai' : 'Absensi Wajah Pribadi' ?> · <?= date('d M Y') ?>
                    </span>
                    <?php if ($is_hr_admin): ?>
                    <span class="small text-white-50">
                        Wajah terdaftar: <strong class="text-warning"><?= (int) $enrolled_count ?></strong> / <?= (int) $total_active_employees ?> pegawai
                    </span>
                    <?php endif; ?>
                </div>

                <h4 class="fw-bold mb-1">Absensi Scan Wajah</h4>
                <p class="text-white-50 small mb-3">
                    Input absensi hanya melalui pemindaian wajah kamera (tanpa input manual). Keterlambatan dihitung otomatis dari jam jadwal masuk pegawai.
                </p>

                <?php if (! empty($my_employee)): ?>
                <div class="p-2 px-3 rounded-3 mb-3 small" style="background: rgba(255,255,255,0.06);">
                    <span class="text-white-50">Profil Anda:</span>
                    <strong class="text-white ms-1"><?= esc($my_employee['name']) ?></strong>
                    <span class="text-white-50">· Jadwal</span>
                    <strong class="text-warning"><?= esc(substr((string) $my_employee['shift_start'], 0, 5)) ?></strong>
                    <?php if (! empty($my_today_att['check_in'])): ?>
                        <span class="text-white-50">· Masuk:</span> <strong class="text-success"><?= esc(substr((string) $my_today_att['check_in'], 0, 5)) ?></strong>
                    <?php endif; ?>
                    <?php if (! empty($my_today_att['check_out'])): ?>
                        <span class="text-white-50">· Pulang:</span> <strong class="text-info"><?= esc(substr((string) $my_today_att['check_out'], 0, 5)) ?></strong>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Scan Mode Selector -->
                <div class="mb-3">
                    <label class="form-label small text-white-50 mb-1">Mode Absensi</label>
                    <div class="btn-group w-100" role="group" id="scanModeGroup">
                        <button type="button" class="btn btn-sm scan-mode-btn active" data-mode="auto">
                            <i class="bi bi-magic me-1"></i> Otomatis (Masuk / Pulang)
                        </button>
                        <button type="button" class="btn btn-sm scan-mode-btn" data-mode="in">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Absen Masuk
                        </button>
                        <button type="button" class="btn btn-sm scan-mode-btn" data-mode="out">
                            <i class="bi bi-box-arrow-right me-1"></i> Absen Pulang
                        </button>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <button type="button" class="btn btn-gold px-4 py-2 rounded-3 flex-grow-1" id="btnScanNow" disabled>
                        <i class="bi bi-person-bounding-box me-2"></i> Scan Wajah &amp; Absen Sekarang
                    </button>
                    <button type="button" class="btn btn-outline-light btn-sm py-2 px-3 rounded-3" id="btnToggleCam" title="Matikan / Nyalakan Kamera">
                        <i class="bi bi-camera-video-off me-1"></i> Jeda Kamera
                    </button>
                </div>

                <div class="form-check form-switch small mb-3">
                    <input class="form-check-input" type="checkbox" id="autoScanToggle">
                    <label class="form-check-label text-white-50" for="autoScanToggle">
                        Aktifkan <strong>Auto-Scan Kiosk</strong> (otomatis absen saat wajah stabil 1,5 detik di bingkai)
                    </label>
                </div>

                <!-- Scan Result Feedback Box -->
                <div id="scanResultBox" class="d-none rounded-4 p-3"></div>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Shortcuts (NO Manual Input) -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
    <form method="get" action="<?= base_url('admin/employees/attendance') ?>" class="d-flex align-items-center gap-2">
        <input type="date" name="date" class="form-control form-control-sm" value="<?= esc($filter_date) ?>">
        <button type="submit" class="btn btn-dark btn-sm px-3">Tampilkan</button>
        <a href="<?= base_url('admin/employees/attendance') ?>" class="btn btn-light btn-sm">Hari Ini</a>
    </form>

    <?php if ($is_hr_admin): ?>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('admin/employees') ?>" class="btn btn-outline-secondary btn-sm rounded-3 px-3">
            <i class="bi bi-person-bounding-box me-1"></i> Kelola Data Wajah
        </a>
        <a href="<?= base_url('admin/employees/reports/attendance') ?>" class="btn btn-dark-gold btn-sm rounded-3 px-3">
            <i class="bi bi-calendar-week me-1"></i> Rekap Keterlambatan
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Attendance Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-clock-history text-warning me-2"></i>Log Absensi Scan Wajah — <?= esc(date('d M Y', strtotime($filter_date))) ?>
        </h6>
        <span class="badge bg-light text-dark border rounded-pill"><?= count($attendances) ?> catatan</span>
    </div>
    <div class="card-body p-0 mt-2">
        <?php if (empty($attendances)): ?>
            <div class="text-center py-5 text-muted small">
                <i class="bi bi-person-bounding-box fs-2 d-block mb-2 opacity-25"></i>
                Belum ada catatan absensi scan wajah untuk tanggal <?= esc(date('d M Y', strtotime($filter_date))) ?>.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pegawai &amp; Jadwal</th>
                            <th>Scan Masuk</th>
                            <th>Scan Pulang</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Keterlambatan</th>
                            <th class="text-center pe-4">Verifikasi Wajah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendances as $a): ?>
                        <?php
                            $badgeMap = [
                                'present' => ['bg-success bg-opacity-10 text-success', 'Hadir Tepat'],
                                'late'    => ['bg-warning text-dark', 'Terlambat'],
                                'permit'  => ['bg-info bg-opacity-10 text-info', 'Izin'],
                                'sick'    => ['bg-primary bg-opacity-10 text-primary', 'Sakit'],
                                'absent'  => ['bg-danger bg-opacity-10 text-danger', 'Alpha'],
                            ];
                            [$cls, $lbl] = $badgeMap[$a['status']] ?? ['bg-secondary', $a['status']];
                            $lateMin     = (int) ($a['late_minutes'] ?? 0);
                            $matchScore  = $a['face_match_score'] !== null ? number_format((float) $a['face_match_score'], 1) . '%' : null;
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($a['employee_name']) ?></div>
                                <small class="text-muted"><?= esc($a['position']) ?> · Jadwal <?= esc(substr((string) $a['shift_start'], 0, 5)) ?></small>
                            </td>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (! empty($a['check_in_photo'])): ?>
                                        <img src="<?= esc(media_url($a['check_in_photo'])) ?>" alt="Bukti Masuk" class="att-thumb js-preview-photo"
                                             data-src="<?= esc(media_url($a['check_in_photo'])) ?>"
                                             data-caption="<?= esc($a['employee_name']) ?> — Scan Masuk <?= esc(substr((string) $a['check_in'], 0, 5)) ?> WIB">
                                    <?php endif; ?>
                                    <span class="fw-bold"><?= $a['check_in'] ? esc(substr((string) $a['check_in'], 0, 5)) . ' WIB' : '-' ?></span>
                                </div>
                            </td>
                            <td class="small">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (! empty($a['check_out_photo'])): ?>
                                        <img src="<?= esc(media_url($a['check_out_photo'])) ?>" alt="Bukti Pulang" class="att-thumb js-preview-photo"
                                             data-src="<?= esc(media_url($a['check_out_photo'])) ?>"
                                             data-caption="<?= esc($a['employee_name']) ?> — Scan Pulang <?= esc(substr((string) $a['check_out'], 0, 5)) ?> WIB">
                                    <?php endif; ?>
                                    <span><?= $a['check_out'] ? esc(substr((string) $a['check_out'], 0, 5)) . ' WIB' : '<span class="text-muted">Belum pulang</span>' ?></span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $cls ?> rounded-pill px-3"><?= esc($lbl) ?></span>
                            </td>
                            <td class="text-center small">
                                <?php if ($lateMin > 0): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-2 fw-bold">
                                        +<?= $lateMin ?> menit
                                    </span>
                                <?php else: ?>
                                    <span class="text-success small"><i class="bi bi-check-lg"></i> Tepat</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center pe-4 small">
                                <span class="badge bg-dark text-warning rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-person-bounding-box me-1"></i>Scan Wajah<?= $matchScore ? ' · ' . $matchScore : '' ?>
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

<!-- MODAL PREVIEW FOTO BUKTI SCAN -->
<div class="modal fade" id="photoPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold small" id="photoPreviewCaption">Bukti Scan Wajah</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 text-center bg-dark">
                <img id="photoPreviewImg" src="" alt="Bukti Scan Wajah" class="img-fluid rounded-3">
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js"></script>
<script>
(function () {
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model/';
    const SCAN_URL  = '<?= base_url('admin/employees/attendance/face-scan') ?>';

    const videoEl     = document.getElementById('attVideo');
    const overlayEl   = document.getElementById('attOverlay');
    const statusBadge = document.getElementById('camStatusBadge');
    const btnScan     = document.getElementById('btnScanNow');
    const btnToggle   = document.getElementById('btnToggleCam');
    const autoToggle  = document.getElementById('autoScanToggle');
    const resultBox   = document.getElementById('scanResultBox');
    const clockBadge  = document.getElementById('liveClockBadge');

    let selectedMode  = 'auto';
    let modelsLoaded  = false;
    let stream        = null;
    let detectTimer   = null;
    let isScanning    = false;
    let stableFrames  = 0;
    let lastAutoAt    = 0;

    // Live WIB-style clock
    setInterval(() => {
        const now = new Date();
        if (clockBadge) {
            clockBadge.textContent = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
        }
    }, 1000);

    // Photo thumbnail lightbox preview
    document.querySelectorAll('.js-preview-photo').forEach(img => {
        img.addEventListener('click', function () {
            document.getElementById('photoPreviewImg').src = this.dataset.src;
            document.getElementById('photoPreviewCaption').textContent = this.dataset.caption || 'Bukti Scan Wajah';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('photoPreviewModal')).show();
        });
    });

    // Scan mode buttons
    document.querySelectorAll('#scanModeGroup .scan-mode-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#scanModeGroup .scan-mode-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            selectedMode = this.dataset.mode || 'auto';
        });
    });

    function setCamStatus(html, cls = 'bg-dark bg-opacity-75 text-warning') {
        statusBadge.className = 'badge px-3 py-2 rounded-pill ' + cls;
        statusBadge.innerHTML = html;
    }

    function syncCsrf(newHash) {
        if (!newHash) return;
        const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.content || 'csrf_test_name';
        const meta = document.querySelector('meta[name="csrf-token-hash"]');
        if (meta) meta.content = newHash;
        document.querySelectorAll(`input[name="${csrfName}"]`).forEach(inp => { inp.value = newHash; });
    }

    function showResult(ok, payload) {
        resultBox.classList.remove('d-none');
        if (ok) {
            const isLate = Number(payload.late_minutes || 0) > 0 && payload.action === 'check_in';
            const badgeHtml = payload.action === 'check_out'
                ? '<span class="badge bg-info text-dark rounded-pill">PULANG</span>'
                : (isLate
                    ? `<span class="badge bg-warning text-dark rounded-pill">TERLAMBAT ${Number(payload.late_minutes)} MENIT</span>`
                    : '<span class="badge bg-success rounded-pill">TEPAT WAKTU</span>');

            resultBox.className = 'rounded-4 p-3 border ' + (isLate ? 'border-warning bg-warning bg-opacity-10' : 'border-success bg-success bg-opacity-10');
            resultBox.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    ${payload.photo_url ? `<img src="${escapeHtml(payload.photo_url)}" class="rounded-3 border border-light" style="width: 58px; height: 58px; object-fit: cover;">` : ''}
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <strong class="text-white">${escapeHtml(payload.employee_name)}</strong>
                            ${badgeHtml}
                            <span class="badge bg-dark text-warning rounded-pill">Cocok ${escapeHtml(String(payload.match_score))}%</span>
                        </div>
                        <div class="small text-white-50">${escapeHtml(payload.message)}</div>
                    </div>
                </div>
            `;
        } else {
            resultBox.className = 'rounded-4 p-3 border border-danger bg-danger bg-opacity-10 text-white small';
            resultBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>${escapeHtml(payload.message || 'Gagal memverifikasi wajah.')}`;
        }
    }

    async function loadModels() {
        if (modelsLoaded) return;
        if (typeof faceapi === 'undefined') {
            throw new Error('Library AI wajah tidak dapat dimuat. Periksa koneksi internet Anda.');
        }
        setCamStatus('<span class="spinner-border spinner-border-sm me-1"></span> Memuat model AI pengenalan wajah...');
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
        ]);
        modelsLoaded = true;
    }

    function stopCamera() {
        if (detectTimer) {
            clearInterval(detectTimer);
            detectTimer = null;
        }
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
        videoEl.srcObject = null;
        const ctx = overlayEl.getContext('2d');
        if (ctx) ctx.clearRect(0, 0, overlayEl.width, overlayEl.height);
        btnScan.disabled = true;
        btnToggle.innerHTML = '<i class="bi bi-camera-video me-1"></i> Aktifkan Kamera';
        setCamStatus('<i class="bi bi-pause-circle me-1"></i> Kamera dijeda', 'bg-secondary text-white');
    }

    async function startCamera() {
        try {
            await loadModels();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Browser tidak mendukung akses kamera atau koneksi tidak aman (gunakan localhost/HTTPS).');
            }
            setCamStatus('<span class="spinner-border spinner-border-sm me-1"></span> Mengaktifkan kamera...');
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });
            videoEl.srcObject = stream;
            await new Promise(resolve => {
                videoEl.onloadedmetadata = () => {
                    videoEl.play();
                    resolve();
                };
            });

            overlayEl.width = videoEl.videoWidth || 640;
            overlayEl.height = videoEl.videoHeight || 480;
            const ctx = overlayEl.getContext('2d');
            const detOpts = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

            btnToggle.innerHTML = '<i class="bi bi-camera-video-off me-1"></i> Jeda Kamera';
            setCamStatus('<i class="bi bi-person-bounding-box me-1"></i> Arahkan wajah ke bingkai...');

            detectTimer = setInterval(async () => {
                if (isScanning || !stream || videoEl.paused || videoEl.ended) return;
                try {
                    const detections = await faceapi.detectAllFaces(videoEl, detOpts);
                    ctx.clearRect(0, 0, overlayEl.width, overlayEl.height);

                    if (detections.length === 1) {
                        const box = detections[0].box;
                        const mirroredX = overlayEl.width - box.x - box.width;
                        ctx.strokeStyle = '#d4af37';
                        ctx.lineWidth = 3;
                        ctx.strokeRect(mirroredX, box.y, box.width, box.height);

                        btnScan.disabled = false;
                        stableFrames++;

                        if (autoToggle.checked) {
                            const sinceLast = Date.now() - lastAutoAt;
                            if (stableFrames >= 4 && sinceLast > 4500) {
                                stableFrames = 0;
                                lastAutoAt = Date.now();
                                performFaceScan();
                                return;
                            }
                            setCamStatus('<i class="bi bi-broadcast me-1"></i> Wajah terdeteksi — Auto-Scan aktif...', 'bg-success text-white');
                        } else {
                            setCamStatus('<i class="bi bi-check-circle-fill me-1"></i> Wajah terdeteksi! Klik tombol Scan Wajah', 'bg-success text-white');
                        }
                    } else if (detections.length > 1) {
                        stableFrames = 0;
                        btnScan.disabled = true;
                        setCamStatus('<i class="bi bi-exclamation-triangle me-1"></i> Pastikan hanya 1 wajah di kamera', 'bg-warning text-dark');
                    } else {
                        stableFrames = 0;
                        btnScan.disabled = true;
                        setCamStatus('<i class="bi bi-search me-1"></i> Menunggu wajah di depan kamera...', 'bg-dark bg-opacity-75 text-warning');
                    }
                } catch (e) {
                    // ignore transient frame error
                }
            }, 350);
        } catch (err) {
            setCamStatus('<i class="bi bi-x-circle me-1"></i> Kamera gagal aktif', 'bg-danger text-white');
            showResult(false, { message: err.message || 'Izin kamera ditolak atau kamera tidak ditemukan.' });
        }
    }

    async function performFaceScan() {
        if (isScanning || !stream) return;
        isScanning = true;
        btnScan.disabled = true;
        setCamStatus('<span class="spinner-border spinner-border-sm me-1"></span> Mengenali wajah &amp; mencocokkan biometrik...', 'bg-primary text-white');

        try {
            const detOpts = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
            const det = await faceapi
                .detectSingleFace(videoEl, detOpts)
                .withFaceLandmarks(true)
                .withFaceDescriptor();

            if (!det || !det.descriptor) {
                throw new Error('Wajah tidak terlihat jelas saat pemindaian. Tetap menghadap kamera lalu coba lagi.');
            }

            // Capture snapshot photo proof
            const snapCanvas = document.createElement('canvas');
            snapCanvas.width = 360;
            snapCanvas.height = 270;
            const sCtx = snapCanvas.getContext('2d');
            sCtx.translate(snapCanvas.width, 0);
            sCtx.scale(-1, 1);
            sCtx.drawImage(videoEl, 0, 0, snapCanvas.width, snapCanvas.height);
            const photoBase64 = snapCanvas.toDataURL('image/jpeg', 0.80);

            const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.content || 'csrf_test_name';
            const csrfHash = document.querySelector('meta[name="csrf-token-hash"]')?.content || '';

            const body = new URLSearchParams();
            body.append(csrfName, csrfHash);
            body.append('descriptor', JSON.stringify(Array.from(det.descriptor)));
            body.append('photo', photoBase64);
            body.append('mode', selectedMode);

            const res = await fetch(SCAN_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body.toString(),
            });
            const rawText = await res.text();
            let data = null;
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                data = null;
            }
            if (!data) {
                const msg = res.status === 403
                    ? 'Sesi atau token keamanan (CSRF) kedaluwarsa. Silakan muat ulang halaman.'
                    : `Respon server tidak valid (HTTP ${res.status}).`;
                setCamStatus('<i class="bi bi-x-circle me-1"></i> Verifikasi gagal', 'bg-danger text-white');
                showResult(false, { message: msg });
                return;
            }
            if (data.csrf_hash) syncCsrf(data.csrf_hash);

            if (!res.ok || data.status !== 'ok') {
                setCamStatus('<i class="bi bi-x-circle me-1"></i> Verifikasi gagal', 'bg-danger text-white');
                showResult(false, data);
                return;
            }

            setCamStatus('<i class="bi bi-check2-circle me-1"></i> Absensi berhasil tercatat!', 'bg-success text-white');
            showResult(true, data);

            // Refresh attendance log after short delay so user sees confirmation
            setTimeout(() => window.location.reload(), 1600);
        } catch (err) {
            setCamStatus('<i class="bi bi-exclamation-triangle me-1"></i> Scan gagal', 'bg-danger text-white');
            showResult(false, { message: err.message || 'Gagal melakukan pemindaian wajah.' });
        } finally {
            isScanning = false;
            if (stream) btnScan.disabled = false;
        }
    }

    btnScan.addEventListener('click', performFaceScan);
    btnToggle.addEventListener('click', () => {
        if (stream) stopCamera();
        else startCamera();
    });

    // Auto-start camera when opening attendance page
    startCamera();

    window.addEventListener('beforeunload', stopCamera);
})();
</script>
<?= $this->endSection() ?>
