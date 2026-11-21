<?= $this->extend('admin/layout/main') ?>

<?= $this->section('content') ?>
<?php
$exportQuery = http_build_query(array_filter([
    'start_date'     => $start_date ?? '',
    'end_date'       => $end_date ?? '',
    'payment_method' => $payment_method ?? '',
    'status'         => $status_filter ?? '',
]));
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-1">Laporan Transaksi Penjualan</h5>
        <p class="text-muted small mb-0">Filter berdasarkan tanggal, metode pembayaran, atau status; lihat detail item, cetak ulang struk, atau batalkan transaksi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/reports/transactions/export' . ($exportQuery ? '?' . $exportQuery : '')) ?>" class="btn btn-outline-success btn-sm rounded-3 px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm rounded-3 px-3">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
</div>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('admin/reports/transactions') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($start_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($end_date ?? '') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Metode Bayar</label>
                <select name="payment_method" class="form-select form-select-sm">
                    <option value="">Semua Metode</option>
                    <option value="Cash" <?= ($payment_method ?? '') === 'Cash' ? 'selected' : '' ?>>Tunai (Cash)</option>
                    <option value="QRIS" <?= ($payment_method ?? '') === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                    <option value="Transfer" <?= ($payment_method ?? '') === 'Transfer' ? 'selected' : '' ?>>Transfer Bank</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="success" <?= ($status_filter ?? '') === 'success' ? 'selected' : '' ?>>Sukses</option>
                    <option value="cancelled" <?= ($status_filter ?? '') === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-sm flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="<?= base_url('admin/reports/transactions') ?>" class="btn btn-light btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Omzet Aktif (<?= (int) ($total_trx ?? 0) ?> trx)</div>
                <h5 class="fw-bold text-success mb-0">Rp <?= number_format((float) ($total_revenue ?? 0), 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Tunai (Cash)</div>
                <h5 class="fw-bold mb-0">Rp <?= number_format((float) ($payment_totals['Cash'] ?? 0), 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">QRIS</div>
                <h5 class="fw-bold mb-0">Rp <?= number_format((float) ($payment_totals['QRIS'] ?? 0), 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Transfer Bank</div>
                <h5 class="fw-bold mb-0">Rp <?= number_format((float) ($payment_totals['Transfer'] ?? 0), 0, ',', '.') ?></h5>
            </div>
        </div>
    </div>
</div>

<!-- Transactions Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <?php if (empty($transactions)): ?>
            <div class="text-center py-5 text-muted small">Tidak ada transaksi ditemukan untuk filter ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Invoice</th>
                            <th>Waktu</th>
                            <th>Pelanggan & Kasir</th>
                            <th>Metode</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-4 no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $trx): ?>
                        <?php $isCancelled = ($trx['status'] ?? 'success') === 'cancelled'; ?>
                        <tr class="<?= $isCancelled ? 'table-light text-muted' : '' ?>">
                            <td class="ps-4 fw-bold small"><?= esc($trx['invoice_code']) ?></td>
                            <td class="small"><?= esc(date('d M Y H:i', strtotime($trx['created_at']))) ?></td>
                            <td class="small">
                                <div class="fw-semibold text-dark"><?= esc($trx['customer_name']) ?></div>
                                <small class="text-muted">Kasir: <?= esc($trx['cashier_name'] ?? '-') ?></small>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= esc($trx['payment_method']) ?></span></td>
                            <td class="text-end fw-bold small <?= $isCancelled ? 'text-decoration-line-through text-muted' : 'text-dark' ?>">
                                Rp <?= number_format((float) $trx['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="text-center">
                                <?php if ($isCancelled): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger" title="<?= esc($trx['cancellation_reason'] ?? '') ?>">
                                        Dibatalkan
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">Sukses</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4 no-print">
                                <button type="button" class="btn btn-sm btn-outline-dark btn-trx-detail" data-id="<?= (int) $trx['id'] ?>">
                                    <i class="bi bi-eye"></i> Detail
                                </button>
                                <?php if (! $isCancelled): ?>
                                    <a href="<?= base_url('admin/pos/receipt/' . (int) $trx['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Cetak Struk">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <?php if (strtolower((string) session()->get('role')) === 'admin'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-trx-cancel"
                                        data-id="<?= (int) $trx['id'] ?>"
                                        data-invoice="<?= esc($trx['invoice_code']) ?>">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                    <?php endif; ?>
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

<!-- MODAL DETAIL TRANSAKSI -->
<div class="modal fade" id="trxDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Detail Transaksi: <span id="detailInvoiceCode" class="text-warning"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3" id="trxDetailBody">
                <div class="text-center py-4 text-muted">Memuat detail...</div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <a href="#" id="detailReceiptBtn" class="btn btn-dark-gold d-none"><i class="bi bi-printer me-1"></i> Cetak Struk</a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BATALKAN TRANSAKSI -->
<div class="modal fade" id="cancelTrxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Batalkan Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelTrxForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body pt-3">
                    <p class="small">Anda akan membatalkan invoice <strong id="cancelInvoiceLabel">-</strong>. Stok produk (beserta batch FEFO) akan otomatis dikembalikan dan komisi layanan dinonaktifkan.</p>
                    <div>
                        <label class="form-label small fw-semibold">Alasan Pembatalan *</label>
                        <textarea name="cancellation_reason" class="form-control" rows="3" placeholder="Contoh: Salah input item / pelanggan membatalkan" required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Konfirmasi Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.querySelectorAll('.btn-trx-detail').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.dataset.id;
            const body = document.getElementById('trxDetailBody');
            const receiptBtn = document.getElementById('detailReceiptBtn');
            receiptBtn.classList.add('d-none');
            body.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Memuat rincian transaksi...</div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('trxDetailModal')).show();

            try {
                const res = await fetch('<?= base_url('admin/reports/transaction-detail') ?>/' + id, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                const trx = data.transaction || {};
                const details = data.details || [];

                document.getElementById('detailInvoiceCode').textContent = trx.invoice_code || '';
                if ((trx.status || 'success') !== 'cancelled') {
                    receiptBtn.href = '<?= base_url('admin/pos/receipt') ?>/' + id;
                    receiptBtn.classList.remove('d-none');
                }

                const rows = details.map(item => `
                    <tr>
                        <td>
                            <div class="fw-semibold">${escapeHtml(item.item_name || (item.item_type === 'service' ? 'Layanan Cukur' : 'Produk'))}</div>
                            <small class="text-muted">${item.item_type === 'service' ? ('Kapster: ' + escapeHtml(item.barber_name || '-')) : ('Batch: ' + escapeHtml(item.batch_number || '-'))}</small>
                        </td>
                        <td class="text-center">${Number(item.quantity || 0)}</td>
                        <td class="text-end">Rp ${Math.round(Number(item.price || 0)).toLocaleString('id-ID')}</td>
                        <td class="text-end fw-bold">Rp ${Math.round(Number(item.price || 0) * Number(item.quantity || 0)).toLocaleString('id-ID')}</td>
                    </tr>
                `).join('');

                const cancelNotice = (trx.status === 'cancelled')
                    ? `<div class="alert alert-danger small py-2 mb-3"><strong>Dibatalkan:</strong> ${escapeHtml(trx.cancellation_reason || '-')}</div>`
                    : '';

                body.innerHTML = `
                    ${cancelNotice}
                    <div class="row g-2 mb-3 small">
                        <div class="col-6"><strong>Pelanggan:</strong> ${escapeHtml(trx.customer_name || '-')}</div>
                        <div class="col-6"><strong>Kasir:</strong> ${escapeHtml(trx.cashier_name || '-')}</div>
                        <div class="col-6"><strong>Metode:</strong> ${escapeHtml(trx.payment_method || '-')}</div>
                        <div class="col-6"><strong>Tanggal:</strong> ${escapeHtml(trx.created_at || '-')}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                            <tfoot>
                                <tr><td colspan="3" class="text-end small text-muted">Diskon</td><td class="text-end small text-danger">- Rp ${Math.round(Number(trx.discount_amount || 0)).toLocaleString('id-ID')}</td></tr>
                                <tr><td colspan="3" class="text-end small text-muted">PPN (${Number(trx.ppn_percentage || 0)}%)</td><td class="text-end small">Rp ${Math.round(Number(trx.ppn_amount || 0)).toLocaleString('id-ID')}</td></tr>
                                <tr><td colspan="3" class="text-end fw-bold">Total Tagihan</td><td class="text-end fw-bold text-success">Rp ${Math.round(Number(trx.total_amount || 0)).toLocaleString('id-ID')}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                `;
            } catch (err) {
                body.innerHTML = '<div class="alert alert-danger mb-0">Gagal memuat detail transaksi.</div>';
            }
        });
    });

    document.querySelectorAll('.btn-trx-cancel').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('cancelTrxForm').action = '<?= base_url('admin/reports/cancel-transaction') ?>/' + this.dataset.id;
            document.getElementById('cancelInvoiceLabel').textContent = this.dataset.invoice;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('cancelTrxModal')).show();
        });
    });
</script>
<?= $this->endSection() ?>
