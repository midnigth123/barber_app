<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">SaaS Multi-Tenant &amp; Multi-Database Control Plane</h5>
        <p class="text-muted small mb-0">Kelola seluruh tenant barbershop. Setiap tenant memiliki <strong>database MySQL terisolasi penuh</strong> (<code>barber_tenant_&lt;slug&gt;</code>) dengan migrasi otomatis.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form action="<?= base_url('admin/tenants/migrate-all') ?>" method="post" onsubmit="return confirm('Jalankan migrasi skema terbaru ke SELURUH database tenant?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-dark btn-sm rounded-3 px-3 py-2">
                <i class="bi bi-database-up me-1"></i> Migrasi Semua Tenant
            </button>
        </form>
        <button type="button" class="btn btn-dark-gold btn-sm rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addTenantModal">
            <i class="bi bi-building-add me-1"></i> Tambah &amp; Provision Tenant
        </button>
    </div>
</div>

<!-- SaaS KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-dark">
            <div class="card-body py-3">
                <div class="text-muted small">Total Tenant / Database</div>
                <h3 class="fw-bold mb-0"><?= (int) ($stats['total'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-success">
            <div class="card-body py-3">
                <div class="text-muted small">Aktif</div>
                <h3 class="fw-bold text-success mb-0"><?= (int) ($stats['active'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-warning">
            <div class="card-body py-3">
                <div class="text-muted small">Trial</div>
                <h3 class="fw-bold text-warning mb-0"><?= (int) ($stats['trial'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-danger">
            <div class="card-body py-3">
                <div class="text-muted small">Suspended</div>
                <h3 class="fw-bold text-danger mb-0"><?= (int) ($stats['suspended'] ?? 0) ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Tenant List -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Barbershop &amp; Slug</th>
                        <th>Database Terisolasi</th>
                        <th class="text-center">Paket &amp; Kuota</th>
                        <th class="text-center">Statistik Live</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenants as $t): ?>
                    <?php
                        $isCurrent = (session()->get('tenant_slug') === $t['slug']);
                        $stBadge   = match ($t['status']) {
                            'active'    => 'bg-success bg-opacity-10 text-success',
                            'trial'     => 'bg-warning text-dark',
                            'suspended' => 'bg-danger bg-opacity-10 text-danger',
                            default     => 'bg-secondary',
                        };
                    ?>
                    <tr class="<?= $isCurrent ? 'table-warning bg-opacity-10' : '' ?>">
                        <td class="ps-4">
                            <div class="fw-bold small">
                                <?= esc($t['name']) ?>
                                <?php if ((int) $t['is_default'] === 1): ?>
                                    <span class="badge bg-dark text-warning ms-1" style="font-size:0.65rem;">LANDLORD / PUSAT</span>
                                <?php endif; ?>
                                <?php if ($isCurrent): ?>
                                    <span class="badge bg-success ms-1" style="font-size:0.65rem;">AKTIF SAAT INI</span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">
                                Slug: <code><?= esc($t['slug']) ?></code> · Owner: <?= esc($t['owner_name'] ?: '-') ?>
                            </small>
                        </td>
                        <td class="small">
                            <div>
                                <i class="bi bi-database-fill <?= $t['db_online'] ? 'text-success' : 'text-danger' ?> me-1"></i>
                                <code><?= esc($t['db_name']) ?></code>
                            </div>
                            <small class="text-muted"><?= esc($t['db_hostname']) ?>:<?= (int) $t['db_port'] ?></small>
                        </td>
                        <td class="text-center small">
                            <span class="badge bg-dark text-warning text-uppercase"><?= esc($t['plan']) ?></span>
                            <div class="text-muted mt-1" style="font-size:0.72rem;">
                                Maks <?= (int) $t['max_users'] ?> user · <?= (int) $t['max_products'] ?> produk
                            </div>
                        </td>
                        <td class="text-center small">
                            <span class="badge bg-light text-dark border"><?= (int) $t['live_users'] ?> usr</span>
                            <span class="badge bg-light text-dark border"><?= (int) $t['live_products'] ?> prd</span>
                            <span class="badge bg-light text-dark border"><?= (int) $t['live_trx'] ?> trx</span>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $stBadge ?> rounded-pill px-3 text-uppercase"><?= esc($t['status']) ?></span>
                            <?php if (! empty($t['subscription_ends_at'])): ?>
                                <div class="text-muted" style="font-size:0.7rem;">s/d <?= esc($t['subscription_ends_at']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                <?php if (! $isCurrent): ?>
                                <form action="<?= base_url('admin/tenants/switch/' . (int) $t['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-gold" title="Masuk ke Workspace Tenant ini">
                                        <i class="bi bi-box-arrow-in-right"></i> Masuk
                                    </button>
                                </form>
                                <?php endif; ?>

                                <form action="<?= base_url('admin/tenants/migrate/' . (int) $t['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Jalankan Migrasi pada DB Tenant ini">
                                        <i class="bi bi-database-up"></i>
                                    </button>
                                </form>

                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-tenant"
                                    data-id="<?= (int) $t['id'] ?>"
                                    data-name="<?= esc($t['name']) ?>"
                                    data-owner="<?= esc($t['owner_name'] ?? '') ?>"
                                    data-phone="<?= esc($t['phone'] ?? '') ?>"
                                    data-plan="<?= esc($t['plan']) ?>"
                                    data-max-users="<?= (int) $t['max_users'] ?>"
                                    data-max-products="<?= (int) $t['max_products'] ?>"
                                    data-status="<?= esc($t['status']) ?>"
                                    data-sub-end="<?= esc($t['subscription_ends_at'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <?php if ((int) $t['is_default'] !== 1): ?>
                                <form action="<?= base_url('admin/tenants/delete/' . (int) $t['id']) ?>" method="post" class="d-inline js-delete-tenant-form"
                                      data-name="<?= esc($t['name']) ?>" data-db="<?= esc($t['db_name']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="drop_db" value="1">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Tenant & Drop Database">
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
    </div>
</div>

<!-- MODAL TAMBAH & PROVISION TENANT BARU -->
<div class="modal fade" id="addTenantModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-building-add text-warning me-2"></i>Provision Tenant Barbershop Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/tenants/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        <i class="bi bi-database-check text-success me-1"></i>
                        Sistem otomatis membuat database MySQL terisolasi (<code>barber_tenant_&lt;slug&gt;</code>), menjalankan seluruh migrasi tabel, mengisi pengaturan toko, dan membuat akun <strong>Admin Owner</strong> untuk tenant ini.
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nama Barbershop / Tenant *</label>
                            <input type="text" name="name" id="addTenantName" class="form-control" placeholder="Contoh: Kings Barbershop Jakarta" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Slug / Subdomain *</label>
                            <input type="text" name="slug" id="addTenantSlug" class="form-control text-lowercase" placeholder="kings-barber" required>
                            <div class="form-text small">
                                Database otomatis: <code id="previewDbName" class="text-success fw-bold">barber_tenant_...</code>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Paket Langganan *</label>
                            <select name="plan" id="addTenantPlan" class="form-select" required>
                                <option value="starter">Starter (5 user / 100 prd)</option>
                                <option value="pro" selected>Pro (20 user / 1.000 prd)</option>
                                <option value="enterprise">Enterprise (Unlimited)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select name="status" class="form-select" required>
                                <option value="active">Aktif</option>
                                <option value="trial">Trial (14 Hari)</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Berlaku Sampai (Opsional)</label>
                            <input type="date" name="subscription_ends_at" class="form-control">
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="fw-bold small text-uppercase text-muted mb-2">Akun Owner / Admin Pertama Tenant</div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Owner *</label>
                            <input type="text" name="owner_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812xxxx">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Username Login *</label>
                            <input type="text" name="owner_username" class="form-control" placeholder="owner_kings" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Email (Opsional)</label>
                            <input type="email" name="owner_email" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kata Sandi Awal *</label>
                            <input type="password" name="owner_password" class="form-control" minlength="6" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold px-4">
                        <i class="bi bi-rocket-takeoff me-1"></i> Buat &amp; Provision Database
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT TENANT -->
<div class="modal fade" id="editTenantModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Konfigurasi Tenant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editTenantForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Barbershop</label>
                        <input type="text" name="name" id="edTntName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Nama Owner</label>
                            <input type="text" name="owner_name" id="edTntOwner" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Telepon</label>
                            <input type="text" name="phone" id="edTntPhone" class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Paket</label>
                            <select name="plan" id="edTntPlan" class="form-select">
                                <option value="starter">Starter</option>
                                <option value="pro">Pro</option>
                                <option value="enterprise">Enterprise</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="status" id="edTntStatus" class="form-select">
                                <option value="active">Aktif</option>
                                <option value="trial">Trial</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Maks. User</label>
                            <input type="number" name="max_users" id="edTntMaxUsers" class="form-control" min="1">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Maks. Produk</label>
                            <input type="number" name="max_products" id="edTntMaxProds" class="form-control" min="1">
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Masa Aktif Langganan s/d</label>
                        <input type="date" name="subscription_ends_at" id="edTntSubEnd" class="form-control">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Auto-generate slug & live preview isolated MySQL database name
    (function () {
        const nameInput = document.getElementById('addTenantName');
        const slugInput = document.getElementById('addTenantSlug');
        const dbPreview = document.getElementById('previewDbName');
        let slugEditedManually = false;

        function updateDbPreview(slugVal) {
            const clean = (slugVal || '').toLowerCase().replace(/[^a-z0-9_]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '');
            dbPreview.textContent = clean ? ('barber_tenant_' + clean.slice(0, 40)) : 'barber_tenant_...';
        }

        if (nameInput && slugInput) {
            nameInput.addEventListener('input', function () {
                if (!slugEditedManually) {
                    const autoSlug = this.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40);
                    slugInput.value = autoSlug;
                    updateDbPreview(autoSlug);
                }
            });
            slugInput.addEventListener('input', function () {
                slugEditedManually = this.value.trim() !== '';
                updateDbPreview(this.value);
            });
        }
    })();

    document.querySelectorAll('.btn-edit-tenant').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editTenantForm').action = '<?= base_url('admin/tenants/update') ?>/' + this.dataset.id;
            document.getElementById('edTntName').value = this.dataset.name;
            document.getElementById('edTntOwner').value = this.dataset.owner;
            document.getElementById('edTntPhone').value = this.dataset.phone;
            document.getElementById('edTntPlan').value = this.dataset.plan;
            document.getElementById('edTntStatus').value = this.dataset.status;
            document.getElementById('edTntMaxUsers').value = this.dataset.maxUsers;
            document.getElementById('edTntMaxProds').value = this.dataset.maxProducts;
            document.getElementById('edTntSubEnd').value = this.dataset.subEnd;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editTenantModal')).show();
        });
    });

    document.querySelectorAll('.js-delete-tenant-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            const msg = `Hapus tenant "${this.dataset.name || ''}" beserta database "${this.dataset.db || ''}" secara permanen?`;
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
</script>
<?= $this->endSection() ?>
