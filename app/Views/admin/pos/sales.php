<?= $this->extend('admin/layout/main') ?>

<?= $this->section('styles') ?>
<style>
    .pos-tab-btn {
        background: #ffffff;
        color: #374151;
        border: 1px solid #e5e7eb;
        font-weight: 700;
        transition: all 0.2s;
    }
    .pos-tab-btn.active {
        background: #111111 !important;
        color: #d4af37 !important;
        border-color: #111111 !important;
    }
    .pos-item-card {
        cursor: pointer;
        border: 1px solid #e5e7eb;
        transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pos-item-card:hover:not(.out-of-stock) {
        transform: translateY(-2px);
        border-color: #d4af37;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }
    .pos-item-card.out-of-stock {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .pos-cart-panel {
        position: sticky;
        top: 84px;
    }
    .cart-items-scroll {
        max-height: 290px;
        overflow-y: auto;
    }
    .cat-pill.active {
        background-color: #111111 !important;
        color: #d4af37 !important;
        border-color: #111111 !important;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$ppnRate        = (float) ($setting['ppn_percentage'] ?? 0);
$liveShiftStats = $live_shift_stats ?? ['trx_count' => 0, 'cash_sales' => 0, 'non_cash_sales' => 0, 'expected_cash' => 0];
?>

<?php if (empty($active_shift)): ?>
<!-- BUKA SHIFT KASIR GATE -->
<div class="row justify-content-center py-3 py-md-4">
    <div class="col-12 col-md-8 col-lg-6 col-xl-5">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="p-4 text-white text-center" style="background: linear-gradient(135deg, #111111, #262626);">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 64px; height: 64px; background: rgba(212,175,55,0.16); border: 1px solid rgba(212,175,55,0.45);">
                    <i class="bi bi-safe2-fill text-warning fs-2"></i>
                </div>
                <h4 class="fw-bold mb-1">Buka Shift Kasir</h4>
                <p class="text-white-50 small mb-0">Masukkan modal awal uang tunai di laci kasir sebelum memulai transaksi POS.</p>
            </div>

            <form action="<?= base_url('admin/shifts/open') ?>" method="post">
                <?= csrf_field() ?>
                <?php if (! empty($queue_id_param)): ?>
                    <input type="hidden" name="queue_id" value="<?= (int) $queue_id_param ?>">
                <?php endif; ?>

                <div class="card-body p-4">
                    <?php if (! empty($preloadQueue)): ?>
                    <div class="alert alert-warning border-0 rounded-3 small mb-3">
                        <i class="bi bi-calendar2-check-fill me-1"></i>
                        Antrean <strong><?= esc($preloadQueue['queue_code']) ?></strong> (<?= esc($preloadQueue['customer_name']) ?>) akan otomatis dimuat setelah shift kasir dibuka.
                    </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kasir Bertugas</label>
                        <input type="text" class="form-control bg-light" value="<?= esc(session()->get('name') ?? 'Kasir') ?> (@<?= esc(session()->get('username') ?? '-') ?>)" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Modal Awal Laci Kasir (Rp) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold">Rp</span>
                            <input type="number" name="opening_cash" id="gateOpeningCash" class="form-control form-control-lg fw-bold" min="0" step="1000" value="200000" required autofocus>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-quick-modal" data-amount="0">Rp 0</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-quick-modal" data-amount="100000">Rp 100rb</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-quick-modal" data-amount="200000">Rp 200rb</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-quick-modal" data-amount="300000">Rp 300rb</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-quick-modal" data-amount="500000">Rp 500rb</button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Catatan Shift (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Shift Pagi / Shift Sore">
                    </div>

                    <button type="submit" class="btn btn-dark-gold w-100 py-2 rounded-3 fs-6">
                        <i class="bi bi-unlock-fill me-2"></i> Buka Kasir &amp; Mulai Transaksi
                    </button>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top small">
                        <a href="<?= base_url('admin/dashboard') ?>" class="text-decoration-none text-muted">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                        </a>
                        <a href="<?= base_url('admin/shifts') ?>" class="text-decoration-none fw-semibold text-dark">
                            <i class="bi bi-clock-history text-warning me-1"></i> Riwayat Shift
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php else: ?>

<?php if (! empty($preloadQueue)): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-center justify-content-between mb-3">
    <div class="small">
        <i class="bi bi-calendar2-check-fill me-2"></i>
        Memproses dari Antrean <strong><?= esc($preloadQueue['queue_code']) ?></strong> — Pelanggan: <strong><?= esc($preloadQueue['customer_name']) ?></strong>. Antrean otomatis selesai setelah pembayaran.
    </div>
    <a href="<?= base_url('admin/pos') ?>" class="btn btn-sm btn-outline-dark">Reset</a>
</div>
<?php endif; ?>

<!-- ACTIVE SHIFT STATUS BAR -->
<div class="card border-0 shadow-sm rounded-4 mb-3 text-white" style="background: linear-gradient(135deg, #111111, #232323);">
    <div class="card-body py-3 px-3 px-md-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                <div>
                    <span class="badge bg-success rounded-pill px-2 py-1 me-1" style="font-size: 0.7rem;">
                        <i class="bi bi-broadcast me-1"></i>SHIFT AKTIF
                    </span>
                    <span class="fw-bold text-warning small"><?= esc($active_shift['shift_code']) ?></span>
                    <span class="text-white-50 ms-1" style="font-size: 0.75rem;">
                        · Buka <?= esc(date('H:i', strtotime($active_shift['opened_at']))) ?> WIB
                    </span>
                </div>
                <div class="d-flex flex-wrap gap-2 small">
                    <span class="px-2 py-1 rounded-3" style="background: rgba(255,255,255,0.07);">
                        <span class="text-white-50">Modal:</span>
                        <strong class="ms-1">Rp <?= number_format((float) $active_shift['opening_cash'], 0, ',', '.') ?></strong>
                    </span>
                    <span class="px-2 py-1 rounded-3" style="background: rgba(255,255,255,0.07);">
                        <span class="text-white-50">Tunai (<?= (int) $liveShiftStats['trx_count'] ?> trx):</span>
                        <strong class="text-warning ms-1">Rp <?= number_format((float) $liveShiftStats['cash_sales'], 0, ',', '.') ?></strong>
                    </span>
                    <span class="px-2 py-1 rounded-3" style="background: rgba(255,255,255,0.07);">
                        <span class="text-white-50">Non-Tunai:</span>
                        <strong class="text-info ms-1">Rp <?= number_format((float) $liveShiftStats['non_cash_sales'], 0, ',', '.') ?></strong>
                    </span>
                    <span class="px-2 py-1 rounded-3" style="background: rgba(212,175,55,0.18); border: 1px solid rgba(212,175,55,0.38);">
                        <span class="text-warning">Kas Laci:</span>
                        <strong class="text-warning ms-1">Rp <?= number_format((float) $liveShiftStats['expected_cash'], 0, ',', '.') ?></strong>
                    </span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="<?= base_url('admin/shifts') ?>" class="btn btn-sm btn-outline-light rounded-3 px-3">
                    <i class="bi bi-clock-history me-1"></i> Riwayat
                </a>
                <button type="button" class="btn btn-sm btn-danger rounded-3 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#closePosShiftModal">
                    <i class="bi bi-lock-fill me-1"></i> Tutup Kasir &amp; Keluar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- LEFT: Catalog Layanan & Produk -->
    <div class="col-12 col-lg-7 col-xl-8">
        <!-- Search & Mode Switch -->
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="searchItem" class="form-control border-start-0 bg-light" placeholder="Cari layanan cukur atau produk...">
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <ul class="nav nav-pills nav-fill gap-2" id="posCatalogTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link pos-tab-btn active rounded-3 py-2" id="tab-service" data-bs-toggle="pill" data-bs-target="#pane-services" type="button" role="tab">
                                    <i class="bi bi-scissors me-1"></i> Layanan (<?= count($services) ?>)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link pos-tab-btn rounded-3 py-2" id="tab-product" data-bs-toggle="pill" data-bs-target="#pane-products" type="button" role="tab">
                                    <i class="bi bi-box-seam me-1"></i> Produk (<?= count($products) ?>)
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-content">
            <!-- TAB LAYANAN -->
            <div class="tab-pane fade show active" id="pane-services" role="tabpanel">
                <?php if (! empty($categories)): ?>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill cat-pill active" data-cat="">Semua Kategori</button>
                    <?php foreach ($categories as $cat): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill cat-pill" data-cat="<?= (int) $cat['id'] ?>">
                            <?= esc($cat['category_name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="row g-3" id="serviceGrid">
                    <?php if (empty($services)): ?>
                        <div class="col-12 text-center py-5 text-muted">Belum ada layanan aktif.</div>
                    <?php else: ?>
                        <?php foreach ($services as $s): ?>
                        <div class="col-6 col-md-4 catalog-item"
                             data-name="<?= esc(strtolower($s['service_name'])) ?>"
                             data-cat="<?= (int) ($s['category_id'] ?? 0) ?>">
                            <div class="card pos-item-card rounded-4 h-100 js-select-service"
                                 data-id="<?= (int) $s['id'] ?>"
                                 data-name="<?= esc($s['service_name']) ?>"
                                 data-price="<?= (float) $s['price'] ?>"
                                 data-commission="<?= (float) ($s['commission_rate'] ?? 30) ?>">
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="badge bg-dark text-warning rounded-pill" style="font-size: 0.68rem;">
                                                <?= esc($s['category_name'] ?? 'Layanan') ?>
                                            </span>
                                            <span class="text-muted" style="font-size: 0.7rem;">Komisi <?= (float) ($s['commission_rate'] ?? 30) ?>%</span>
                                        </div>
                                        <h6 class="fw-bold mb-1 text-dark"><?= esc($s['service_name']) ?></h6>
                                    </div>
                                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-success">Rp <?= number_format((float) $s['price'], 0, ',', '.') ?></span>
                                        <span class="badge bg-light text-dark border"><i class="bi bi-plus"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TAB PRODUK -->
            <div class="tab-pane fade" id="pane-products" role="tabpanel">
                <div class="row g-3" id="productGrid">
                    <?php if (empty($products)): ?>
                        <div class="col-12 text-center py-5 text-muted">Belum ada produk retail aktif.</div>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                        <?php $stock = (int) ($p['stock'] ?? 0); ?>
                        <div class="col-6 col-md-4 catalog-item" data-name="<?= esc(strtolower($p['product_name'])) ?>">
                            <div class="card pos-item-card rounded-4 h-100 <?= $stock <= 0 ? 'out-of-stock' : 'js-add-product' ?>"
                                 data-id="<?= (int) $p['id'] ?>"
                                 data-name="<?= esc($p['product_name']) ?>"
                                 data-price="<?= (float) $p['selling_price'] ?>"
                                 data-stock="<?= $stock ?>">
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge <?= $stock <= 0 ? 'bg-danger' : ($stock <= (int) ($p['min_stock'] ?? 5) ? 'bg-warning text-dark' : 'bg-success bg-opacity-10 text-success') ?> rounded-pill" style="font-size: 0.7rem;">
                                                <?= $stock <= 0 ? 'Stok Habis' : 'Stok: ' . $stock ?>
                                            </span>
                                        </div>
                                        <h6 class="fw-bold mb-1 text-dark"><?= esc($p['product_name']) ?></h6>
                                    </div>
                                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-success">Rp <?= number_format((float) $p['selling_price'], 0, ',', '.') ?></span>
                                        <?php if ($stock > 0): ?>
                                            <span class="badge bg-light text-dark border"><i class="bi bi-plus"></i></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: Keranjang & Pembayaran -->
    <div class="col-12 col-lg-5 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 pos-cart-panel">
            <div class="card-header bg-dark text-white rounded-top-4 py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-cart3 text-warning me-2"></i>Keranjang Transaksi</h6>
                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2" id="btnClearCart" style="font-size: 0.75rem;">
                    Kosongkan
                </button>
            </div>
            <form action="<?= base_url('admin/pos/store') ?>" method="post" id="posForm">
                <?= csrf_field() ?>
                <?php if (! empty($preloadQueue)): ?>
                    <input type="hidden" name="queue_id" value="<?= (int) $preloadQueue['id'] ?>">
                <?php endif; ?>

                <div class="card-body p-3">
                    <!-- Member Selector & Customer Name -->
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Member / Pelanggan</label>
                        <select name="customer_id" id="memberSelect" class="form-select form-select-sm mb-1">
                            <option value="">-- Pelanggan Umum (Non-Member) --</option>
                            <?php foreach ($customers ?? [] as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"
                                        data-name="<?= esc($c['name']) ?>"
                                        data-points="<?= (int) $c['points'] ?>"
                                        data-pref="<?= esc($c['haircut_preference'] ?? '') ?>">
                                    <?= esc($c['name']) ?> (<?= esc($c['customer_code']) ?> · <?= (int) $c['points'] ?> pt)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="customer_name" id="customerNameInput" class="form-control form-control-sm"
                               value="<?= esc($preloadQueue['customer_name'] ?? 'Umum') ?>" placeholder="Nama Pelanggan">
                        <div id="memberInfoHint" class="small text-muted mt-1 d-none"></div>
                    </div>

                    <!-- Cart List -->
                    <div class="cart-items-scroll border rounded-3 p-2 mb-3 bg-light" id="cartContainer">
                        <div class="text-center text-muted py-4 small">
                            <i class="bi bi-basket fs-3 d-block mb-1 opacity-50"></i>
                            Klik layanan atau produk di sebelah kiri
                        </div>
                    </div>
                    <div id="cartHiddenInputs"></div>

                    <!-- Voucher Promo -->
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Kode Voucher / Promo</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="voucher_code" id="voucherCodeInput" class="form-control text-uppercase" placeholder="Masukkan kode promo">
                            <button type="button" class="btn btn-dark" id="btnApplyVoucher">Terapkan</button>
                        </div>
                        <div id="voucherFeedback" class="small mt-1 d-none"></div>
                    </div>

                    <!-- Diskon & Metode -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Diskon (Rp)</label>
                            <input type="number" name="discount_amount" id="discountInput" class="form-control form-control-sm" value="0" min="0" step="500">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Metode Bayar</label>
                            <select name="payment_method" id="paymentMethod" class="form-select form-select-sm" required>
                                <option value="Cash">Tunai (Cash)</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Transfer">Transfer Bank</option>
                            </select>
                        </div>
                    </div>

                    <!-- Ringkasan Nominal -->
                    <div class="border-top pt-2 mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold" id="summarySubtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Diskon</span>
                            <span class="text-danger" id="summaryDiscount">- Rp 0</span>
                        </div>
                        <?php if ($ppnRate > 0): ?>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">PPN (<?= $ppnRate ?>%)</span>
                            <span class="fw-semibold" id="summaryPpn">Rp 0</span>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <span class="fw-bold fs-6">Total Tagihan</span>
                            <span class="fw-bold fs-5 text-success" id="summaryGrandTotal">Rp 0</span>
                        </div>
                    </div>

                    <!-- Cash Calculator -->
                    <div id="cashPaymentSection" class="bg-light rounded-3 p-2 mb-3 border">
                        <label class="form-label small fw-semibold mb-1">Uang Diterima (Rp)</label>
                        <input type="number" name="paid_amount" id="paidAmountInput" class="form-control form-control-sm mb-2 fw-bold" min="0" step="500" placeholder="Masukkan uang tunai">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn btn-outline-dark btn-sm py-0 px-2 quick-cash" data-mode="exact" style="font-size: 0.72rem;">Uang Pas</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 quick-cash" data-amount="50000" style="font-size: 0.72rem;">50rb</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 quick-cash" data-amount="100000" style="font-size: 0.72rem;">100rb</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 quick-cash" data-amount="150000" style="font-size: 0.72rem;">150rb</button>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="text-muted fw-semibold">Kembalian</span>
                            <span class="fw-bold text-primary" id="summaryChange">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark-gold w-100 py-2 rounded-3" id="btnCheckout" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Proses & Cetak Struk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL PILIH KAPSTER / BARBER -->
<div class="modal fade" id="selectBarberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-badge text-warning me-1"></i>Pilih Kapster</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="small text-muted mb-2">Layanan: <strong id="modalServiceLabel" class="text-dark">-</strong></p>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kapster yang Menangani</label>
                    <select id="modalBarberSelect" class="form-select">
                        <?php foreach ($barbers as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" data-name="<?= esc($b['name']) ?>"><?= esc($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" class="btn btn-dark-gold w-100" id="btnConfirmBarber">Tambahkan ke Keranjang</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TUTUP KASIR & REKONSILIASI DARI POS -->
<div class="modal fade" id="closePosShiftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-safe2-fill text-danger me-2"></i>Tutup Kasir &amp; Rekonsiliasi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('admin/shifts/close/' . (int) $active_shift['id']) ?>" method="post" id="closePosShiftForm">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="dashboard">
                <input type="hidden" name="and_logout" id="posCloseAndLogout" value="0">

                <div class="modal-body pt-3">
                    <div class="p-3 rounded-3 bg-light border small mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Kode Shift</span>
                            <strong><?= esc($active_shift['shift_code']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Modal Awal Laci</span>
                            <strong>Rp <?= number_format((float) $active_shift['opening_cash'], 0, ',', '.') ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Penjualan Tunai (<?= (int) $liveShiftStats['trx_count'] ?> trx)</span>
                            <strong>Rp <?= number_format((float) $liveShiftStats['cash_sales'], 0, ',', '.') ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Penjualan Non-Tunai (QRIS/Transfer)</span>
                            <strong class="text-info">Rp <?= number_format((float) $liveShiftStats['non_cash_sales'], 0, ',', '.') ?></strong>
                        </div>
                        <div class="d-flex justify-content-between pt-2 border-top fs-6">
                            <span class="fw-bold">Ekspektasi Kas di Laci</span>
                            <strong class="text-success">Rp <?= number_format((float) $liveShiftStats['expected_cash'], 0, ',', '.') ?></strong>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jumlah Uang Tunai Fisik di Laci (Rp) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold">Rp</span>
                            <input type="number" name="actual_cash" id="posActualCashInput" class="form-control form-control-lg fw-bold"
                                   min="0" step="500" value="<?= round((float) $liveShiftStats['expected_cash']) ?>" required>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 small">
                            <span class="text-muted">Selisih Kas (Fisik - Ekspektasi):</span>
                            <span id="posCashDiffLabel" class="fw-bold text-success">Pas (Rp 0)</span>
                        </div>
                    </div>

                    <div>
                        <label class="form-label small fw-semibold">Catatan Penutupan (Opsional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Jelaskan bila ada selisih kas atau serah terima shift..."></textarea>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0 d-flex flex-wrap justify-content-between gap-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-outline-danger fw-semibold" id="btnClosePosAndLogout">
                            <i class="bi bi-box-arrow-right me-1"></i> Tutup &amp; Logout
                        </button>
                        <button type="submit" class="btn btn-danger fw-semibold" id="btnClosePosOnly">
                            <i class="bi bi-lock-fill me-1"></i> Tutup Kasir &amp; Keluar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (empty($active_shift)): ?>
<script>
(function () {
    const input = document.getElementById('gateOpeningCash');
    document.querySelectorAll('.js-quick-modal').forEach(btn => {
        btn.addEventListener('click', function () {
            if (input) input.value = this.dataset.amount || '0';
        });
    });
})();
</script>
<?php else: ?>
<script>
(function () {
    const PPN_RATE = <?= json_encode($ppnRate) ?>;
    const PRELOAD_QUEUE = <?= json_encode($preloadQueue ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const EXPECTED_CASH = <?= json_encode((float) $liveShiftStats['expected_cash']) ?>;

    // Live cash reconciliation preview in Close POS Shift Modal
    const actualCashInp = document.getElementById('posActualCashInput');
    const diffLabel = document.getElementById('posCashDiffLabel');
    const andLogoutInp = document.getElementById('posCloseAndLogout');
    const btnCloseOnly = document.getElementById('btnClosePosOnly');
    const btnCloseLogout = document.getElementById('btnClosePosAndLogout');

    function updateShiftDiff() {
        if (!actualCashInp || !diffLabel) return;
        const actual = parseFloat(actualCashInp.value || '0');
        const diff = Math.round(actual - EXPECTED_CASH);
        if (diff === 0) {
            diffLabel.textContent = 'Pas (Rp 0)';
            diffLabel.className = 'fw-bold text-success';
        } else if (diff > 0) {
            diffLabel.textContent = 'Lebih +Rp ' + diff.toLocaleString('id-ID');
            diffLabel.className = 'fw-bold text-info';
        } else {
            diffLabel.textContent = 'Kurang -Rp ' + Math.abs(diff).toLocaleString('id-ID');
            diffLabel.className = 'fw-bold text-danger';
        }
    }
    if (actualCashInp) {
        actualCashInp.addEventListener('input', updateShiftDiff);
        updateShiftDiff();
    }
    if (btnCloseOnly && andLogoutInp) {
        btnCloseOnly.addEventListener('click', () => { andLogoutInp.value = '0'; });
    }
    if (btnCloseLogout && andLogoutInp) {
        btnCloseLogout.addEventListener('click', () => { andLogoutInp.value = '1'; });
    }

    let cart = [];
    let pendingService = null;
    let currentGrandTotal = 0;

    const barberModalEl = document.getElementById('selectBarberModal');
    const barberModal = bootstrap.Modal.getOrCreateInstance(barberModalEl);

    function formatRp(num) {
        return 'Rp ' + Math.round(Number(num || 0)).toLocaleString('id-ID');
    }

    // Live Search & Category Filter
    const searchInput = document.getElementById('searchItem');
    let selectedCat = '';

    function applyFilter() {
        const q = (searchInput.value || '').trim().toLowerCase();
        document.querySelectorAll('.catalog-item').forEach(el => {
            const name = (el.dataset.name || '').toLowerCase();
            const cat = el.dataset.cat || '';
            const matchText = q === '' || name.includes(q);
            const matchCat = !el.closest('#serviceGrid') || selectedCat === '' || cat === selectedCat;
            el.classList.toggle('d-none', !(matchText && matchCat));
        });
    }

    searchInput.addEventListener('input', applyFilter);
    document.querySelectorAll('.cat-pill').forEach(pill => {
        pill.addEventListener('click', function () {
            document.querySelectorAll('.cat-pill').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            selectedCat = this.dataset.cat || '';
            applyFilter();
        });
    });

    // Click Service Card -> Open Barber Modal
    document.querySelectorAll('.js-select-service').forEach(card => {
        card.addEventListener('click', function () {
            pendingService = {
                id: parseInt(this.dataset.id, 10),
                name: this.dataset.name,
                price: parseFloat(this.dataset.price),
                commission: parseFloat(this.dataset.commission || '30')
            };
            document.getElementById('modalServiceLabel').textContent = pendingService.name;
            barberModal.show();
        });
    });

    document.getElementById('btnConfirmBarber').addEventListener('click', function () {
        if (!pendingService) return;
        const sel = document.getElementById('modalBarberSelect');
        const barberId = parseInt(sel.value || '0', 10);
        const barberName = sel.options[sel.selectedIndex]?.dataset.name || 'Kapster';
        addServiceToCart(pendingService.id, pendingService.name, pendingService.price, barberId, barberName);
        barberModal.hide();
    });

    function addServiceToCart(id, name, price, barberId, barberName) {
        const key = `srv_${id}_b_${barberId}`;
        const existing = cart.find(i => i.key === key);
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                key,
                item_type: 'service',
                item_id: id,
                name,
                price,
                quantity: 1,
                barber_id: barberId || null,
                barber_name: barberName || ''
            });
        }
        renderCart();
    }

    // Click Product Card -> Add directly with stock guard
    document.querySelectorAll('.js-add-product').forEach(card => {
        card.addEventListener('click', function () {
            const id = parseInt(this.dataset.id, 10);
            const name = this.dataset.name;
            const price = parseFloat(this.dataset.price);
            const maxStock = parseInt(this.dataset.stock || '0', 10);
            const key = `prd_${id}`;
            const existing = cart.find(i => i.key === key);

            if (existing) {
                if (existing.quantity >= maxStock) {
                    alert(`Stok "${name}" maksimal ${maxStock} pcs.`);
                    return;
                }
                existing.quantity += 1;
            } else {
                if (maxStock <= 0) return;
                cart.push({
                    key,
                    item_type: 'product',
                    item_id: id,
                    name,
                    price,
                    quantity: 1,
                    max_stock: maxStock,
                    barber_id: null,
                    barber_name: ''
                });
            }
            renderCart();
        });
    });

    function updateQty(index, delta) {
        const item = cart[index];
        if (!item) return;
        const nextQty = item.quantity + delta;
        if (nextQty <= 0) {
            cart.splice(index, 1);
        } else if (item.item_type === 'product' && item.max_stock && nextQty > item.max_stock) {
            alert(`Stok "${item.name}" tidak mencukupi (maks ${item.max_stock} pcs).`);
            return;
        } else {
            item.quantity = nextQty;
        }
        renderCart();
    }

    function renderCart() {
        const container = document.getElementById('cartContainer');
        const hiddenWrap = document.getElementById('cartHiddenInputs');
        const btnCheckout = document.getElementById('btnCheckout');

        hiddenWrap.innerHTML = '';

        if (cart.length === 0) {
            container.innerHTML = '<div class="text-center text-muted py-4 small"><i class="bi bi-basket fs-3 d-block mb-1 opacity-50"></i>Klik layanan atau produk di sebelah kiri</div>';
            btnCheckout.disabled = true;
            recalculateTotals();
            return;
        }

        let html = '';
        cart.forEach((item, idx) => {
            const sub = item.price * item.quantity;
            const badge = item.item_type === 'service'
                ? `<span class="badge bg-dark text-warning" style="font-size:0.65rem;">Kapster: ${escapeHtml(item.barber_name)}</span>`
                : `<span class="badge bg-secondary bg-opacity-10 text-dark" style="font-size:0.65rem;">Produk</span>`;

            html += `
                <div class="bg-white rounded-3 p-2 mb-2 border d-flex justify-content-between align-items-center gap-2">
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="fw-bold small text-truncate">${escapeHtml(item.name)}</div>
                        <div>${badge} <span class="text-muted" style="font-size:0.75rem;">${formatRp(item.price)}</span></div>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-light border py-0 px-2 cart-qty-btn" data-idx="${idx}" data-delta="-1">-</button>
                        <span class="fw-bold small px-1">${item.quantity}</span>
                        <button type="button" class="btn btn-sm btn-light border py-0 px-2 cart-qty-btn" data-idx="${idx}" data-delta="1">+</button>
                    </div>
                    <div class="text-end fw-bold small" style="min-width: 72px;">${formatRp(sub)}</div>
                </div>
            `;

            hiddenWrap.insertAdjacentHTML('beforeend', `
                <input type="hidden" name="items[${idx}][item_type]" value="${escapeHtml(item.item_type)}">
                <input type="hidden" name="items[${idx}][item_id]" value="${item.item_id}">
                <input type="hidden" name="items[${idx}][quantity]" value="${item.quantity}">
                ${item.barber_id ? `<input type="hidden" name="items[${idx}][barber_id]" value="${item.barber_id}">` : ''}
            `);
        });

        container.innerHTML = html;
        container.querySelectorAll('.cart-qty-btn').forEach(btn => {
            btn.addEventListener('click', () => updateQty(parseInt(btn.dataset.idx, 10), parseInt(btn.dataset.delta, 10)));
        });

        btnCheckout.disabled = false;
        recalculateTotals();
    }

    function recalculateTotals() {
        const subtotal = cart.reduce((acc, i) => acc + (i.price * i.quantity), 0);
        const rawDiscount = Math.max(0, parseFloat(document.getElementById('discountInput').value || '0'));
        const discount = Math.min(subtotal, rawDiscount);
        const taxable = Math.max(0, subtotal - discount);
        const ppn = Math.round(taxable * (PPN_RATE / 100));
        currentGrandTotal = taxable + ppn;

        document.getElementById('summarySubtotal').textContent = formatRp(subtotal);
        document.getElementById('summaryDiscount').textContent = '- ' + formatRp(discount);
        const ppnEl = document.getElementById('summaryPpn');
        if (ppnEl) ppnEl.textContent = formatRp(ppn);
        document.getElementById('summaryGrandTotal').textContent = formatRp(currentGrandTotal);

        updateChange();
    }

    function updateChange() {
        const paid = parseFloat(document.getElementById('paidAmountInput').value || '0');
        const changeEl = document.getElementById('summaryChange');
        if (paid === 0 && currentGrandTotal === 0) {
            changeEl.textContent = 'Rp 0';
            changeEl.className = 'fw-bold text-primary';
            return;
        }
        const diff = paid - currentGrandTotal;
        if (paid > 0 && diff < 0) {
            changeEl.textContent = 'Kurang ' + formatRp(Math.abs(diff));
            changeEl.className = 'fw-bold text-danger';
        } else {
            changeEl.textContent = formatRp(Math.max(0, diff));
            changeEl.className = 'fw-bold text-success';
        }
    }

    document.getElementById('discountInput').addEventListener('input', recalculateTotals);
    document.getElementById('paidAmountInput').addEventListener('input', updateChange);
    document.getElementById('paymentMethod').addEventListener('change', function () {
        document.getElementById('cashPaymentSection').classList.toggle('d-none', this.value !== 'Cash');
    });

    // Member selector auto-fill & preference hint
    const memberSel = document.getElementById('memberSelect');
    const custNameInp = document.getElementById('customerNameInput');
    const memberHint = document.getElementById('memberInfoHint');
    if (memberSel) {
        memberSel.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (this.value) {
                custNameInp.value = opt.dataset.name || '';
                const pref = opt.dataset.pref ? ` · Gaya: "${escapeHtml(opt.dataset.pref)}"` : '';
                memberHint.innerHTML = `<i class="bi bi-star-fill text-warning"></i> Poin: <strong>${Number(opt.dataset.points || 0)}</strong>${pref}`;
                memberHint.classList.remove('d-none');
            } else {
                custNameInp.value = 'Umum';
                memberHint.classList.add('d-none');
            }
        });
    }

    // Live Voucher Validator AJAX (keeps CSRF token synchronized!)
    const btnVoucher = document.getElementById('btnApplyVoucher');
    if (btnVoucher) {
        btnVoucher.addEventListener('click', async function () {
            const code = (document.getElementById('voucherCodeInput').value || '').trim().toUpperCase();
            const fb = document.getElementById('voucherFeedback');
            const subtotal = cart.reduce((acc, i) => acc + (i.price * i.quantity), 0);
            const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.content || 'csrf_test_name';
            const csrfInput = document.querySelector(`#posForm input[name="${csrfName}"]`);
            const csrfHash = csrfInput ? csrfInput.value : (document.querySelector('meta[name="csrf-token-hash"]')?.content || '');

            const formData = new URLSearchParams();
            formData.append(csrfName, csrfHash);
            formData.append('code', code);
            formData.append('subtotal', String(subtotal));

            try {
                const res = await fetch('<?= base_url('admin/vouchers/validate') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData.toString()
                });
                const rawText = await res.text();
                let data = null;
                try {
                    data = JSON.parse(rawText);
                } catch (_) {
                    data = null;
                }
                if (!data) {
                    fb.classList.remove('d-none', 'text-success');
                    fb.classList.add('text-danger');
                    fb.textContent = res.status === 403
                        ? 'Token keamanan (CSRF) kedaluwarsa. Muat ulang halaman.'
                        : `Respon server tidak valid (HTTP ${res.status}).`;
                    return;
                }
                if (data.csrf_hash) {
                    // Sync ALL CSRF inputs on page so Close Shift / Logout / Profile modals stay valid
                    document.querySelectorAll(`input[name="${csrfName}"]`).forEach(inp => { inp.value = data.csrf_hash; });
                    const meta = document.querySelector('meta[name="csrf-token-hash"]');
                    if (meta) meta.content = data.csrf_hash;
                }
                fb.classList.remove('d-none', 'text-success', 'text-danger');
                if (data.valid) {
                    fb.classList.add('text-success', 'fw-semibold');
                    fb.textContent = data.message;
                    document.getElementById('discountInput').value = Math.round(Number(data.discount || 0));
                    recalculateTotals();
                } else {
                    fb.classList.add('text-danger');
                    fb.textContent = data.message || 'Voucher tidak valid.';
                }
            } catch (err) {
                fb.classList.remove('d-none', 'text-success');
                fb.classList.add('text-danger');
                fb.textContent = 'Gagal memvalidasi voucher.';
            }
        });
    }

    document.querySelectorAll('.quick-cash').forEach(btn => {
        btn.addEventListener('click', function () {
            const val = this.dataset.mode === 'exact' ? currentGrandTotal : parseFloat(this.dataset.amount || '0');
            document.getElementById('paidAmountInput').value = Math.round(val);
            updateChange();
        });
    });

    document.getElementById('btnClearCart').addEventListener('click', function () {
        cart = [];
        document.getElementById('paidAmountInput').value = '';
        renderCart();
    });

    document.getElementById('posForm').addEventListener('submit', function (e) {
        if (cart.length === 0) {
            e.preventDefault();
            alert('Keranjang belanja masih kosong!');
            return;
        }
        const method = document.getElementById('paymentMethod').value;
        const paid = parseFloat(document.getElementById('paidAmountInput').value || '0');
        if (method === 'Cash' && paid > 0 && paid < currentGrandTotal) {
            e.preventDefault();
            alert('Uang tunai yang diterima kurang dari total tagihan.');
        }
    });

    // Auto-preload item if opened from Queue Board
    if (PRELOAD_QUEUE && PRELOAD_QUEUE.service_id) {
        addServiceToCart(
            parseInt(PRELOAD_QUEUE.service_id, 10),
            PRELOAD_QUEUE.service_name || 'Layanan',
            parseFloat(PRELOAD_QUEUE.service_price || '0'),
            PRELOAD_QUEUE.barber_id ? parseInt(PRELOAD_QUEUE.barber_id, 10) : parseInt(document.getElementById('modalBarberSelect')?.value || '0', 10),
            PRELOAD_QUEUE.barber_name || (document.getElementById('modalBarberSelect')?.options[0]?.dataset.name || 'Kapster')
        );
    }
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
