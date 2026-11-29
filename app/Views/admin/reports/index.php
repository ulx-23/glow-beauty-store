<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4 mb-4">
    <form action="<?= site_url('admin/reports') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc($dateFrom) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="date_to" value="<?= esc($dateTo) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Metode Pembayaran</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">Semua Metode</option>
                <option value="midtrans" <?= $method === 'midtrans' ? 'selected' : '' ?>>Midtrans Online</option>
                <option value="cod" <?= $method === 'cod' ? 'selected' : '' ?>>COD</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-glow px-3">Tampilkan</button>
            <a href="<?= site_url('admin/reports/export-csv?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&payment_method=' . urlencode($method)) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="bi bi-download me-1"></i>Export CSV
            </a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Pendapatan Lunas</div>
            <div class="fs-5 fw-bold text-rose mt-1"><?= format_rupiah($summary['paid_revenue'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Omzet Kotor (Non-Batal)</div>
            <div class="fs-5 fw-bold mt-1"><?= format_rupiah($summary['gross_sales'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Jumlah Transaksi</div>
            <div class="fs-5 fw-bold mt-1"><?= (int) ($summary['total_orders'] ?? 0) ?> <span class="small fw-normal text-muted">(Batal: <?= (int) ($summary['cancelled_count'] ?? 0) ?>)</span></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="small text-muted">Online vs COD</div>
            <div class="fs-6 fw-bold mt-1">Midtrans: <?= (int) ($summary['midtrans_count'] ?? 0) ?> &bull; COD: <?= (int) ($summary['cod_count'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="admin-card p-4 h-100">
            <h6 class="fw-bold mb-3">Tren Penjualan Periode Terpilih</h6>
            <canvas id="reportChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="admin-card p-4 h-100">
            <h6 class="fw-bold mb-3">Top Produk Terjual pada Periode Ini</h6>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead class="table-light"><tr><th>Produk</th><th class="text-center">Qty</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($topProducts as $tp): ?>
                        <tr>
                            <td><?= esc($tp['product_name']) ?></td>
                            <td class="text-center"><?= (int) $tp['qty_sold'] ?></td>
                            <td class="text-end fw-semibold"><?= format_rupiah($tp['revenue']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="admin-card p-4">
    <h6 class="fw-bold mb-3">Rincian Transaksi</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr><th>Invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Metode</th><th>Pembayaran</th><th>Status</th><th class="text-end">Grand Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="<?= site_url('admin/orders/' . (int) $o['id']) ?>" class="fw-bold"><?= esc($o['invoice_number']) ?></a></td>
                    <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                    <td><?= esc($o['customer_name'] ?? $o['recipient_name']) ?></td>
                    <td><?= strtoupper($o['payment_method']) ?></td>
                    <td><span class="badge rounded-pill <?= payment_status_badge($o['payment_status']) ?>"><?= esc(payment_status_label($o['payment_status'])) ?></span></td>
                    <td><span class="badge rounded-pill <?= order_status_badge($o['order_status']) ?>"><?= esc(order_status_label($o['order_status'])) ?></span></td>
                    <td class="text-end fw-bold text-rose"><?= format_rupiah($o['grand_total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('reportChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($dailyRows, 'dt')) ?>,
        datasets: [{
            label: 'Total Penjualan (Rp)',
            data: <?= json_encode(array_map(fn($r) => (float) $r['total_amount'], $dailyRows)) ?>,
            backgroundColor: '#A94F73',
            borderRadius: 6
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
<?= $this->endSection() ?>
