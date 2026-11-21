<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$shopName = $setting['shop_name'] ?? 'Barber App';
$balanced = abs((float) ($total_assets ?? 0) - (float) ($total_pasiva ?? 0)) < 0.01;
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1"><?= esc($title ?? 'Laporan Neraca Keuangan') ?></h5>
        <p class="text-muted small mb-0">Posisi keuangan kumulatif real-time: Kas, Nilai Persediaan Batch FEFO, Kewajiban Komisi/PPN, dan Ekuitas Bersih.</p>
    </div>
    <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
        <i class="bi bi-printer me-1"></i> Cetak Neraca
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-4">
            <h5 class="fw-bold text-uppercase mb-1"><?= esc($shopName) ?></h5>
            <div class="fw-bold">NERACA KEUANGAN (BALANCE SHEET)</div>
            <div class="text-muted small">Per Tanggal: <?= date('d M Y H:i') ?> WIB</div>
            <span class="badge mt-2 <?= $balanced ? 'bg-success bg-opacity-10 text-success' : 'bg-danger' ?>">
                <?= $balanced ? 'Seimbang (Aktiva = Pasiva)' : 'Perlu Rekonsiliasi' ?>
            </span>
        </div>

        <div class="row g-4">
            <!-- AKTIVA -->
            <div class="col-12 col-lg-6">
                <div class="border rounded-4 overflow-hidden h-100 d-flex flex-column">
                    <div class="bg-dark text-warning fw-bold px-3 py-2 small text-uppercase">
                        <i class="bi bi-wallet2 me-1"></i> Aktiva (Aset)
                    </div>
                    <div class="p-3 flex-grow-1">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <div>
                                <div class="fw-semibold">Kas & Setara Kas</div>
                                <small class="text-muted">Inflow POS − Pengeluaran − Restock − Pencairan Komisi − Payroll Dibayar</small>
                            </div>
                            <div class="fw-bold <?= (float) $cash_on_hand < 0 ? 'text-danger' : 'text-dark' ?>">
                                Rp <?= number_format((float) ($cash_on_hand ?? 0), 0, ',', '.') ?>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <div>
                                <div class="fw-semibold">Nilai Persediaan Produk (Batch FEFO)</div>
                                <small class="text-muted">Sisa batch aktif × harga pokok per unit</small>
                            </div>
                            <div class="fw-bold text-dark">
                                Rp <?= number_format((float) ($inventory_value ?? 0), 0, ',', '.') ?>
                            </div>
                        </div>
                    </div>
                    <div class="bg-light px-3 py-3 border-top d-flex justify-content-between fw-bold">
                        <span>TOTAL AKTIVA</span>
                        <span class="text-success">Rp <?= number_format((float) ($total_assets ?? 0), 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>

            <!-- PASIVA -->
            <div class="col-12 col-lg-6">
                <div class="border rounded-4 overflow-hidden h-100 d-flex flex-column">
                    <div class="bg-dark text-white fw-bold px-3 py-2 small text-uppercase">
                        <i class="bi bi-bank me-1 text-warning"></i> Pasiva (Kewajiban & Ekuitas)
                    </div>
                    <div class="p-3 flex-grow-1">
                        <div class="small fw-bold text-muted text-uppercase mb-1">Kewajiban (Liabilitas)</div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>Utang Komisi Kapster (Belum Cair)</span>
                            <span class="fw-semibold">Rp <?= number_format((float) ($unpaid_commissions ?? 0), 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>Utang Pajak PPN Terkumpul</span>
                            <span class="fw-semibold">Rp <?= number_format((float) ($ppn_payable ?? 0), 0, ',', '.') ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom fw-semibold small text-danger">
                            <span>Total Kewajiban</span>
                            <span>Rp <?= number_format((float) ($total_liabilities ?? 0), 0, ',', '.') ?></span>
                        </div>

                        <div class="small fw-bold text-muted text-uppercase mt-3 mb-1">Ekuitas (Modal & Laba Ditahan)</div>
                        <div class="d-flex justify-content-between py-2">
                            <span>Ekuitas Bersih Pemilik</span>
                            <span class="fw-bold text-dark">Rp <?= number_format((float) ($total_equity ?? 0), 0, ',', '.') ?></span>
                        </div>
                    </div>
                    <div class="bg-light px-3 py-3 border-top d-flex justify-content-between fw-bold">
                        <span>TOTAL PASIVA</span>
                        <span class="text-success">Rp <?= number_format((float) ($total_pasiva ?? 0), 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
