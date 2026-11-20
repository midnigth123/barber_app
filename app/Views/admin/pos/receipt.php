<?php
$shopName    = $setting['shop_name'] ?? 'Barber App';
$shopAddress = $setting['address'] ?? '';
$shopPhone   = $setting['phone'] ?? '';
$shopSocial  = $setting['social_media'] ?? '';
$shopFooter  = $setting['receipt_footer'] ?? 'Terima kasih atas kunjungan Anda!';
$shopLogo    = $setting['logo'] ?? null;

$subtotal   = (float) ($transaction['subtotal'] ?? $transaction['total_amount']);
$discount   = (float) ($transaction['discount_amount'] ?? 0);
$ppnPct     = (float) ($transaction['ppn_percentage'] ?? 0);
$ppnAmount  = (float) ($transaction['ppn_amount'] ?? 0);
$grandTotal = (float) ($transaction['total_amount'] ?? 0);
$paidAmount = (float) ($transaction['paid_amount'] ?? $grandTotal);
$changeAmt  = (float) ($transaction['change_amount'] ?? 0);
$isCancelled = ($transaction['status'] ?? 'success') === 'cancelled';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Struk Transaksi') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon-scissors.svg') ?>?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f3f4f6;
            font-family: 'Courier New', Courier, monospace;
            padding: 24px 12px;
        }
        .receipt-paper {
            max-width: 340px;
            margin: 0 auto;
            background: #ffffff;
            padding: 20px 18px;
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.1);
            color: #111111;
            font-size: 13px;
        }
        .dashed-line {
            border-top: 1px dashed #9ca3af;
            margin: 10px 0;
        }
        .shop-logo {
            max-height: 54px;
            max-width: 140px;
            object-fit: contain;
            margin-bottom: 6px;
        }
        .action-bar {
            max-width: 340px;
            margin: 16px auto 0;
            font-family: system-ui, -apple-system, sans-serif;
        }
        @page {
            size: 80mm auto;
            margin: 3mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .receipt-paper {
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                padding: 4px !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-paper">
        <!-- Header Toko -->
        <div class="text-center">
            <?php if (! empty($shopLogo)): ?>
                <img src="<?= base_url('uploads/logo/' . esc(basename($shopLogo))) ?>" alt="Logo" class="shop-logo">
            <?php endif; ?>
            <div class="fw-bold fs-6 text-uppercase"><?= esc($shopName) ?></div>
            <?php if ($shopAddress !== ''): ?>
                <div class="small text-muted"><?= esc($shopAddress) ?></div>
            <?php endif; ?>
            <?php if ($shopPhone !== '' || $shopSocial !== ''): ?>
                <div class="small text-muted">
                    <?= esc(trim($shopPhone . ($shopPhone && $shopSocial ? ' | ' : '') . $shopSocial)) ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isCancelled): ?>
            <div class="text-center my-2 py-1 border border-danger text-danger fw-bold">
                *** TRANSAKSI DIBATALKAN ***
            </div>
        <?php endif; ?>

        <div class="dashed-line"></div>

        <!-- Info Transaksi -->
        <div class="d-flex justify-content-between">
            <span>Invoice</span>
            <span class="fw-bold"><?= esc($transaction['invoice_code']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Tanggal</span>
            <span><?= esc(date('d/m/Y H:i', strtotime($transaction['created_at']))) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Pelanggan</span>
            <span><?= esc($transaction['customer_name']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Kasir</span>
            <span><?= esc($transaction['cashier_name'] ?? 'Admin') ?></span>
        </div>

        <div class="dashed-line"></div>

        <!-- Daftar Item -->
        <?php foreach ($details as $d): ?>
            <div class="mb-2">
                <div class="fw-bold"><?= esc($d['item_name'] ?? ($d['item_type'] === 'service' ? 'Layanan Cukur' : 'Produk')) ?></div>
                <?php if ($d['item_type'] === 'service' && ! empty($d['barber_name'])): ?>
                    <div class="small text-muted">Kapster: <?= esc($d['barber_name']) ?></div>
                <?php endif; ?>
                <div class="d-flex justify-content-between">
                    <span><?= (int) $d['quantity'] ?> x Rp <?= number_format((float) $d['price'], 0, ',', '.') ?></span>
                    <span>Rp <?= number_format((float) $d['price'] * (int) $d['quantity'], 0, ',', '.') ?></span>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="dashed-line"></div>

        <!-- Rincian Total -->
        <div class="d-flex justify-content-between">
            <span>Subtotal</span>
            <span>Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
        </div>
        <?php if ($discount > 0): ?>
        <div class="d-flex justify-content-between">
            <span>Diskon</span>
            <span>- Rp <?= number_format($discount, 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>
        <?php if ($ppnAmount > 0): ?>
        <div class="d-flex justify-content-between">
            <span>PPN (<?= $ppnPct ?>%)</span>
            <span>Rp <?= number_format($ppnAmount, 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>
        <div class="d-flex justify-content-between fw-bold fs-6 mt-1">
            <span>TOTAL</span>
            <span>Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
        </div>

        <div class="dashed-line"></div>

        <div class="d-flex justify-content-between">
            <span>Metode</span>
            <span class="fw-bold"><?= esc($transaction['payment_method']) ?></span>
        </div>
        <div class="d-flex justify-content-between">
            <span>Bayar</span>
            <span>Rp <?= number_format($paidAmount, 0, ',', '.') ?></span>
        </div>
        <?php if ($transaction['payment_method'] === 'Cash'): ?>
        <div class="d-flex justify-content-between">
            <span>Kembalian</span>
            <span>Rp <?= number_format($changeAmt, 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>

        <div class="dashed-line"></div>

        <div class="text-center small mt-2">
            <?= nl2br(esc($shopFooter)) ?>
        </div>
    </div>

    <div class="action-bar d-grid gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-dark fw-bold">
            <i class="bi bi-printer-fill me-1"></i> Cetak Struk
        </button>
        <div class="d-flex gap-2">
            <a href="<?= base_url('admin/pos') ?>" class="btn btn-warning fw-bold flex-fill">
                <i class="bi bi-cart-plus me-1"></i> Transaksi Baru
            </a>
            <a href="<?= base_url('admin/reports/transactions') ?>" class="btn btn-outline-secondary flex-fill">
                <i class="bi bi-list-ul me-1"></i> Riwayat
            </a>
        </div>
    </div>
</body>
</html>
