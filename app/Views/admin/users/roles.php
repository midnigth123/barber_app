<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h5 class="fw-bold mb-1">Kelola Role &amp; Hak Akses (RBAC Granular)</h5>
    <p class="text-muted small mb-0">Sesuaikan izin akses per modul untuk setiap role. Perubahan langsung tersimpan di database tenant dan ditegakkan oleh <code>RoleFilter</code> &amp; menu sidebar.</p>
</div>

<div class="row g-4">
    <?php foreach ($roles as $role): ?>
    <?php
        $isAdmin = $role['name'] === 'admin';
        $perms   = $role['permissions'] ?? [];
        $roleId  = preg_replace('/[^a-z0-9_]/', '', $role['name']);
    ?>
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 d-flex flex-column">
            <div class="card-header bg-dark text-white rounded-top-4 py-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-bold text-warning text-uppercase"><?= esc($role['display_name']) ?></div>
                    <small class="text-white-50">Kode: <code><?= esc($role['name']) ?></code> · <?= $isAdmin ? count($permission_labels) : count($perms) ?>/<?= count($permission_labels) ?> modul</small>
                </div>
                <span class="badge bg-warning text-dark rounded-pill"><?= (int) $role['users_count'] ?> user</span>
            </div>

            <form action="<?= base_url('admin/users/roles/update/' . esc($role['name'])) ?>" method="post" class="d-flex flex-column flex-grow-1" id="roleForm_<?= esc($roleId) ?>">
                <?= csrf_field() ?>
                <div class="card-body flex-grow-1" style="max-height: 560px; overflow-y: auto;">
                    <p class="text-muted small mb-3"><?= esc($role['description']) ?></p>

                    <?php if (! $isAdmin): ?>
                    <div class="d-flex gap-2 mb-3">
                        <button type="button" class="btn btn-outline-dark btn-sm py-0 px-2 js-toggle-all" data-form="roleForm_<?= esc($roleId) ?>" data-checked="1" style="font-size:0.74rem;">Pilih Semua</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-toggle-all" data-form="roleForm_<?= esc($roleId) ?>" data-checked="0" style="font-size:0.74rem;">Minimal (Dashboard)</button>
                    </div>
                    <?php endif; ?>

                    <?php foreach ($permission_groups as $groupTitle => $items): ?>
                    <div class="mb-3">
                        <div class="small fw-bold text-uppercase text-muted border-bottom pb-1 mb-2" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <?= esc($groupTitle) ?>
                        </div>
                        <div class="d-flex flex-column gap-1">
                            <?php foreach ($items as $permKey => $permLabel): ?>
                            <?php $checked = $isAdmin || in_array($permKey, $perms, true); ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox"
                                       name="permissions[]"
                                       value="<?= esc($permKey) ?>"
                                       id="perm_<?= esc($roleId . '_' . $permKey) ?>"
                                       <?= $checked ? 'checked' : '' ?>
                                       <?= ($isAdmin || $permKey === 'dashboard') ? 'disabled' : '' ?>>
                                <label class="form-check-label small" for="perm_<?= esc($roleId . '_' . $permKey) ?>">
                                    <?= esc($permLabel) ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="card-footer bg-white border-0 pb-3 pt-2">
                    <?php if ($isAdmin): ?>
                        <button type="button" class="btn btn-light btn-sm w-100 text-muted" disabled>
                            <i class="bi bi-lock-fill me-1"></i> Akses Penuh Permanen
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-dark-gold btn-sm w-100 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Hak Akses <?= esc(strtoupper($role['name'])) ?>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.js-toggle-all').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = document.getElementById(this.dataset.form);
            const checked = this.dataset.checked === '1';
            if (!form) return;
            form.querySelectorAll('input[type="checkbox"]:not(:disabled)').forEach(cb => {
                cb.checked = checked;
            });
        });
    });
</script>
<?= $this->endSection() ?>
