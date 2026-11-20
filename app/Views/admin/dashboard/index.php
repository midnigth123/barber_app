<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<!-- Welcome & Quick Actions Banner -->
<div class="card border-0 shadow-sm rounded-4 mb-4 text-white" style="background: linear-gradient(135deg, #111111 0%, #242424 100%);">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <span class="badge rounded-pill mb-2" style="background: rgba(212,175,55,0.2); color: #d4af37;">
                <i class="bi bi-calendar3 me-1"></i> <?= date('d M Y') ?>
            </span>
            <h4 class="fw-bold mb-1">Halo, <?= esc(session()->get('name') ?? 'User') ?>!</h4>
            <p class="text-white-50 mb-0 small">Pantau performa harian barbershop, antrean pelanggan, stok produk, dan transaksi terkini.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('admin/queues') ?>" class="btn btn-outline-light btn-sm rounded-3 px-3 py-2">
                <i class="bi bi-calendar2-check me-1"></i> Antrean (<?= (int) ($active_queue_count ?? 0) ?>)
            </a>
            <a href="<?= base_url('admin/pos') ?>" class="btn btn-gold btn-sm rounded-3 px-3 py-2">
                <i class="bi bi-cart-plus-fill me-1"></i> Buka Kasir (POS)
            </a>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Omzet Hari Ini</div>
                        <h4 class="fw-bold mb-0 text-dark">Rp <?= number_format((float) ($today_revenue ?? 0), 0, ',', '.') ?></h4>
                        <small class="text-success" style="font-size: 0.75rem;">Transaksi aktif saja</small>
                    </div>
                    <div class="rounded-3 p-2 bg-success bg-opacity-10 text-success">
                        <i class="bi bi-cash-coin fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Antrean Aktif Hari Ini</div>
                        <h4 class="fw-bold mb-0 text-dark"><?= (int) ($active_queue_count ?? 0) ?></h4>
                        <small class="text-muted" style="font-size: 0.75rem;">Menunggu & dilayani</small>
                    </div>
                    <div class="rounded-3 p-2 bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Layanan & Produk Aktif</div>
                        <h4 class="fw-bold mb-0 text-dark"><?= (int) ($total_services ?? 0) ?> <span class="text-muted fs-6 fw-normal">/</span> <?= (int) ($total_products ?? 0) ?></h4>
                        <small class="text-muted" style="font-size: 0.75rem;">Jasa / Produk retail</small>
                    </div>
                    <div class="rounded-3 p-2 bg-dark bg-opacity-10 text-dark">
                        <i class="bi bi-scissors fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Pengeluaran Bulan Ini</div>
                        <h4 class="fw-bold mb-0 text-danger">Rp <?= number_format((float) ($month_expenses ?? 0), 0, ',', '.') ?></h4>
                        <small class="text-muted" style="font-size: 0.75rem;"><?= date('M Y') ?></small>
                    </div>
                    <div class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-wallet2 fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart & Top Services -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-graph-up text-warning me-2"></i>Tren Pendapatan 7 Hari Terakhir</h6>
                <span class="badge bg-light text-muted">Transaksi Sukses</span>
            </div>
            <div class="card-body">
                <div style="height: 260px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-bold mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Layanan Terlaris Bulan Ini</h6>
            </div>
            <div class="card-body">
                <?php if (empty($top_services)): ?>
                    <div class="text-center text-muted py-5 small">
                        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                        Belum ada data layanan terjual bulan ini.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($top_services as $idx => $srv): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-dark text-warning me-2">#<?= $idx + 1 ?></span>
                                <span class="fw-semibold small"><?= esc($srv['item_name'] ?? '-') ?></span>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= (int) $srv['total_qty'] ?>x layanan</div>
                            </div>
                            <span class="fw-bold small text-success">Rp <?= number_format((float) $srv['total_sales'], 0, ',', '.') ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Alerts: Low Stock & Expiring Batches -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Peringatan Stok Menipis</h6>
                <a href="<?= base_url('admin/products/receiving') ?>" class="btn btn-sm btn-light">Restock</a>
            </div>
            <div class="card-body">
                <?php if (empty($low_stock_products)): ?>
                    <div class="text-center text-muted py-4 small">Semua stok produk aktif dalam kondisi aman.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-center">Sisa Stok</th>
                                    <th class="text-center">Min. Stok</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $low): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= esc($low['product_name']) ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= (int) $low['stock'] <= 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                            <?= (int) $low['stock'] ?> pcs
                                        </span>
                                    </td>
                                    <td class="text-center text-muted small"><?= (int) ($low['min_stock'] ?? 5) ?> pcs</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-hourglass-split text-danger me-2"></i>Batch Mendekati / Lewat Kedaluwarsa</h6>
                <a href="<?= base_url('admin/products/waste') ?>" class="btn btn-sm btn-light">Kelola Waste</a>
            </div>
            <div class="card-body">
                <?php if (empty($expiring_batches)): ?>
                    <div class="text-center text-muted py-4 small">Tidak ada batch kedaluwarsa dalam 30 hari ke depan.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk / Batch</th>
                                    <th class="text-center">Sisa</th>
                                    <th class="text-end">Kedaluwarsa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expiring_batches as $exp): ?>
                                <?php $isExpired = strtotime($exp['expired_date']) < strtotime(date('Y-m-d')); ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold small"><?= esc($exp['product_name']) ?></div>
                                        <small class="text-muted"><?= esc($exp['batch_number']) ?></small>
                                    </td>
                                    <td class="text-center small fw-semibold"><?= (int) $exp['qty_remaining'] ?> pcs</td>
                                    <td class="text-end">
                                        <span class="badge <?= $isExpired ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                            <?= $isExpired ? 'EXPIRED ' : '' ?><?= esc(date('d M Y', strtotime($exp['expired_date']))) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-receipt text-dark me-2"></i>Transaksi Terbaru</h6>
        <a href="<?= base_url('admin/reports/transactions') ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">Lihat Semua Laporan</a>
    </div>
    <div class="card-body">
        <?php if (empty($recent_transactions)): ?>
            <div class="text-center text-muted py-4 small">Belum ada transaksi tercatat.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Waktu</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $trx): ?>
                        <?php $isCancelled = ($trx['status'] ?? 'success') === 'cancelled'; ?>
                        <tr>
                            <td class="fw-bold small"><?= esc($trx['invoice_code']) ?></td>
                            <td class="text-muted small"><?= esc(date('d M Y H:i', strtotime($trx['created_at']))) ?></td>
                            <td class="small"><?= esc($trx['customer_name']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($trx['payment_method']) ?></span></td>
                            <td class="text-end fw-bold small <?= $isCancelled ? 'text-decoration-line-through text-muted' : 'text-dark' ?>">
                                Rp <?= number_format((float) $trx['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isCancelled): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger">Dibatalkan</span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">Sukses</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;

        const labels = <?= json_encode($chart_labels ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const dataValues = <?= json_encode($chart_data ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Omzet Harian (Rp)',
                    data: dataValues,
                    borderColor: '#d4af37',
                    backgroundColor: 'rgba(212, 175, 55, 0.14)',
                    borderWidth: 3,
                    pointBackgroundColor: '#111111',
                    pointBorderColor: '#d4af37',
                    pointRadius: 4,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (c) => 'Rp ' + Number(c.parsed.y || 0).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    })();
</script>
<?= $this->endSection() ?>
