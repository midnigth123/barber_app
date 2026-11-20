<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h5 class="fw-bold mb-1">Pengaturan Toko, Struk Thermal & Pajak (PPN)</h5>
    <p class="text-muted small mb-0">Seluruh informasi di sini otomatis tampil di header aplikasi, struk transaksi POS, dan kop laporan cetak.</p>
</div>

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <form action="<?= base_url('admin/settings/shop/update') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nama Barbershop / Toko *</label>
                            <input type="text" name="shop_name" class="form-control" value="<?= esc($setting['shop_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Tarif PPN (%) *</label>
                            <div class="input-group">
                                <input type="number" name="ppn_percentage" class="form-control" value="<?= (float) ($setting['ppn_percentage'] ?? 0) ?>" min="0" max="100" step="0.5" required>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. Telepon / WhatsApp</label>
                            <input type="text" name="phone" class="form-control" value="<?= esc($setting['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Media Sosial (IG / TikTok)</label>
                            <input type="text" name="social_media" class="form-control" value="<?= esc($setting['social_media'] ?? '') ?>" placeholder="@namabarbershop">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="address" class="form-control" rows="2"><?= esc($setting['address'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Footer Struk</label>
                        <textarea name="receipt_footer" class="form-control" rows="2"><?= esc($setting['receipt_footer'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Logo Toko (JPG, PNG, WEBP, ICO — maks. 2MB)</label>
                        <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png,.webp,.ico">
                        <?php if (! empty($setting['logo'])): ?>
                            <div class="mt-2 d-flex align-items-center gap-3 p-2 bg-light rounded-3 border">
                                <img src="<?= base_url('uploads/logo/' . esc(basename($setting['logo']))) ?>" alt="Logo Toko" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                                <small class="text-muted">Logo aktif saat ini</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-dark-gold px-4 py-2">
                        <i class="bi bi-save me-1"></i> Simpan Pengaturan Toko
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
