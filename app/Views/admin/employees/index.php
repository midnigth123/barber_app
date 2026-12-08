<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Data Pegawai & Skema Penggajian</h5>
        <p class="text-muted small mb-0">Kelola profil pegawai, tautkan ke akun login, atur gaji pokok, tunjangan, jam masuk, potongan telat/alpha, dan tarif lembur.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addEmpModal">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pegawai
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data pegawai. Klik "Tambah Pegawai" untuk mulai mencatat absensi & penggajian.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pegawai & Akun</th>
                            <th>Jabatan & Jam Kerja</th>
                            <th class="text-center">Biometrik Wajah</th>
                            <th class="text-end">Gaji Pokok + Tunj.</th>
                            <th class="text-end">Lembur / Potongan</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $e): ?>
                        <?php
                            $active       = (int) $e['is_active'] === 1;
                            $hasFace      = ! empty($e['has_face']) || ! empty($e['face_descriptor']);
                            $facePhotoUrl = ! empty($e['face_photo']) ? media_url($e['face_photo']) : '';
                        ?>
                        <tr class="<?= $active ? '' : 'table-light text-muted' ?>">
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($e['name']) ?></div>
                                <small class="text-muted">
                                    <?= esc($e['employee_code']) ?>
                                    <?php if (! empty($e['username'])): ?>
                                        · <span class="text-dark fw-semibold">@<?= esc($e['username']) ?></span>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($e['position']) ?></div>
                                <small class="text-muted">
                                    Shift: <?= esc(substr((string) $e['shift_start'], 0, 5)) ?> - <?= esc(substr((string) $e['shift_end'], 0, 5)) ?>
                                </small>
                            </td>
                            <td class="text-center">
                                <?php if ($hasFace): ?>
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <?php if ($facePhotoUrl !== ''): ?>
                                            <img src="<?= esc($facePhotoUrl) ?>" alt="Wajah <?= esc($e['name']) ?>" class="rounded-circle border" style="width: 34px; height: 34px; object-fit: cover;">
                                        <?php endif; ?>
                                        <div class="text-start lh-sm">
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill" style="font-size: 0.68rem;">
                                                <i class="bi bi-person-bounding-box me-1"></i>Terdaftar
                                            </span>
                                            <?php if (! empty($e['face_enrolled_at'])): ?>
                                            <div class="text-muted" style="font-size: 0.66rem;"><?= esc(date('d/m/Y', strtotime($e['face_enrolled_at']))) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-25 text-dark rounded-pill" style="font-size: 0.7rem;">
                                        <i class="bi bi-exclamation-circle me-1"></i>Belum Daftar
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end small">
                                <div class="fw-bold">Rp <?= number_format((float) $e['base_salary'], 0, ',', '.') ?></div>
                                <?php if ((float) $e['allowance'] > 0): ?>
                                    <small class="text-success">+ Tunj. Rp <?= number_format((float) $e['allowance'], 0, ',', '.') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end small text-muted">
                                <div>Lembur: Rp <?= number_format((float) $e['overtime_rate_per_hour'], 0, ',', '.') ?>/jam</div>
                                <small>Telat: Rp <?= number_format((float) $e['late_penalty_per_day'], 0, ',', '.') ?> · Alpha: Rp <?= number_format((float) $e['absent_penalty_per_day'], 0, ',', '.') ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $active ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-25 text-secondary' ?>">
                                    <?= $active ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                <button type="button" class="btn btn-sm <?= $hasFace ? 'btn-outline-success' : 'btn-gold' ?> btn-enroll-face"
                                    data-id="<?= (int) $e['id'] ?>"
                                    data-name="<?= esc($e['name']) ?>"
                                    data-position="<?= esc($e['position']) ?>"
                                    data-has-face="<?= $hasFace ? '1' : '0' ?>"
                                    title="<?= $hasFace ? 'Perbarui Data Wajah' : 'Daftarkan Wajah untuk Absensi' ?>">
                                    <i class="bi bi-person-bounding-box"></i> <?= $hasFace ? 'Ubah Wajah' : 'Daftar Wajah' ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-emp"
                                    data-id="<?= (int) $e['id'] ?>"
                                    data-user-id="<?= (int) ($e['user_id'] ?? 0) ?>"
                                    data-name="<?= esc($e['name']) ?>"
                                    data-position="<?= esc($e['position']) ?>"
                                    data-phone="<?= esc($e['phone'] ?? '') ?>"
                                    data-join-date="<?= esc($e['join_date'] ?? '') ?>"
                                    data-base="<?= round((float) $e['base_salary'], 2) ?>"
                                    data-allowance="<?= round((float) $e['allowance'], 2) ?>"
                                    data-shift-start="<?= esc(substr((string) $e['shift_start'], 0, 5)) ?>"
                                    data-shift-end="<?= esc(substr((string) $e['shift_end'], 0, 5)) ?>"
                                    data-late="<?= round((float) $e['late_penalty_per_day'], 2) ?>"
                                    data-absent="<?= round((float) $e['absent_penalty_per_day'], 2) ?>"
                                    data-overtime="<?= round((float) $e['overtime_rate_per_hour'], 2) ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <form action="<?= base_url('admin/employees/delete/' . (int) $e['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $active ? 'Nonaktifkan pegawai ini?' : 'Aktifkan kembali pegawai ini?' ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm <?= $active ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                        <i class="bi <?= $active ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                    </button>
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

<!-- MODAL TAMBAH PEGAWAI -->
<div class="modal fade" id="addEmpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Data Pegawai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/employees/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tautkan Akun Login (Opsional)</label>
                            <select name="user_id" class="form-select">
                                <option value="">-- Tidak Ditautkan --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>"><?= esc($u['name']) ?> (@<?= esc($u['username']) ?> · <?= esc($u['role']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small">Tautkan agar pegawai bisa absen mandiri & komisi POS otomatis masuk slip gaji.</div>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Jabatan *</label>
                            <input type="text" name="position" class="form-control" value="Kapster / Barber" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanggal Bergabung</label>
                            <input type="date" name="join_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Gaji Pokok (Rp) *</label>
                            <input type="number" name="base_salary" class="form-control" min="0" step="10000" value="2000000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tunjangan Tetap (Rp)</label>
                            <input type="number" name="allowance" class="form-control" min="0" step="10000" value="0">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Jam Masuk</label>
                            <input type="time" name="shift_start" class="form-control" value="09:00">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Jam Pulang</label>
                            <input type="time" name="shift_end" class="form-control" value="18:00">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif Lembur / Jam (Rp)</label>
                            <input type="number" name="overtime_rate_per_hour" class="form-control" min="0" step="1000" value="20000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Potongan Telat / Hari (Rp)</label>
                            <input type="number" name="late_penalty_per_day" class="form-control" min="0" step="1000" value="10000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Potongan Alpha / Hari (Rp)</label>
                            <input type="number" name="absent_penalty_per_day" class="form-control" min="0" step="5000" value="50000">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Pegawai</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT PEGAWAI -->
<div class="modal fade" id="editEmpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Data Pegawai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editEmpForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap *</label>
                            <input type="text" name="name" id="edEmpName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tautkan Akun Login</label>
                            <select name="user_id" id="edEmpUser" class="form-select">
                                <option value="">-- Tidak Ditautkan --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>"><?= esc($u['name']) ?> (@<?= esc($u['username']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Jabatan *</label>
                            <input type="text" name="position" id="edEmpPos" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="phone" id="edEmpPhone" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tanggal Bergabung</label>
                            <input type="date" name="join_date" id="edEmpJoin" class="form-control">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Gaji Pokok (Rp) *</label>
                            <input type="number" name="base_salary" id="edEmpBase" class="form-control" min="0" step="10000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tunjangan Tetap (Rp)</label>
                            <input type="number" name="allowance" id="edEmpAllow" class="form-control" min="0" step="10000">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Jam Masuk</label>
                            <input type="time" name="shift_start" id="edEmpStart" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Jam Pulang</label>
                            <input type="time" name="shift_end" id="edEmpEnd" class="form-control">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif Lembur / Jam (Rp)</label>
                            <input type="number" name="overtime_rate_per_hour" id="edEmpOt" class="form-control" min="0" step="1000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Potongan Telat / Hari (Rp)</label>
                            <input type="number" name="late_penalty_per_day" id="edEmpLate" class="form-control" min="0" step="1000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Potongan Alpha / Hari (Rp)</label>
                            <input type="number" name="absent_penalty_per_day" id="edEmpAbsent" class="form-control" min="0" step="5000">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL DAFTAR WAJAH PEGAWAI -->
<div class="modal fade" id="enrollFaceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 text-white" style="background: linear-gradient(135deg, #111111, #262626);">
                <div>
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="bi bi-person-bounding-box text-warning me-2"></i>Pendaftaran Wajah Pegawai
                    </h6>
                    <small class="text-white-50" id="enrollEmpSubtitle">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="position-relative rounded-4 overflow-hidden bg-dark mb-3" style="aspect-ratio: 4/3;">
                    <video id="enrollVideo" autoplay muted playsinline class="w-100 h-100" style="object-fit: cover; transform: scaleX(-1);"></video>
                    <canvas id="enrollOverlay" class="position-absolute top-0 start-0 w-100 h-100" style="pointer-events: none;"></canvas>
                    <div class="position-absolute bottom-0 start-0 end-0 p-2 text-center" style="background: linear-gradient(transparent, rgba(0,0,0,0.75));">
                        <span id="enrollStatusBadge" class="badge bg-dark bg-opacity-75 text-warning px-3 py-2 rounded-pill">
                            <span class="spinner-border spinner-border-sm me-1"></span> Menyiapkan kamera &amp; AI wajah...
                        </span>
                    </div>
                </div>

                <div id="enrollFeedback" class="alert d-none small rounded-3 py-2 mb-3"></div>

                <div class="small text-muted mb-3">
                    <i class="bi bi-lightbulb text-warning me-1"></i>
                    Pastikan hanya <strong>1 wajah</strong> terlihat jelas di kamera dengan pencahayaan cukup. Sistem akan mengambil 3 sampel cepat agar pengenalan lebih akurat.
                </div>

                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <form id="resetFaceForm" method="post" class="m-0 d-none" onsubmit="return confirm('Hapus data biometrik wajah pegawai ini?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash3 me-1"></i> Hapus Wajah
                        </button>
                    </form>
                    <div class="d-flex gap-2 ms-auto">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-dark-gold btn-sm px-3" id="btnCaptureFace" disabled>
                            <i class="bi bi-camera-fill me-1"></i> Ambil &amp; Simpan Wajah
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js"></script>
<script>
    document.querySelectorAll('.btn-edit-emp').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editEmpForm').action = '<?= base_url('admin/employees/update') ?>/' + this.dataset.id;
            document.getElementById('edEmpName').value = this.dataset.name;
            document.getElementById('edEmpUser').value = this.dataset.userId === '0' ? '' : this.dataset.userId;
            document.getElementById('edEmpPos').value = this.dataset.position;
            document.getElementById('edEmpPhone').value = this.dataset.phone;
            document.getElementById('edEmpJoin').value = this.dataset.joinDate;
            document.getElementById('edEmpBase').value = this.dataset.base;
            document.getElementById('edEmpAllow').value = this.dataset.allowance;
            document.getElementById('edEmpStart').value = this.dataset.shiftStart;
            document.getElementById('edEmpEnd').value = this.dataset.shiftEnd;
            document.getElementById('edEmpOt').value = this.dataset.overtime;
            document.getElementById('edEmpLate').value = this.dataset.late;
            document.getElementById('edEmpAbsent').value = this.dataset.absent;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editEmpModal')).show();
        });
    });

    // Face Enrollment Logic
    (function () {
        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model/';
        const modalEl = document.getElementById('enrollFaceModal');
        const videoEl = document.getElementById('enrollVideo');
        const overlayEl = document.getElementById('enrollOverlay');
        const statusBadge = document.getElementById('enrollStatusBadge');
        const feedbackEl = document.getElementById('enrollFeedback');
        const btnCapture = document.getElementById('btnCaptureFace');
        const resetForm = document.getElementById('resetFaceForm');
        const subtitleEl = document.getElementById('enrollEmpSubtitle');

        let modelsLoaded = false;
        let stream = null;
        let detectTimer = null;
        let activeEmpId = null;
        let isSaving = false;

        function setStatus(html, cls = 'bg-dark bg-opacity-75 text-warning') {
            statusBadge.className = 'badge px-3 py-2 rounded-pill ' + cls;
            statusBadge.innerHTML = html;
        }

        function showFeedback(type, msg) {
            feedbackEl.className = 'alert small rounded-3 py-2 mb-3 alert-' + type;
            feedbackEl.textContent = msg;
        }

        function syncCsrf(newHash) {
            if (!newHash) return;
            const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.content || 'csrf_test_name';
            const meta = document.querySelector('meta[name="csrf-token-hash"]');
            if (meta) meta.content = newHash;
            document.querySelectorAll(`input[name="${csrfName}"]`).forEach(inp => { inp.value = newHash; });
        }

        async function loadModels() {
            if (modelsLoaded) return;
            if (typeof faceapi === 'undefined') {
                throw new Error('Library AI wajah gagal dimuat. Pastikan koneksi internet aktif.');
            }
            setStatus('<span class="spinner-border spinner-border-sm me-1"></span> Memuat model AI wajah (pertama kali)...');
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
            if (videoEl) videoEl.srcObject = null;
            const ctx = overlayEl.getContext('2d');
            if (ctx) ctx.clearRect(0, 0, overlayEl.width, overlayEl.height);
            btnCapture.disabled = true;
        }

        async function startCamera() {
            feedbackEl.classList.add('d-none');
            btnCapture.disabled = true;

            try {
                await loadModels();
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    throw new Error('Browser tidak mendukung akses kamera atau halaman bukan HTTPS/localhost.');
                }
                setStatus('<span class="spinner-border spinner-border-sm me-1"></span> Membuka kamera...');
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

                setStatus('<i class="bi bi-camera-video me-1"></i> Arahkan wajah ke kamera...');
                detectTimer = setInterval(async () => {
                    if (isSaving || videoEl.paused || videoEl.ended) return;
                    try {
                        const detections = await faceapi.detectAllFaces(videoEl, detOpts);
                        ctx.clearRect(0, 0, overlayEl.width, overlayEl.height);
                        if (detections.length === 1) {
                            const box = detections[0].box;
                            // Mirror X coordinate to match mirrored video
                            const mirroredX = overlayEl.width - box.x - box.width;
                            ctx.strokeStyle = '#22c55e';
                            ctx.lineWidth = 3;
                            ctx.strokeRect(mirroredX, box.y, box.width, box.height);
                            setStatus('<i class="bi bi-check-circle-fill me-1"></i> Wajah terdeteksi! Klik Ambil &amp; Simpan', 'bg-success text-white');
                            btnCapture.disabled = false;
                        } else if (detections.length > 1) {
                            setStatus('<i class="bi bi-exclamation-triangle me-1"></i> Terdeteksi lebih dari 1 wajah', 'bg-warning text-dark');
                            btnCapture.disabled = true;
                        } else {
                            setStatus('<i class="bi bi-search me-1"></i> Wajah belum terlihat di kamera...', 'bg-dark bg-opacity-75 text-warning');
                            btnCapture.disabled = true;
                        }
                    } catch (e) {
                        // ignore frame drop
                    }
                }, 350);
            } catch (err) {
                setStatus('<i class="bi bi-x-circle me-1"></i> Kamera gagal aktif', 'bg-danger text-white');
                showFeedback('danger', err.message || 'Gagal membuka kamera. Pastikan izin kamera diizinkan di browser.');
            }
        }

        document.querySelectorAll('.btn-enroll-face').forEach(btn => {
            btn.addEventListener('click', function () {
                activeEmpId = this.dataset.id;
                subtitleEl.textContent = this.dataset.name + ' · ' + this.dataset.position;
                if (this.dataset.hasFace === '1') {
                    resetForm.action = '<?= base_url('admin/employees/face/reset') ?>/' + activeEmpId;
                    resetForm.classList.remove('d-none');
                } else {
                    resetForm.classList.add('d-none');
                }
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        });

        modalEl.addEventListener('shown.bs.modal', startCamera);
        modalEl.addEventListener('hidden.bs.modal', stopCamera);

        btnCapture.addEventListener('click', async function () {
            if (!activeEmpId || isSaving) return;
            isSaving = true;
            btnCapture.disabled = true;
            feedbackEl.classList.add('d-none');

            try {
                const detOpts = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
                const samples = [];
                for (let s = 1; s <= 3; s++) {
                    setStatus(`<span class="spinner-border spinner-border-sm me-1"></span> Memindai sampel wajah (${s}/3)...`, 'bg-primary text-white');
                    const det = await faceapi
                        .detectSingleFace(videoEl, detOpts)
                        .withFaceLandmarks(true)
                        .withFaceDescriptor();
                    if (!det || !det.descriptor) {
                        throw new Error('Wajah hilang saat pemindaian sampel ke-' + s + '. Tetap hadap kamera dan coba lagi.');
                    }
                    samples.push(Array.from(det.descriptor));
                    await new Promise(r => setTimeout(r, 220));
                }

                // Average the 3 128-D descriptors for higher recognition accuracy
                const avgDescriptor = new Array(128).fill(0);
                for (let i = 0; i < 128; i++) {
                    avgDescriptor[i] = Number(((samples[0][i] + samples[1][i] + samples[2][i]) / 3).toFixed(6));
                }

                // Capture clean JPEG reference photo
                const snapCanvas = document.createElement('canvas');
                snapCanvas.width = 360;
                snapCanvas.height = 270;
                const sCtx = snapCanvas.getContext('2d');
                sCtx.translate(snapCanvas.width, 0);
                sCtx.scale(-1, 1);
                sCtx.drawImage(videoEl, 0, 0, snapCanvas.width, snapCanvas.height);
                const photoBase64 = snapCanvas.toDataURL('image/jpeg', 0.82);

                setStatus('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan biometrik wajah...', 'bg-dark text-warning');
                const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.content || 'csrf_test_name';
                const csrfHash = document.querySelector('meta[name="csrf-token-hash"]')?.content || '';

                const body = new URLSearchParams();
                body.append(csrfName, csrfHash);
                body.append('descriptor', JSON.stringify(avgDescriptor));
                body.append('photo', photoBase64);

                const res = await fetch('<?= base_url('admin/employees/face/enroll') ?>/' + activeEmpId, {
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
                    throw new Error(res.status === 403
                        ? 'Sesi atau token keamanan (CSRF) kedaluwarsa. Silakan muat ulang halaman.'
                        : `Respon server tidak valid (HTTP ${res.status}).`);
                }
                if (data.csrf_hash) syncCsrf(data.csrf_hash);

                if (!res.ok || data.status !== 'ok') {
                    throw new Error(data.message || 'Gagal menyimpan data wajah.');
                }

                setStatus('<i class="bi bi-check2-circle me-1"></i> Wajah berhasil didaftarkan!', 'bg-success text-white');
                showFeedback('success', data.message);
                setTimeout(() => window.location.reload(), 900);
            } catch (err) {
                setStatus('<i class="bi bi-exclamation-triangle me-1"></i> Pemindaian gagal, coba lagi', 'bg-danger text-white');
                showFeedback('danger', err.message || 'Terjadi kesalahan saat mendaftarkan wajah.');
                btnCapture.disabled = false;
            } finally {
                isSaving = false;
            }
        });
    })();
</script>
<?= $this->endSection() ?>
