<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Manajemen Pengguna & Kapster</h5>
        <p class="text-muted small mb-0">Kelola akun Administrator, Kasir, dan Kapster/Barber. Akun ber-role Barber otomatis muncul sebagai pilihan kapster di POS & Antrean.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Nama & Username</th>
                        <th>Email</th>
                        <th class="text-center">Role</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <?php
                        $active    = (int) $u['is_active'] === 1;
                        $roleBadge = match (strtolower((string) $u['role'])) {
                            'admin'   => 'bg-dark text-warning',
                            'cashier' => 'bg-primary bg-opacity-10 text-primary',
                            default   => 'bg-info bg-opacity-10 text-info',
                        };
                    ?>
                    <tr class="<?= $active ? '' : 'table-light text-muted' ?>">
                        <td class="ps-4">
                            <div class="fw-bold small"><?= esc($u['name']) ?></div>
                            <small class="text-muted">@<?= esc($u['username']) ?></small>
                        </td>
                        <td class="small text-muted"><?= esc($u['email'] ?: '-') ?></td>
                        <td class="text-center">
                            <span class="badge <?= $roleBadge ?> rounded-pill px-3 text-uppercase"><?= esc($u['role']) ?></span>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $active ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' ?>">
                                <?= $active ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <button type="button" class="btn btn-sm btn-outline-dark btn-edit-user"
                                data-id="<?= (int) $u['id'] ?>"
                                data-name="<?= esc($u['name']) ?>"
                                data-username="<?= esc($u['username']) ?>"
                                data-email="<?= esc($u['email'] ?? '') ?>"
                                data-role="<?= esc($u['role']) ?>">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>
                            <form action="<?= base_url('admin/users/delete/' . (int) $u['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $active ? 'Nonaktifkan pengguna ini?' : 'Aktifkan kembali pengguna ini?' ?>')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm <?= $active ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $active ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="bi <?= $active ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH USER -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/users/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Username *</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role *</label>
                            <select name="role" class="form-select" required>
                                <option value="barber">Barber / Kapster</option>
                                <option value="cashier">Kasir (Cashier)</option>
                                <option value="admin">Admin / Owner</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (Opsional)</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Kata Sandi (min. 6 karakter) *</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT USER -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editUserForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap *</label>
                        <input type="text" name="name" id="editUserName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Username *</label>
                            <input type="text" name="username" id="editUserUsername" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Role *</label>
                            <select name="role" id="editUserRole" class="form-select" required>
                                <option value="barber">Barber / Kapster</option>
                                <option value="cashier">Kasir (Cashier)</option>
                                <option value="admin">Admin / Owner</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (Opsional)</label>
                        <input type="email" name="email" id="editUserEmail" class="form-control">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Kata Sandi Baru (Kosongkan jika tidak diganti)</label>
                        <input type="password" name="password" class="form-control" minlength="6">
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-edit-user').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editUserForm').action = '<?= base_url('admin/users/update') ?>/' + this.dataset.id;
            document.getElementById('editUserName').value = this.dataset.name;
            document.getElementById('editUserUsername').value = this.dataset.username;
            document.getElementById('editUserEmail').value = this.dataset.email;
            document.getElementById('editUserRole').value = this.dataset.role;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editUserModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
