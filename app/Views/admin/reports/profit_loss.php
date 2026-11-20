<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName   = $setting['shop_name'] ?? 'Barber App';
$shopAddr   = $setting['address'] ?? '';
$netProfit  = (float) ($net_profit ?? 0);
$exportUrl  = base_url('admin/reports/profit-loss/export?start_date=' . urlencode($start_date) . '&end_date=' . urlencode($end_date));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Laporan Laba Rugi (Profit & Loss)</h5>
        <p class="text-muted small mb-0">Rekap pendapatan bersih jasa & produk, HPP produk (FEFO), komisi kapster, waste, dan pengeluaran operasional.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= $exportUrl ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/reports/profit-loss') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date) ?>">
            </div>
            <div class="col-12 col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm px-3"><i class="bi bi-funnel me-1"></i> Tampilkan</button>
                <a href="<?= base_url('admin/reports/profit-loss') ?>" class="btn btn-light btn-sm px-3">Bulan Ini</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-4">
            <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
            <?php if ($shopAddr !== ''): ?>
                <div class="text-muted small mb-1"><?= esc($shopAddr) ?></div>
            <?php endif; ?>
            <div class="fw-bold">LAPORAN LABA RUGI</div>
            <div class="text-muted small">Periode: <?= esc(date('d M Y', strtotime($start_date))) ?> s/d <?= esc(date('d M Y', strtotime($end_date))) ?> (<?= (int) ($trx_count ?? 0) ?> transaksi sukses)</div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                    <tr class="table-light">
                        <th colspan="2" class="text-uppercase small">A. Pendapatan Usaha</th>
                    </tr>
                    <tr>
                        <td class="ps-4">Pendapatan Jasa Cukur & Grooming</td>
                        <td class="text-end fw-semibold">Rp <?= number_format((float) ($service_revenue ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td class="ps-4">Pendapatan Penjualan Produk Retail</td>
                        <td class="text-end fw-semibold">Rp <?= number_format((float) ($product_revenue ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <?php if ((float) ($total_discount ?? 0) > 0): ?>
                    <tr>
                        <td class="ps-4 text-muted">Potongan / Diskon Penjualan</td>
                        <td class="text-end text-danger">- Rp <?= number_format((float) $total_discount, 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="fw-bold border-top">
                        <td>Total Pendapatan Bersih (Excl. PPN)</td>
                        <td class="text-end text-success">Rp <?= number_format((float) ($total_revenue ?? 0), 0, ',', '.') ?></td>
                    </tr>

                    <tr class="table-light">
                        <th colspan="2" class="text-uppercase small pt-3">B. Beban Pokok & Bagi Hasil</th>
                    </tr>
                    <tr>
                        <td class="ps-4">Harga Pokok Penjualan Produk (HPP / COGS)</td>
                        <td class="text-end text-danger">- Rp <?= number_format((float) ($total_cogs ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td class="ps-4">Komisi Kapster / Barber</td>
                        <td class="text-end text-danger">- Rp <?= number_format((float) ($total_commission ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <tr class="fw-bold border-top">
                        <td>Laba Kotor (Gross Profit)</td>
                        <td class="text-end">Rp <?= number_format((float) ($gross_profit ?? 0), 0, ',', '.') ?></td>
                    </tr>

                    <tr class="table-light">
                        <th colspan="2" class="text-uppercase small pt-3">C. Beban Operasional & Lainnya</th>
                    </tr>
                    <tr>
                        <td class="ps-4">Pengeluaran Operasional</td>
                        <td class="text-end text-danger">- Rp <?= number_format((float) ($total_expense ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td class="ps-4">Beban Gaji, Tunjangan & Lembur Pegawai (Dibayar)</td>
                        <td class="text-end text-danger">- Rp <?= number_format((float) ($payroll_cost ?? 0), 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td class="ps-4">Kerugian Produk Rusak / Kedaluwarsa (Waste)</td>
                        <td class="text-end text-danger">- Rp <?= number_format((float) ($waste_loss ?? 0), 0, ',', '.') ?></td>
                    </tr>

                    <tr class="table-dark">
                        <th class="fs-6 py-3">LABA / RUGI BERSIH (NET PROFIT)</th>
                        <th class="text-end fs-5 py-3 <?= $netProfit < 0 ? 'text-danger' : 'text-warning' ?>">
                            Rp <?= number_format($netProfit, 0, ',', '.') ?>
                        </th>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if ((float) ($total_ppn ?? 0) > 0): ?>
        <div class="alert alert-light border small mt-3 mb-0">
            <i class="bi bi-info-circle me-1"></i>
            <strong>Catatan Pajak:</strong> PPN terkumpul pada periode ini sebesar <strong>Rp <?= number_format((float) $total_ppn, 0, ',', '.') ?></strong> dicatat sebagai titipan pajak (kewajiban), tidak termasuk pendapatan bersih.
        </div>
        <?php endif; ?>

        <div class="row mt-5 pt-3">
            <div class="col-6"></div>
            <div class="col-6 text-end small">
                <div>Dicetak pada: <?= date('d M Y H:i') ?></div>
                <div class="mt-4 pt-3 fw-bold"><?= esc(session()->get('name') ?? 'Owner / Admin') ?></div>
                <div class="text-muted"><?= esc($shopName) ?></div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
