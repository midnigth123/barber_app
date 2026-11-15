<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4 py-3">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Master Pegawai</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>"
                            class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active text-muted" aria-current="page">Master Pegawai</li>
                </ol>
            </nav>
        </div>
        <button type="button" class="btn btn-warning fw-semibold shadow-sm px-3 py-2" data-bs-toggle="modal"
            data-bs-target="#addModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pegawai
        </button>
    </div>

    <!-- Alert Notifikasi Flashdata -->
    <?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?= session()->getFlashdata('success'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <!-- Card Tabel Data -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-dark text-white py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-person-badge-fill text-warning me-2"></i> Daftar Pegawai Barber
            </h6>
            <span class="badge bg-warning text-dark px-2 py-1">Total: <?= count($employees); ?> Orang</span>
        </div>
        <div class="card-body bg-white p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-secondary text-uppercase fs-7">
                        <tr>
                            <th class="py-3 px-3 rounded-start">No</th>
                            <th class="py-3">Nama Pegawai</th>
                            <th class="py-3">Jabatan</th>
                            <th class="py-3">No. Telepon</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="py-3 text-end px-3 rounded-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($employees)): ?>
                        <?php $no = 1; foreach ($employees as $emp): ?>
                        <tr>
                            <td class="fw-semibold px-3"><?= $no++; ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?= esc($emp['name']); ?></div>
                            </td>
                            <td><span class="text-secondary"><?= esc($emp['position']); ?></span></td>
                            <td><span class="text-secondary"><?= esc($emp['phone']); ?></span></td>
                            <td class="text-center">
                                <?php if ($emp['status'] == 'active'): ?>
                                <span
                                    class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Aktif</span>
                                <?php else: ?>
                                <span
                                    class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end px-3">
                                <!-- Tombol Trigger Edit Modal -->
                                <button type="button" class="btn btn-sm btn-outline-primary px-2 py-1 me-1"
                                    data-bs-toggle="modal" data-bs-target="#editModal" data-id="<?= $emp['id']; ?>"
                                    data-name="<?= esc($emp['name']); ?>" data-position="<?= esc($emp['position']); ?>"
                                    data-phone="<?= esc($emp['phone']); ?>" data-status="<?= $emp['status']; ?>"
                                    title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <!-- Tombol Trigger Hapus Modal -->
                                <button type="button" class="btn btn-sm btn-outline-danger px-2 py-1"
                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                    data-url="<?= base_url('admin/employees/delete/' . $emp['id']); ?>" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted fst-italic">Belum ada data pegawai yang
                                tersedia.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL TAMBAH PEGAWAI ================= -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="<?= base_url('admin/employees/store') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="addModalLabel"><i class="bi bi-person-plus text-warning me-2"></i>
                        Tambah Pegawai Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pegawai</label>
                        <input type="text" class="form-control" name="name" placeholder="Contoh: Rian Barber" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jabatan / Posisi</label>
                        <input type="text" class="form-control" name="position"
                            placeholder="Contoh: Senior Barber / Kasir" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">No. Telepon</label>
                        <input type="text" class="form-control" name="phone" placeholder="Contoh: 08123456789" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select class="form-select" name="status">
                            <option value="active">Aktif</option>
                            <option value="inactive">Non-Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning px-4 fw-semibold">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL EDIT PEGAWAI ================= -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="formEdit" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square text-warning me-2"></i>
                        Edit Data Pegawai</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pegawai</label>
                        <input type="text" class="form-control" id="edit-name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jabatan / Posisi</label>
                        <input type="text" class="form-control" id="edit-position" name="position" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">No. Telepon</label>
                        <input type="text" class="form-control" id="edit-phone" name="phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select class="form-select" id="edit-status" name="status">
                            <option value="active">Aktif</option>
                            <option value="inactive">Non-Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">Perbarui Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL ALERT KONFIRMASI HAPUS ================= -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center p-3">
            <div class="modal-body">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-triangle-fill display-4"></i>
                </div>
                <h5 class="fw-bold mb-2">Hapus Data?</h5>
                <p class="text-muted small mb-4">Data pegawai ini akan dihapus secara permanen dari sistem.</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <a id="btnDeleteConfirm" href="#" class="btn btn-danger btn-sm px-3 fw-semibold">Ya, Hapus</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script JavaScript untuk Handler Modal Edit & Delete -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Script untuk Modal Edit
    const editModal = document.getElementById('editModal');
    editModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const id = button.getAttribute('data-id');
        const name = button.getAttribute('data-name');
        const position = button.getAttribute('data-position');
        const phone = button.getAttribute('data-phone');
        const status = button.getAttribute('data-status');

        const formEdit = document.getElementById('formEdit');
        formEdit.action = '<?= base_url('admin/employees/update/') ?>/' + id;

        document.getElementById('edit-name').value = name;
        document.getElementById('edit-position').value = position;
        document.getElementById('edit-phone').value = phone;
        document.getElementById('edit-status').value = status;
    });

    // Script untuk Modal Hapus
    const deleteModal = document.getElementById('deleteModal');
    deleteModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const url = button.getAttribute('data-url');

        const btnDeleteConfirm = document.getElementById('btnDeleteConfirm');
        btnDeleteConfirm.setAttribute('href', url);
    });
});
</script>
<?= $this->endSection() ?>