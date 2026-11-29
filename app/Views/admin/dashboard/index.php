<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$renderGrowth = static function (?float $pct): string {
    if ($pct === null) {
        return '<span class="growth-pill growth-flat">Data pembanding N/A</span>';
    }
    if ($pct > 0) {
        return '<span class="growth-pill growth-up"><i class="bi bi-arrow-up-right"></i> +' . number_format($pct, 1) . '%</span>';
    }
    if ($pct < 0) {
        return '<span class="growth-pill growth-down"><i class="bi bi-arrow-down-right"></i> ' . number_format($pct, 1) . '%</span>';
    }
    return '<span class="growth-pill growth-flat">0.0% stabil</span>';
};
?>

<!-- =====================================================================
     1. WELCOME BANNER & PERIOD FILTER BAR
     ===================================================================== -->
<div class="admin-card p-4 mb-4">
    <div class="row g-3 align-items-center justify-content-between">
        <div class="col-lg-5">
            <span class="badge rounded-pill mb-2 px-3 py-1" style="background:var(--adm-soft-pink);color:var(--adm-dark-rose);font-weight:600;">
                <i class="bi bi-stars me-1"></i>Periode Aktif: <?= esc($periodLabel) ?>
            </span>
            <h4 class="fw-bold mb-1" style="color:var(--adm-text);">Welcome Back, <?= esc(explode(' ', $adminUser['name'] ?? 'Admin')[0]) ?>!</h4>
            <p class="text-muted small mb-0">Berikut ringkasan performa <strong>GLOW BEAUTY STORE</strong> berdasarkan transaksi database aktual.</p>
        </div>

        <div class="col-lg-7">
            <form action="<?= site_url('admin/dashboard') ?>" method="get" class="d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                <input type="hidden" name="granularity" value="<?= esc($granularity) ?>">
                <?php
                $periods = [
                    'today'      => 'Hari Ini',
                    'yesterday'  => 'Kemarin',
                    '7d'         => '7 Hari',
                    '30d'        => '30 Hari',
                    'this_month' => 'Bulan Ini',
                    'last_month' => 'Bulan Lalu',
                    'this_year'  => 'Tahun Ini',
                    'custom'     => 'Custom',
                ];
                ?>
                <select name="period" id="periodSelect" class="form-select form-select-sm" style="width:auto;min-width:155px;" onchange="if(this.value!=='custom'){this.form.submit();}else{document.getElementById('customRangeBox').classList.remove('d-none');}">
                    <?php foreach ($periods as $pk => $pl): ?>
                        <option value="<?= $pk ?>" <?= $period === $pk ? 'selected' : '' ?>><?= esc($pl) ?></option>
                    <?php endforeach; ?>
                </select>

                <div id="customRangeBox" class="d-flex align-items-center gap-1 <?= $period === 'custom' ? '' : 'd-none' ?>">
                    <input type="date" name="date_from" value="<?= esc($dateFrom) ?>" class="form-control form-control-sm">
                    <span class="small text-muted">–</span>
                    <input type="date" name="date_to" value="<?= esc($dateTo) ?>" class="form-control form-control-sm">
                    <button type="submit" class="btn btn-sm btn-adm-primary py-1 px-3">Terapkan</button>
                </div>

                <?php if (admin_can('reports')): ?>
                    <a href="<?= site_url('admin/reports/sales?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)) ?>" class="btn btn-sm btn-adm-outline py-1.5 px-3">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Laporan Lengkap
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<!-- =====================================================================
     2. 10 PREMIUM KPI CARDS WITH PERIOD COMPARISON
     ===================================================================== -->
<div class="row g-3 mb-4">
    <!-- 1. Total Pendapatan (Paid Only, Separated Online vs COD) -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">1. Total Pendapatan (Lunas)</div>
                    <div class="fs-4 fw-bold mt-1" style="color:var(--adm-dark-rose);"><?= format_rupiah($kpis['paid_revenue']) ?></div>
                </div>
                <span class="kpi-icon kpi-icon-pink"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                <?= $renderGrowth($kpis['rev_growth']) ?>
                <span class="text-muted" style="font-size:0.71rem;">Online <?= format_rupiah($kpis['paid_online']) ?> • COD <?= format_rupiah($kpis['paid_cod']) ?></span>
            </div>
        </div>
    </div>

    <!-- 2. Total Penjualan (Gross Non-Cancelled) -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">2. Total Penjualan</div>
                    <div class="fs-4 fw-bold mt-1"><?= format_rupiah($kpis['gross_sales']) ?></div>
                </div>
                <span class="kpi-icon kpi-icon-gold"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <?= $renderGrowth($kpis['sales_growth']) ?>
                <span class="text-muted" style="font-size:0.72rem;">Nilai pesanan non-batal</span>
            </div>
        </div>
    </div>

    <!-- 3. Total Transaksi -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">3. Total Transaksi</div>
                    <div class="fs-4 fw-bold mt-1"><?= number_format($kpis['total_orders']) ?></div>
                </div>
                <span class="kpi-icon kpi-icon-blue"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <?= $renderGrowth($kpis['orders_growth']) ?>
                <span class="text-muted" style="font-size:0.72rem;">Pesanan pada periode ini</span>
            </div>
        </div>
    </div>

    <!-- 4. Total Pelanggan -->
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="small text-muted fw-semibold">4. Total Pelanggan</div>
                    <div class="fs-4 fw-bold mt-1"><?= number_format($kpis['total_customers']) ?></div>
                </div>
                <span class="kpi-icon kpi-icon-green"><i class="bi bi-people"></i></span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <?= $renderGrowth($kpis['cust_growth']) ?>
                <span class="text-muted" style="font-size:0.72rem;">+<?= (int) $kpis['new_customers'] ?> pelanggan baru</span>
            </div>
        </div>
    </div>

    <!-- 5. Total Produk Aktif -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">5. Produk Aktif</span>
                <i class="bi bi-box-seam text-rose"></i>
            </div>
            <div class="fs-4 fw-bold"><?= number_format($kpis['active_products']) ?></div>
            <div class="text-muted" style="font-size:0.71rem;"><?= (int) $kpis['low_stock_count'] ?> stok menipis</div>
        </div>
    </div>

    <!-- 6. Pesanan Baru -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">6. Pesanan Baru</span>
                <i class="bi bi-bell text-warning"></i>
            </div>
            <div class="fs-4 fw-bold" style="color:var(--adm-warning);"><?= number_format($kpis['new_orders']) ?></div>
            <div><?= $renderGrowth($kpis['new_orders_growth']) ?></div>
        </div>
    </div>

    <!-- 7. Pesanan Diproses -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">7. Diproses</span>
                <i class="bi bi-truck text-info"></i>
            </div>
            <div class="fs-4 fw-bold" style="color:var(--adm-info);"><?= number_format($kpis['processing_orders']) ?></div>
            <div><?= $renderGrowth($kpis['proc_growth']) ?></div>
        </div>
    </div>

    <!-- 8. Pesanan Selesai -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">8. Selesai</span>
                <i class="bi bi-patch-check text-success"></i>
            </div>
            <div class="fs-4 fw-bold" style="color:var(--adm-success);"><?= number_format($kpis['completed_orders']) ?></div>
            <div><?= $renderGrowth($kpis['comp_growth']) ?></div>
        </div>
    </div>

    <!-- 9. Pesanan COD -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">9. Pesanan COD</span>
                <i class="bi bi-cash-coin" style="color:var(--adm-rose-gold);"></i>
            </div>
            <div class="fs-4 fw-bold"><?= number_format($kpis['cod_orders']) ?></div>
            <div><?= $renderGrowth($kpis['cod_growth']) ?></div>
        </div>
    </div>

    <!-- 10. Transaksi Online -->
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">10. Online Snap</span>
                <i class="bi bi-credit-card" style="color:var(--adm-primary);"></i>
            </div>
            <div class="fs-4 fw-bold" style="color:var(--adm-primary);"><?= number_format($kpis['online_orders']) ?></div>
            <div><?= $renderGrowth($kpis['online_growth']) ?></div>
        </div>
    </div>
</div>

<!-- =====================================================================
     3. INTERACTIVE ANALYTICS CHARTS (A, B, C, D, E)
     ===================================================================== -->
<div class="row g-4 mb-4">
    <!-- Chart A: Sales Revenue + Previous Period Comparison -->
    <div class="col-xl-8">
        <div class="admin-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Grafik Pendapatan Lunas &amp; Perbandingan Periode</h6>
                    <div class="text-muted" style="font-size:0.75rem;">Menampilkan transaksi terbayar (Rp) dibandingkan periode sebelumnya</div>
                </div>
                <div class="btn-group btn-group-sm" role="group">
                    <?php foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $gk => $gl): ?>
                        <a href="<?= site_url('admin/dashboard?period=' . urlencode($period) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&granularity=' . $gk) ?>"
                           class="btn <?= $granularity === $gk ? 'btn-adm-primary py-1 px-2.5 px-2' : 'btn-light border py-1 px-2' ?>">
                            <?= $gl ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (array_sum($salesChart['current']) <= 0 && array_sum($salesChart['previous']) <= 0): ?>
                <div class="adm-empty-state">
                    <i class="bi bi-bar-chart"></i>
                    <div class="fw-semibold">Belum ada pendapatan terbayar pada rentang waktu ini</div>
                    <div class="small">Pilih rentang periode lain (misal 30 Hari atau Tahun Ini) untuk melihat tren penjualan.</div>
                </div>
            <?php else: ?>
                <div style="height: 295px;"><canvas id="chartSalesComparison"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chart B: Payment Methods Breakdown -->
    <div class="col-xl-4">
        <div class="admin-card p-4 h-100">
            <h6 class="fw-bold mb-1">Metode Pembayaran</h6>
            <div class="text-muted mb-3" style="font-size:0.75rem;">Distribusi channel pembayaran aktual</div>
            <?php if (empty($payMethodChart['values']) || array_sum($payMethodChart['values']) <= 0): ?>
                <div class="adm-empty-state">
                    <i class="bi bi-pie-chart"></i>
                    <div class="small">Belum ada data metode pembayaran pada periode ini.</div>
                </div>
            <?php else: ?>
                <div style="height: 265px;"><canvas id="chartPaymentMethods"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Chart C: Order Status -->
    <div class="col-lg-4">
        <div class="admin-card p-4 h-100">
            <h6 class="fw-bold mb-1">Distribusi Status Pesanan</h6>
            <div class="text-muted mb-3" style="font-size:0.75rem;">Status pemenuhan pesanan periode terpilih</div>
            <?php if (array_sum($orderStatusChart['values']) <= 0): ?>
                <div class="adm-empty-state"><i class="bi bi-clipboard-data"></i><div class="small">Belum ada pesanan pada periode ini.</div></div>
            <?php else: ?>
                <div style="height: 235px;"><canvas id="chartOrderStatus"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chart D: Top Product Categories -->
    <div class="col-lg-4">
        <div class="admin-card p-4 h-100">
            <h6 class="fw-bold mb-1">Kategori Produk Terlaris</h6>
            <div class="text-muted mb-3" style="font-size:0.75rem;">Berdasarkan unit terjual (pesanan valid)</div>
            <?php if (empty($catSalesChart['values']) || array_sum($catSalesChart['values']) <= 0): ?>
                <div class="adm-empty-state"><i class="bi bi-tags"></i><div class="small">Belum ada penjualan kategori pada periode ini.</div></div>
            <?php else: ?>
                <div style="height: 235px;"><canvas id="chartTopCategories"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chart E: Customer Growth -->
    <div class="col-lg-4">
        <div class="admin-card p-4 h-100">
            <h6 class="fw-bold mb-1">Pertumbuhan Pelanggan</h6>
            <div class="text-muted mb-3" style="font-size:0.75rem;">Registrasi pelanggan baru 6 bulan terakhir</div>
            <div style="height: 235px;"><canvas id="chartCustomerGrowth"></canvas></div>
        </div>
    </div>
</div>

<!-- =====================================================================
     4. TOP SELLING PRODUCTS WIDGET
     ===================================================================== -->
<div class="admin-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-bold mb-0">Top Selling Products (Produk Terlaris)</h6>
            <div class="text-muted" style="font-size:0.75rem;">Diurutkan berdasarkan unit terjual dari transaksi aktual yang valid</div>
        </div>
        <a href="<?= site_url('admin/reports/products') ?>" class="btn btn-sm btn-adm-outline py-1 px-3">Lihat Semua</a>
    </div>

    <?php if (empty($topSellingProducts)): ?>
        <div class="adm-empty-state"><i class="bi bi-box"></i><div class="small">Belum ada data produk.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Brand &amp; Kategori</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-center">Unit Terjual</th>
                        <th class="text-end">Total Pendapatan</th>
                        <th class="text-center">Stok Tersisa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topSellingProducts as $tp):
                        $eff = effective_price((float) $tp['normal_price'], $tp['discount_price'] !== null ? (float) $tp['discount_price'] : null);
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2.5 gap-2">
                                <img src="<?= product_image_url($tp['primary_image'] ?? null) ?>" width="44" height="44" class="rounded-3 object-fit-cover border flex-shrink-0" alt="">
                                <a href="<?= site_url('admin/products/' . (int) $tp['id'] . '/edit') ?>" class="fw-semibold text-dark text-decoration-none"><?= esc($tp['name']) ?></a>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold" style="color:var(--adm-rose-gold);"><?= esc($tp['brand_name']) ?></div>
                            <div class="text-muted" style="font-size:0.75rem;"><?= esc($tp['category_name']) ?></div>
                        </td>
                        <td class="text-end fw-medium"><?= format_rupiah($eff) ?></td>
                        <td class="text-center"><span class="badge rounded-pill px-2.5 px-2" style="background:var(--adm-soft-pink);color:var(--adm-dark-rose);"><?= (int) $tp['actual_sold_qty'] ?> pcs</span></td>
                        <td class="text-end fw-bold" style="color:var(--adm-dark-rose);"><?= format_rupiah($tp['actual_revenue']) ?></td>
                        <td class="text-center">
                            <?php if ((int) $tp['stock'] <= 0): ?>
                                <span class="badge rounded-pill bg-danger">Habis (0)</span>
                            <?php elseif ((int) $tp['stock'] <= (int) $tp['low_stock_alert']): ?>
                                <span class="badge rounded-pill bg-warning text-dark">Sisa <?= (int) $tp['stock'] ?></span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-success-subtle text-success"><?= (int) $tp['stock'] ?> pcs</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- =====================================================================
     5. RECENT TRANSACTIONS TABLE (SEARCH, FILTER, PAGINATION, ACTIONS)
     ===================================================================== -->
<div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h6 class="fw-bold mb-0">Transaksi Terbaru</h6>
            <div class="text-muted" style="font-size:0.75rem;">Klik baris atau tombol Detail untuk membuka rincian pesanan</div>
        </div>

        <form action="<?= site_url('admin/dashboard') ?>" method="get" class="d-flex flex-wrap gap-2">
            <input type="hidden" name="period" value="<?= esc($period) ?>">
            <input type="text" name="tx_q" value="<?= esc($txFilters['tx_q']) ?>" class="form-control form-control-sm" style="width:185px;" placeholder="Cari nomor invoice...">
            <select name="tx_method" class="form-select form-select-sm" style="width:130px;">
                <option value="">Semua Metode</option>
                <option value="midtrans" <?= $txFilters['tx_method'] === 'midtrans' ? 'selected' : '' ?>>Midtrans</option>
                <option value="cod" <?= $txFilters['tx_method'] === 'cod' ? 'selected' : '' ?>>COD</option>
            </select>
            <select name="tx_status" class="form-select form-select-sm" style="width:155px;">
                <option value="">Semua Status</option>
                <?php foreach (['pending_confirmation','pending_payment','payment_success','processing','packed','shipped','completed','cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $txFilters['tx_status'] === $st ? 'selected' : '' ?>><?= esc(order_status_label($st)) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="tx_date" value="<?= esc($txFilters['tx_date']) ?>" class="form-control form-control-sm" style="width:145px;">
            <button type="submit" class="btn btn-sm btn-adm-primary py-1 px-3">Cari</button>
        </form>
    </div>

    <?php if (empty($recentOrders)): ?>
        <div class="adm-empty-state"><i class="bi bi-inbox"></i><div class="small">Tidak ditemukan transaksi yang sesuai filter.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Nama Pelanggan</th>
                        <th>Tanggal Transaksi</th>
                        <th class="text-end">Total Pembayaran</th>
                        <th>Metode</th>
                        <th>Status Pembayaran</th>
                        <th>Status Pesanan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ro): ?>
                    <tr style="cursor:pointer;" onclick="if(!event.target.closest('a,button')){window.location='<?= site_url('admin/orders/' . (int) $ro['id']) ?>';}">
                        <td class="fw-bold"><a href="<?= site_url('admin/orders/' . (int) $ro['id']) ?>" class="text-decoration-none" style="color:var(--adm-dark-rose);"><?= esc($ro['invoice_number']) ?></a></td>
                        <td><?= esc($ro['customer_name'] ?? $ro['recipient_name']) ?></td>
                        <td class="text-muted"><?= date('d M Y, H:i', strtotime($ro['created_at'])) ?></td>
                        <td class="text-end fw-bold"><?= format_rupiah($ro['grand_total']) ?></td>
                        <td><span class="badge rounded-pill bg-light text-dark border"><?= strtoupper($ro['payment_method']) ?></span></td>
                        <td><span class="badge rounded-pill <?= payment_status_badge($ro['payment_status']) ?>"><?= esc(payment_status_label($ro['payment_status'])) ?></span></td>
                        <td><span class="badge rounded-pill <?= order_status_badge($ro['order_status']) ?>"><?= esc(order_status_label($ro['order_status'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/orders/' . (int) $ro['id']) ?>" class="btn btn-sm btn-adm-outline py-1 px-2.5 px-2">Detail</a>
                            <a href="<?= site_url('admin/orders/' . (int) $ro['id'] . '/invoice') ?>" target="_blank" class="btn btn-sm btn-light border rounded-3 py-1 px-2" title="Cetak Invoice"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $txPager->links('tx', 'glow_pager') ?>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const fmtRp = (val) => 'Rp' + Number(val || 0).toLocaleString('id-ID');
    const palette = ['#C65B83', '#8F385B', '#C6A15B', '#3985D8', '#16A36A', '#E5A12A', '#DC4C64'];
    const chartInstances = [];

    const getChartTheme = () => {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            text: isDark ? '#B9ACC4' : '#6E646D',
            grid: isDark ? 'rgba(255, 255, 255, 0.07)' : 'rgba(41, 35, 42, 0.07)',
            sliceBorder: isDark ? '#1A1620' : '#FFFFFF',
        };
    };

    const initialTheme = getChartTheme();
    Chart.defaults.color = initialTheme.text;
    Chart.defaults.borderColor = initialTheme.grid;

    // Chart A: Sales Comparison
    const elSales = document.getElementById('chartSalesComparison');
    if (elSales) {
        chartInstances.push(new Chart(elSales, {
            type: 'line',
            data: {
                labels: <?= json_encode($salesChart['labels']) ?>,
                datasets: [
                    {
                        label: 'Periode Terpilih',
                        data: <?= json_encode($salesChart['current']) ?>,
                        borderColor: '#C65B83',
                        backgroundColor: 'rgba(198, 91, 131, 0.14)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3
                    },
                    {
                        label: 'Periode Sebelumnya',
                        data: <?= json_encode($salesChart['previous']) ?>,
                        borderColor: '#C6A15B',
                        borderDash: [5, 5],
                        borderWidth: 2,
                        fill: false,
                        tension: 0.35,
                        pointRadius: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + fmtRp(ctx.parsed.y) } }
                },
                scales: {
                    x: { grid: { color: initialTheme.grid }, ticks: { color: initialTheme.text } },
                    y: {
                        beginAtZero: true,
                        grid: { color: initialTheme.grid },
                        ticks: { color: initialTheme.text, callback: (v) => fmtRp(v) }
                    }
                }
            }
        }));
    }

    // Chart B: Payment Methods
    const elPay = document.getElementById('chartPaymentMethods');
    if (elPay) {
        chartInstances.push(new Chart(elPay, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($payMethodChart['labels']) ?>,
                datasets: [{
                    data: <?= json_encode($payMethodChart['values']) ?>,
                    backgroundColor: palette,
                    borderWidth: 2,
                    borderColor: initialTheme.sliceBorder
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: initialTheme.text } },
                    tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${ctx.parsed} transaksi` } }
                }
            }
        }));
    }

    // Chart C: Order Status
    const elStatus = document.getElementById('chartOrderStatus');
    if (elStatus) {
        chartInstances.push(new Chart(elStatus, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($orderStatusChart['labels']) ?>,
                datasets: [{
                    data: <?= json_encode($orderStatusChart['values']) ?>,
                    backgroundColor: ['#E5A12A', '#C6A15B', '#3985D8', '#C65B83', '#16A36A', '#DC4C64'],
                    borderWidth: 2,
                    borderColor: initialTheme.sliceBorder
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: initialTheme.text, font: { size: 11 } } }
                }
            }
        }));
    }

    // Chart D: Top Categories
    const elCat = document.getElementById('chartTopCategories');
    if (elCat) {
        chartInstances.push(new Chart(elCat, {
            type: 'bar',
            data: {
                labels: <?= json_encode($catSalesChart['labels']) ?>,
                datasets: [{
                    label: 'Unit Terjual',
                    data: <?= json_encode($catSalesChart['values']) ?>,
                    backgroundColor: '#C65B83',
                    borderRadius: 8
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: initialTheme.grid }, ticks: { color: initialTheme.text, precision: 0 } },
                    y: { grid: { color: initialTheme.grid }, ticks: { color: initialTheme.text } }
                }
            }
        }));
    }

    // Chart E: Customer Growth
    const elCust = document.getElementById('chartCustomerGrowth');
    if (elCust) {
        chartInstances.push(new Chart(elCust, {
            type: 'line',
            data: {
                labels: <?= json_encode($custGrowthChart['labels']) ?>,
                datasets: [{
                    label: 'Pelanggan Baru',
                    data: <?= json_encode($custGrowthChart['values']) ?>,
                    borderColor: '#CF638B',
                    backgroundColor: 'rgba(207, 99, 139, 0.14)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, color: initialTheme.text } } },
                scales: {
                    x: { grid: { color: initialTheme.grid }, ticks: { color: initialTheme.text } },
                    y: { beginAtZero: true, grid: { color: initialTheme.grid }, ticks: { color: initialTheme.text, precision: 0 } }
                }
            }
        }));
    }

    window.addEventListener('glow:themechange', () => {
        const t = getChartTheme();
        Chart.defaults.color = t.text;
        Chart.defaults.borderColor = t.grid;
        chartInstances.forEach((ch) => {
            if (ch.config.type === 'doughnut') {
                ch.data.datasets.forEach((ds) => { ds.borderColor = t.sliceBorder; });
            }
            if (ch.options.plugins?.legend?.labels) {
                ch.options.plugins.legend.labels.color = t.text;
            }
            ['x', 'y'].forEach((axis) => {
                if (ch.options.scales?.[axis]) {
                    ch.options.scales[axis].grid = { ...(ch.options.scales[axis].grid || {}), color: t.grid };
                    ch.options.scales[axis].ticks = { ...(ch.options.scales[axis].ticks || {}), color: t.text };
                }
            });
            ch.update('none');
        });
    });
})();
</script>
<?= $this->endSection() ?>
