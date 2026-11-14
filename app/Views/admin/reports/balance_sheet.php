<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid px-4">
    <h1 class="mt-4 mb-4"><i class="bi bi-bank text-info"></i> <?= $title ?></h1>
    <p class="text-muted">Menampilkan posisi keuangan kumulatif (Aset, Kewajiban, dan Modal) secara <em>real-time</em>.</p>

    <div class="row">
        <!-- Kolom Kiri: AKTIVA (ASSETS) -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="m-0"><i class="bi bi-wallet2"></i> Aktiva (Aset)</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless align-middle">
                        <tr>
                            <td>
                                <strong>Kas di Tangan / Bank</strong><br>
                                <small class="text-muted">Akumulasi total pendapatan dikurangi total pengeluaran</small>
                            </td>
                            <td class="text-end fw-bold">Rp <?= number_format($cash_on_hand, 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Persediaan Barang (Inventory)</strong><br>
                                <small class="text-muted">Total nilai stok produk × harga modal</small>
                            </td>
                            <td class="text-end fw-bold">Rp <?= number_format($inventory_asset, 0, ',', '.') ?></td>
                        </tr>
                        <tr class="border-top border-2 bg-light">
                            <td class="fw-bold text-primary">TOTAL ASET</td>
                            <td class="text-end fw-bold text-primary">Rp <?= number_format($total_assets, 0, ',', '.') ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: PASIVA (LIABILITIES & EQUITY) -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="m-0"><i class="bi bi-shield-check"></i> Kewajiban & Ekuitas (Pasiva)</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless align-middle">
                        <tr>
                            <td>
                                <strong>Utang Usaha (Liabilitas)</strong><br>
                                <small class="text-muted">Kewajiban lancar / utang supplier</small>
                            </td>
                            <td class="text-end fw-bold">Rp <?= number_format($total_liabilities, 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>
                                <strong>Modal Usaha (Ekuitas)</strong><br>
                                <small class="text-muted">Nilai bersih modal dan akumulasi laba</small>
                            </td>
                            <td class="text-end fw-bold">Rp <?= number_format($total_equity, 0, ',', '.') ?></td>
                        </tr>
                        <tr class="border-top border-2 bg-light">
                            <td class="fw-bold text-success">TOTAL PASIVA</td>
                            <td class="text-end fw-bold text-success">Rp <?= number_format($total_assets, 0, ',', '.') ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>