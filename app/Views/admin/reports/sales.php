<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Filter & Export Bar -->
<div class="admin-card p-4 mb-4 no-print">
    <form action="<?= site_url('admin/reports/sales') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Pengelompokan</label>
            <select name="period" class="form-select form-select-sm">
                <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Harian</option>
                <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>Mingguan</option>
                <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Bulanan</option>
                <option value="yearly" <?= $period === 'yearly' ? 'selected' : '' ?>>Tahunan</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc($dateFrom) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="date_to" value="<?= esc($dateTo) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Metode</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">Semua Metode</option>
                <option value="midtrans" <?= $method === 'midtrans' ? 'selected' : '' ?>>Midtrans</option>
                <option value="cod" <?= $method === 'cod' ? 'selected' : '' ?>>COD</option>
            </select>
        </div>
        <div class="col-md-4 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-sm btn-adm-primary px-3">Tampilkan</button>
            <a href="<?= current_url() . '?' . http_build_query(array_merge($_GET, ['export' => 'excel'])) ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-light border rounded-3"><i class="bi bi-printer me-1"></i>Print / PDF</button>
        </div>
    </form>
</div>

<!-- Summary Strip -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-muted">Total Pendapatan Lunas</div>
            <div class="fs-4 fw-bold mt-1" style="color:var(--adm-dark-rose);"><?= format_rupiah($summary['paid_revenue'] ?? 0) ?></div>
            <div class="text-muted" style="font-size:0.72rem;">Tidak menghitung pesanan batal</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-muted">Pendapatan Midtrans vs COD</div>
            <div class="fw-bold mt-1">Midtrans: <?= format_rupiah($summary['midtrans_paid_rev'] ?? 0) ?></div>
            <div class="small text-muted">COD Lunas: <?= format_rupiah($summary['cod_paid_rev'] ?? 0) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-muted">Pembayaran Berhasil</div>
            <div class="fs-4 fw-bold text-success mt-1"><?= (int) ($summary['success_payments'] ?? 0) ?> Transaksi</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="small text-muted">Gagal / Batal</div>
            <div class="fs-4 fw-bold text-danger mt-1"><?= (int) ($summary['failed_payments'] ?? 0) ?> <span class="small fw-normal text-muted">(Batal: <?= (int) ($summary['cancelled_count'] ?? 0) ?>)</span></div>
        </div>
    </div>
</div>

<!-- Chart -->
<div class="admin-card p-4 mb-4">
    <h6 class="fw-bold mb-3">Grafik Pendapatan Lunas Berdasarkan Periode</h6>
    <?php if (empty($trendRows)): ?>
        <div class="adm-empty-state"><i class="bi bi-bar-chart"></i><div class="small">Tidak ada data penjualan lunas pada periode terpilih.</div></div>
    <?php else: ?>
        <div style="height: 260px;"><canvas id="salesReportChart"></canvas></div>
    <?php endif; ?>
</div>

<!-- Transactions Table -->
<div class="admin-card p-4">
    <h6 class="fw-bold mb-3">Rincian Transaksi Periode <?= esc($dateFrom) ?> s/d <?= esc($dateTo) ?></h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead>
                <tr><th>Invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Metode</th><th>Pembayaran</th><th>Status</th><th class="text-end">Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td class="fw-bold"><?= esc($o['invoice_number']) ?></td>
                    <td><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
                    <td><?= esc($o['customer_name'] ?? $o['recipient_name']) ?></td>
                    <td><?= strtoupper($o['payment_method']) ?></td>
                    <td><span class="badge rounded-pill <?= payment_status_badge($o['payment_status']) ?>"><?= esc(payment_status_label($o['payment_status'])) ?></span></td>
                    <td><span class="badge rounded-pill <?= order_status_badge($o['order_status']) ?>"><?= esc(order_status_label($o['order_status'])) ?></span></td>
                    <td class="text-end fw-bold"><?= format_rupiah($o['grand_total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (! empty($trendRows)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const getTheme = () => {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            text: isDark ? '#B9ACC4' : '#6E646D',
            grid: isDark ? 'rgba(255, 255, 255, 0.07)' : 'rgba(41, 35, 42, 0.07)',
        };
    };
    const t0 = getTheme();
    const reportChart = new Chart(document.getElementById('salesReportChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($trendRows, 'period_key')) ?>,
            datasets: [{
                label: 'Pendapatan Lunas (Rp)',
                data: <?= json_encode(array_map(fn($r) => (float) $r['paid_amount'], $trendRows)) ?>,
                backgroundColor: '#C65B83',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: t0.text } },
                tooltip: { callbacks: { label: (ctx) => 'Rp' + Number(ctx.parsed.y).toLocaleString('id-ID') } }
            },
            scales: {
                x: { grid: { color: t0.grid }, ticks: { color: t0.text } },
                y: { beginAtZero: true, grid: { color: t0.grid }, ticks: { color: t0.text } }
            }
        }
    });

    window.addEventListener('glow:themechange', () => {
        const t = getTheme();
        reportChart.options.plugins.legend.labels.color = t.text;
        reportChart.options.scales.x.grid.color = t.grid;
        reportChart.options.scales.x.ticks.color = t.text;
        reportChart.options.scales.y.grid.color = t.grid;
        reportChart.options.scales.y.ticks.color = t.text;
        reportChart.update('none');
    });
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
