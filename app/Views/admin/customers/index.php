<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Pelanggan / Member & Poin Loyalitas</h5>
        <p class="text-muted small mb-0">Catat gaya rambut favorit pelanggan, pantau total kunjungan, dan kelola penukaran poin loyalitas.</p>
    </div>
    <button type="button" class="btn btn-dark-gold rounded-3 px-3 py-2" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Member
    </button>
</div>

<!-- Search -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/customers') ?>" class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <input type="text" name="q" class="form-control form-control-sm" value="<?= esc($keyword ?? '') ?>" placeholder="Cari nama, kode member, No. WA, atau catatan model rambut...">
            </div>
            <div class="col-12 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm px-3"><i class="bi bi-search me-1"></i> Cari</button>
                <a href="<?= base_url('admin/customers') ?>" class="btn btn-light btn-sm px-3">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($customers)): ?>
            <div class="text-center py-5 text-muted small">Belum ada data member pelanggan.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pelanggan & Kontak</th>
                            <th>Preferensi Model Rambut</th>
                            <th class="text-center">Kunjungan</th>
                            <th class="text-end">Total Belanja</th>
                            <th class="text-center">Poin</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $c): ?>
                        <?php $active = (int) $c['is_active'] === 1; ?>
                        <tr class="<?= $active ? '' : 'table-light text-muted' ?>">
                            <td class="ps-4">
                                <div class="fw-bold small"><?= esc($c['name']) ?></div>
                                <small class="text-muted"><?= esc($c['customer_code']) ?><?= ! empty($c['phone']) ? ' · ' . esc($c['phone']) : '' ?></small>
                            </td>
                            <td class="small text-muted fst-italic"><?= esc($c['haircut_preference'] ?: '-') ?></td>
                            <td class="text-center small fw-semibold"><?= (int) $c['total_visits'] ?>x</td>
                            <td class="text-end small fw-bold">Rp <?= number_format((float) $c['total_spent'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge bg-dark text-warning rounded-pill px-3"><i class="bi bi-star-fill me-1"></i><?= (int) $c['points'] ?></span>
                            </td>
                            <td class="text-end pe-4">
                                <button type="button" class="btn btn-sm btn-gold btn-redeem"
                                    data-id="<?= (int) $c['id'] ?>"
                                    data-name="<?= esc($c['name']) ?>"
                                    data-points="<?= (int) $c['points'] ?>"
                                    <?= (int) $c['points'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="bi bi-gift"></i> Tukar
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark btn-edit-cust"
                                    data-id="<?= (int) $c['id'] ?>"
                                    data-name="<?= esc($c['name']) ?>"
                                    data-phone="<?= esc($c['phone'] ?? '') ?>"
                                    data-email="<?= esc($c['email'] ?? '') ?>"
                                    data-pref="<?= esc($c['haircut_preference'] ?? '') ?>">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="<?= base_url('admin/customers/delete/' . (int) $c['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('<?= $active ? 'Nonaktifkan member ini?' : 'Aktifkan kembali member ini?' ?>')">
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

<!-- MODAL TAMBAH MEMBER -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Pelanggan / Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/customers/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Pelanggan *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812xxxx">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Gaya Rambut Favorit</label>
                        <textarea name="haircut_preference" class="form-control" rows="2" placeholder="Contoh: Low skin fade, atas rapikan 2cm, pakai tonic dingin"></textarea>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Poin Awal</label>
                        <input type="number" name="points" class="form-control" min="0" value="0">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold">Simpan Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT MEMBER -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editCustForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Pelanggan *</label>
                        <input type="text" name="name" id="edCustName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="phone" id="edCustPhone" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" id="edCustEmail" class="form-control">
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Catatan Gaya Rambut Favorit</label>
                        <textarea name="haircut_preference" id="edCustPref" class="form-control" rows="2"></textarea>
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

<!-- MODAL TUKAR POIN -->
<div class="modal fade" id="redeemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-gift text-warning me-1"></i>Tukar Poin Loyalitas</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="redeemForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <div class="alert alert-light border small mb-3">
                        Member: <strong id="redeemCustName">-</strong><br>
                        Saldo Poin: <strong class="text-warning" id="redeemCustPts">0</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah Poin Ditukar *</label>
                        <input type="number" name="points_to_redeem" id="redeemQty" class="form-control" min="1" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Reward / Keterangan</label>
                        <input type="text" name="reward_note" class="form-control" placeholder="Contoh: Gratis 1x Haircut">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-dark-gold btn-sm">Tukar Poin</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-edit-cust').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editCustForm').action = '<?= base_url('admin/customers/update') ?>/' + this.dataset.id;
            document.getElementById('edCustName').value = this.dataset.name;
            document.getElementById('edCustPhone').value = this.dataset.phone;
            document.getElementById('edCustEmail').value = this.dataset.email;
            document.getElementById('edCustPref').value = this.dataset.pref;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editCustomerModal')).show();
        });
    });

    document.querySelectorAll('.btn-redeem').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('redeemForm').action = '<?= base_url('admin/customers/redeem') ?>/' + this.dataset.id;
            document.getElementById('redeemCustName').textContent = this.dataset.name;
            document.getElementById('redeemCustPts').textContent = this.dataset.points + ' poin';
            const qty = document.getElementById('redeemQty');
            qty.max = this.dataset.points;
            qty.value = Math.min(10, parseInt(this.dataset.points, 10));
            bootstrap.Modal.getOrCreateInstance(document.getElementById('redeemModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
