<?php

namespace App\Controllers\Admin;

use App\Models\CustomerInquiryModel;
use App\Models\OrderModel;
use App\Models\OrderRefundModel;
use App\Models\ProductModel;
use App\Models\UserModel;

class DashboardController extends AdminBaseController
{
    public function index(): string
    {
        $db           = \Config\Database::connect();
        $orderModel   = new OrderModel();
        $productModel = new ProductModel();
        $userModel    = new UserModel();

        // 1. Resolve Period Filter & Previous Comparison Window
        $period      = trim((string) ($this->request->getGet('period') ?: '30d'));
        $granularity = trim((string) ($this->request->getGet('granularity') ?: 'daily'));
        $customFrom  = trim((string) $this->request->getGet('date_from'));
        $customTo    = trim((string) $this->request->getGet('date_to'));

        [$startDate, $endDate, $prevStart, $prevEnd, $periodLabel] = $this->resolvePeriodWindow($period, $customFrom, $customTo);

        // 2. Compute Current Period vs Previous Period Metrics Strictly from DB
        $currStats = $this->aggregateOrderWindow($db, $startDate, $endDate);
        $prevStats = $this->aggregateOrderWindow($db, $prevStart, $prevEnd);

        $currCustCount = $userModel->where('role_id', 3)->where('created_at >=', $startDate)->where('created_at <=', $endDate)->countAllResults();
        $prevCustCount = $userModel->where('role_id', 3)->where('created_at >=', $prevStart)->where('created_at <=', $prevEnd)->countAllResults();

        $totalCustomersAll = $userModel->where('role_id', 3)->countAllResults();
        $activeProducts    = $productModel->where('status', 'active')->countAllResults();
        $lowStockCount     = $productModel->where('stock <= low_stock_alert', null, false)->countAllResults();

        $kpis = [
            'paid_revenue'      => $currStats['paid_revenue'],
            'paid_online'       => $currStats['paid_online'],
            'paid_cod'          => $currStats['paid_cod'],
            'rev_growth'        => $this->calcGrowth($currStats['paid_revenue'], $prevStats['paid_revenue']),

            'gross_sales'       => $currStats['gross_sales'],
            'sales_growth'      => $this->calcGrowth($currStats['gross_sales'], $prevStats['gross_sales']),

            'total_orders'      => $currStats['total_orders'],
            'orders_growth'     => $this->calcGrowth((float) $currStats['total_orders'], (float) $prevStats['total_orders']),

            'total_customers'   => $totalCustomersAll,
            'new_customers'     => $currCustCount,
            'cust_growth'       => $this->calcGrowth((float) $currCustCount, (float) $prevCustCount),

            'active_products'   => $activeProducts,
            'low_stock_count'   => $lowStockCount,

            'new_orders'        => $currStats['new_orders'],
            'new_orders_growth' => $this->calcGrowth((float) $currStats['new_orders'], (float) $prevStats['new_orders']),

            'processing_orders' => $currStats['processing_orders'],
            'proc_growth'       => $this->calcGrowth((float) $currStats['processing_orders'], (float) $prevStats['processing_orders']),

            'completed_orders'  => $currStats['completed_orders'],
            'comp_growth'       => $this->calcGrowth((float) $currStats['completed_orders'], (float) $prevStats['completed_orders']),

            'cod_orders'        => $currStats['cod_orders'],
            'cod_growth'        => $this->calcGrowth((float) $currStats['cod_orders'], (float) $prevStats['cod_orders']),

            'online_orders'     => $currStats['online_orders'],
            'online_growth'     => $this->calcGrowth((float) $currStats['online_orders'], (float) $prevStats['online_orders']),
        ];

        // 3. Chart A: Sales Trend (Daily / Weekly / Monthly / Yearly + Comparison)
        $salesChart = $this->buildSalesChart($db, $startDate, $endDate, $prevStart, $prevEnd, $granularity);

        // 4. Chart B: Payment Methods Breakdown (Actual DB Transactions)
        $payMethodRows = $db->query("
            SELECT
                CASE
                    WHEN o.payment_method = 'cod' THEN 'COD'
                    WHEN p.payment_type = 'qris' THEN 'QRIS'
                    WHEN p.payment_type IN ('bank_transfer', 'echannel', 'permata') THEN 'Virtual Account'
                    WHEN p.payment_type IN ('gopay', 'shopeepay', 'dana') THEN 'E-Wallet'
                    WHEN p.payment_type = 'credit_card' THEN 'Kartu Kredit/Debit'
                    ELSE 'Midtrans Lainnya'
                END AS channel_label,
                COUNT(DISTINCT o.id) AS total_tx
            FROM orders o
            LEFT JOIN payments p ON p.order_id = o.id
            WHERE o.deleted_at IS NULL AND o.order_status != 'cancelled'
              AND o.created_at BETWEEN ? AND ?
            GROUP BY channel_label
            ORDER BY total_tx DESC
        ", [$startDate, $endDate])->getResultArray();

        // 5. Chart C: Order Status Breakdown
        $statusRows = $db->query("
            SELECT order_status, COUNT(*) AS cnt
            FROM orders
            WHERE deleted_at IS NULL AND created_at BETWEEN ? AND ?
            GROUP BY order_status
        ", [$startDate, $endDate])->getResultArray();
        $statusMap = [];
        foreach ($statusRows as $sr) {
            $statusMap[$sr['order_status']] = (int) $sr['cnt'];
        }
        $orderStatusChart = [
            'labels' => ['Menunggu Konfirmasi', 'Menunggu Pembayaran', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'],
            'values' => [
                $statusMap['pending_confirmation'] ?? 0,
                ($statusMap['pending_payment'] ?? 0) + ($statusMap['payment_success'] ?? 0),
                ($statusMap['processing'] ?? 0) + ($statusMap['packed'] ?? 0),
                $statusMap['shipped'] ?? 0,
                $statusMap['completed'] ?? 0,
                $statusMap['cancelled'] ?? 0,
            ],
        ];

        // 6. Chart D: Best-Selling Categories (Actual Sold Units in Non-Cancelled Orders)
        $catSalesRows = $db->query("
            SELECT c.name AS category_name, COALESCE(SUM(oi.quantity), 0) AS qty_sold
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN products p ON p.id = oi.product_id
            JOIN categories c ON c.id = p.category_id
            WHERE o.deleted_at IS NULL AND o.order_status != 'cancelled'
              AND o.created_at BETWEEN ? AND ?
            GROUP BY c.id, c.name
            ORDER BY qty_sold DESC
            LIMIT 7
        ", [$startDate, $endDate])->getResultArray();

        // 7. Chart E: Customer Growth (Last 6 Months Actual Registrations)
        $custGrowthLabels = [];
        $custGrowthValues = [];
        $custRows = $db->query("
            SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
            FROM users
            WHERE deleted_at IS NULL AND role_id = 3
              AND created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ")->getResultArray();
        $custMap = [];
        foreach ($custRows as $cr) {
            $custMap[$cr['ym']] = (int) $cr['total'];
        }
        for ($i = 5; $i >= 0; $i--) {
            $ym                 = date('Y-m', strtotime("-{$i} months"));
            $custGrowthLabels[] = date('M Y', strtotime($ym . '-01'));
            $custGrowthValues[] = $custMap[$ym] ?? 0;
        }

        // 8. Top Selling Products Widget (Ranked strictly by valid non-cancelled order items!)
        $topSellingProducts = $db->query("
            SELECT
                p.id, p.name, p.slug, p.normal_price, p.discount_price, p.stock, p.low_stock_alert,
                b.name AS brand_name, c.name AS category_name,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) AS primary_image,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL AND o.order_status != 'cancelled' AND o.deleted_at IS NULL THEN oi.quantity ELSE 0 END), 0) AS actual_sold_qty,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL AND o.payment_status = 'paid' AND o.order_status != 'cancelled' AND o.deleted_at IS NULL THEN oi.line_total ELSE 0 END), 0) AS actual_revenue
            FROM products p
            LEFT JOIN brands b ON b.id = p.brand_id
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id
            WHERE p.deleted_at IS NULL
            GROUP BY p.id
            ORDER BY actual_sold_qty DESC, p.sold_count DESC
            LIMIT 6
        ")->getResultArray();

        // 9. Recent Transactions Table with Search, Filter, & Pagination
        $txSearch = trim((string) $this->request->getGet('tx_q'));
        $txStatus = trim((string) $this->request->getGet('tx_status'));
        $txMethod = trim((string) $this->request->getGet('tx_method'));
        $txDate   = trim((string) $this->request->getGet('tx_date'));

        $txBuilder = $orderModel->select('orders.*, users.name as customer_name')
            ->join('users', 'users.id = orders.user_id', 'left');

        if ($txSearch !== '') {
            $txBuilder->groupStart()
                ->like('orders.invoice_number', $txSearch)
                ->orLike('orders.order_code', $txSearch)
                ->orLike('orders.recipient_name', $txSearch)
                ->groupEnd();
        }
        if ($txStatus !== '') {
            $txBuilder->where('orders.order_status', $txStatus);
        }
        if (in_array($txMethod, ['cod', 'midtrans'], true)) {
            $txBuilder->where('orders.payment_method', $txMethod);
        }
        if ($txDate !== '') {
            $txBuilder->where('DATE(orders.created_at)', $txDate);
        }

        $recentOrders = $txBuilder->orderBy('orders.created_at', 'DESC')->paginate(8, 'tx');

        return $this->renderAdmin('admin/dashboard/index', [
            'pageTitle'          => 'Dashboard Overview',
            'activeMenu'         => 'dashboard',
            'period'             => $period,
            'periodLabel'        => $periodLabel,
            'granularity'        => $granularity,
            'dateFrom'           => substr($startDate, 0, 10),
            'dateTo'             => substr($endDate, 0, 10),
            'kpis'               => $kpis,
            'salesChart'         => $salesChart,
            'payMethodChart'     => [
                'labels' => array_column($payMethodRows, 'channel_label'),
                'values' => array_map(fn($r) => (int) $r['total_tx'], $payMethodRows),
            ],
            'orderStatusChart'   => $orderStatusChart,
            'catSalesChart'      => [
                'labels' => array_column($catSalesRows, 'category_name'),
                'values' => array_map(fn($r) => (int) $r['qty_sold'], $catSalesRows),
            ],
            'custGrowthChart'    => [
                'labels' => $custGrowthLabels,
                'values' => $custGrowthValues,
            ],
            'topSellingProducts' => $topSellingProducts,
            'recentOrders'       => $recentOrders,
            'txPager'            => $orderModel->pager,
            'txFilters'          => ['tx_q' => $txSearch, 'tx_status' => $txStatus, 'tx_method' => $txMethod, 'tx_date' => $txDate],
        ]);
    }

    /**
     * AJAX Polling Endpoint: Live Notifications & Counters
     */
    public function apiNotifications()
    {
        $orderModel   = new OrderModel();
        $productModel = new ProductModel();

        $pendingOrders = $orderModel->whereIn('order_status', ['pending_confirmation', 'pending_payment', 'payment_success'])->countAllResults();
        $lowStock      = $productModel->where('stock <= low_stock_alert', null, false)->countAllResults();
        $openInq       = (new CustomerInquiryModel())->where('status', 'open')->countAllResults();
        $pendingRef    = (new OrderRefundModel())->where('status', 'requested')->countAllResults();
        $paidCount     = (new OrderModel())->where('payment_status', 'paid')->countAllResults();

        $latest = (new OrderModel())->orderBy('id', 'DESC')->first();

        return $this->response->setJSON([
            'status'         => true,
            'badge_total'    => $pendingOrders + $lowStock + $openInq + $pendingRef,
            'pending_orders' => $pendingOrders,
            'low_stock'      => $lowStock,
            'paid_count'     => $paidCount,
            'latest_order'   => $latest ? [
                'id'       => (int) $latest['id'],
                'invoice'  => $latest['invoice_number'],
                'customer' => $latest['recipient_name'],
                'total'    => format_rupiah($latest['grand_total']),
                'method'   => strtoupper($latest['payment_method']),
            ] : null,
            'items'          => $this->buildLiveNotifications(),
        ]);
    }

    /**
     * AJAX Global Search across Products, Orders/Invoices, and Customers
     */
    public function apiGlobalSearch()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->response->setJSON(['results' => []]);
        }

        $results = [];
        $db      = \Config\Database::connect();

        if (admin_can('orders')) {
            $orders = $db->table('orders')
                ->select('id, invoice_number, recipient_name, grand_total, order_status')
                ->where('deleted_at IS NULL', null, false)
                ->groupStart()
                    ->like('invoice_number', $q)
                    ->orLike('order_code', $q)
                    ->orLike('recipient_name', $q)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->limit(4)
                ->get()
                ->getResultArray();
            foreach ($orders as $o) {
                $results[] = [
                    'type'     => 'Pesanan',
                    'title'    => $o['invoice_number'],
                    'subtitle' => $o['recipient_name'] . ' • ' . format_rupiah($o['grand_total']) . ' (' . order_status_label($o['order_status']) . ')',
                    'url'      => site_url('admin/orders/' . (int) $o['id']),
                ];
            }
        }

        if (admin_can('catalog')) {
            $prods = $db->table('products')
                ->select('id, name, sku, stock, normal_price, discount_price')
                ->where('deleted_at IS NULL', null, false)
                ->groupStart()
                    ->like('name', $q)
                    ->orLike('sku', $q)
                    ->orLike('barcode', $q)
                ->groupEnd()
                ->limit(4)
                ->get()
                ->getResultArray();
            foreach ($prods as $p) {
                $eff = effective_price((float) $p['normal_price'], $p['discount_price'] !== null ? (float) $p['discount_price'] : null);
                $results[] = [
                    'type'     => 'Produk',
                    'title'    => $p['name'],
                    'subtitle' => $p['sku'] . ' • ' . format_rupiah($eff) . ' • Stok: ' . (int) $p['stock'],
                    'url'      => site_url('admin/products/' . (int) $p['id'] . '/edit'),
                ];
            }
        }

        if (admin_can('customers')) {
            $custs = $db->table('users')
                ->select('id, name, email, phone')
                ->where('deleted_at IS NULL', null, false)
                ->where('role_id', 3)
                ->groupStart()
                    ->like('name', $q)
                    ->orLike('email', $q)
                    ->orLike('phone', $q)
                ->groupEnd()
                ->limit(3)
                ->get()
                ->getResultArray();
            foreach ($custs as $c) {
                $results[] = [
                    'type'     => 'Pelanggan',
                    'title'    => $c['name'],
                    'subtitle' => $c['email'] . ($c['phone'] ? ' • ' . $c['phone'] : ''),
                    'url'      => site_url('admin/customers/' . (int) $c['id']),
                ];
            }
        }

        return $this->response->setJSON(['results' => $results]);
    }

    protected function resolvePeriodWindow(string $period, string $customFrom, string $customTo): array
    {
        $today = date('Y-m-d');
        switch ($period) {
            case 'today':
                $s = $today . ' 00:00:00';
                $e = $today . ' 23:59:59';
                $y = date('Y-m-d', strtotime('-1 day'));
                return [$s, $e, $y . ' 00:00:00', $y . ' 23:59:59', 'Hari Ini'];

            case 'yesterday':
                $y  = date('Y-m-d', strtotime('-1 day'));
                $p2 = date('Y-m-d', strtotime('-2 days'));
                return [$y . ' 00:00:00', $y . ' 23:59:59', $p2 . ' 00:00:00', $p2 . ' 23:59:59', 'Kemarin'];

            case '7d':
                $s  = date('Y-m-d 00:00:00', strtotime('-6 days'));
                $e  = $today . ' 23:59:59';
                $ps = date('Y-m-d 00:00:00', strtotime('-13 days'));
                $pe = date('Y-m-d 23:59:59', strtotime('-7 days'));
                return [$s, $e, $ps, $pe, '7 Hari Terakhir'];

            case 'this_month':
                $s  = date('Y-m-01 00:00:00');
                $e  = $today . ' 23:59:59';
                $ps = date('Y-m-01 00:00:00', strtotime('first day of last month'));
                $pe = date('Y-m-t 23:59:59', strtotime('last month'));
                return [$s, $e, $ps, $pe, 'Bulan Ini'];

            case 'last_month':
                $s  = date('Y-m-01 00:00:00', strtotime('first day of last month'));
                $e  = date('Y-m-t 23:59:59', strtotime('last month'));
                $ps = date('Y-m-01 00:00:00', strtotime('first day of -2 months'));
                $pe = date('Y-m-t 23:59:59', strtotime('-2 months'));
                return [$s, $e, $ps, $pe, 'Bulan Sebelumnya'];

            case 'this_year':
                $yr   = (int) date('Y');
                $prev = $yr - 1;
                return ["{$yr}-01-01 00:00:00", "{$today} 23:59:59", "{$prev}-01-01 00:00:00", "{$prev}-12-31 23:59:59", "Tahun {$yr}"];

            case 'custom':
                $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $customFrom) ? $customFrom : date('Y-m-d', strtotime('-29 days'));
                $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $customTo) ? $customTo : $today;
                if ($from > $to) {
                    [$from, $to] = [$to, $from];
                }
                $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
                $ps   = date('Y-m-d 00:00:00', strtotime($from . " -{$days} days"));
                $pe   = date('Y-m-d 23:59:59', strtotime($from . ' -1 day'));
                return [$from . ' 00:00:00', $to . ' 23:59:59', $ps, $pe, date('d M Y', strtotime($from)) . ' – ' . date('d M Y', strtotime($to))];

            case '30d':
            default:
                $s  = date('Y-m-d 00:00:00', strtotime('-29 days'));
                $e  = $today . ' 23:59:59';
                $ps = date('Y-m-d 00:00:00', strtotime('-59 days'));
                $pe = date('Y-m-d 23:59:59', strtotime('-30 days'));
                return [$s, $e, $ps, $pe, '30 Hari Terakhir'];
        }
    }

    protected function aggregateOrderWindow($db, string $start, string $end): array
    {
        $row = $db->query("
            SELECT
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN grand_total ELSE 0 END), 0) AS paid_revenue,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' AND payment_method = 'midtrans' THEN grand_total ELSE 0 END), 0) AS paid_online,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' AND payment_method = 'cod' THEN grand_total ELSE 0 END), 0) AS paid_cod,
                COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN grand_total ELSE 0 END), 0) AS gross_sales,
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN order_status IN ('pending_confirmation','pending_payment','payment_success') THEN 1 ELSE 0 END), 0) AS new_orders,
                COALESCE(SUM(CASE WHEN order_status IN ('processing','packed','shipped') THEN 1 ELSE 0 END), 0) AS processing_orders,
                COALESCE(SUM(CASE WHEN order_status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_orders,
                COALESCE(SUM(CASE WHEN payment_method = 'cod' THEN 1 ELSE 0 END), 0) AS cod_orders,
                COALESCE(SUM(CASE WHEN payment_method = 'midtrans' THEN 1 ELSE 0 END), 0) AS online_orders
            FROM orders
            WHERE deleted_at IS NULL AND created_at BETWEEN ? AND ?
        ", [$start, $end])->getRowArray();

        return [
            'paid_revenue'      => (float) ($row['paid_revenue'] ?? 0),
            'paid_online'       => (float) ($row['paid_online'] ?? 0),
            'paid_cod'          => (float) ($row['paid_cod'] ?? 0),
            'gross_sales'       => (float) ($row['gross_sales'] ?? 0),
            'total_orders'      => (int) ($row['total_orders'] ?? 0),
            'new_orders'        => (int) ($row['new_orders'] ?? 0),
            'processing_orders' => (int) ($row['processing_orders'] ?? 0),
            'completed_orders'  => (int) ($row['completed_orders'] ?? 0),
            'cod_orders'        => (int) ($row['cod_orders'] ?? 0),
            'online_orders'     => (int) ($row['online_orders'] ?? 0),
        ];
    }

    protected function calcGrowth(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    protected function buildSalesChart($db, string $start, string $end, string $prevStart, string $prevEnd, string $granularity): array
    {
        $labels   = [];
        $currVals = [];
        $prevVals = [];

        if ($granularity === 'yearly') {
            $curYear = (int) date('Y');
            for ($y = $curYear - 3; $y <= $curYear; $y++) {
                $labels[] = (string) $y;
                $r = $db->query("SELECT COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND YEAR(created_at)=?", [$y])->getRowArray();
                $p = $db->query("SELECT COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND YEAR(created_at)=?", [$y - 1])->getRowArray();
                $currVals[] = (float) ($r['t'] ?? 0);
                $prevVals[] = (float) ($p['t'] ?? 0);
            }
            return ['labels' => $labels, 'current' => $currVals, 'previous' => $prevVals];
        }

        if ($granularity === 'monthly') {
            for ($i = 11; $i >= 0; $i--) {
                $ym      = date('Y-m', strtotime("-{$i} months"));
                $prevYm  = date('Y-m', strtotime("-" . ($i + 12) . " months"));
                $labels[] = date('M Y', strtotime($ym . '-01'));
                $r = $db->query("SELECT COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND DATE_FORMAT(created_at,'%Y-%m')=?", [$ym])->getRowArray();
                $p = $db->query("SELECT COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND DATE_FORMAT(created_at,'%Y-%m')=?", [$prevYm])->getRowArray();
                $currVals[] = (float) ($r['t'] ?? 0);
                $prevVals[] = (float) ($p['t'] ?? 0);
            }
            return ['labels' => $labels, 'current' => $currVals, 'previous' => $prevVals];
        }

        if ($granularity === 'weekly') {
            for ($w = 7; $w >= 0; $w--) {
                $ws = date('Y-m-d 00:00:00', strtotime("-" . ($w * 7 + 6) . " days"));
                $we = date('Y-m-d 23:59:59', strtotime("-" . ($w * 7) . " days"));
                $pws = date('Y-m-d 00:00:00', strtotime("-" . (($w + 8) * 7 + 6) . " days"));
                $pwe = date('Y-m-d 23:59:59', strtotime("-" . (($w + 8) * 7) . " days"));
                $labels[] = date('d M', strtotime($ws)) . '–' . date('d M', strtotime($we));
                $r = $db->query("SELECT COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND created_at BETWEEN ? AND ?", [$ws, $we])->getRowArray();
                $p = $db->query("SELECT COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND created_at BETWEEN ? AND ?", [$pws, $pwe])->getRowArray();
                $currVals[] = (float) ($r['t'] ?? 0);
                $prevVals[] = (float) ($p['t'] ?? 0);
            }
            return ['labels' => $labels, 'current' => $currVals, 'previous' => $prevVals];
        }

        // Default: Daily across the selected [start, end] window (capped to 31 points for clean labels)
        $sTs  = strtotime(substr($start, 0, 10));
        $eTs  = strtotime(substr($end, 0, 10));
        $days = max(1, min(31, (int) round(($eTs - $sTs) / 86400) + 1));
        $sTs  = strtotime("-" . ($days - 1) . " days", $eTs);
        $psTs = strtotime("-{$days} days", $sTs);

        $currRows = $db->query("SELECT DATE(created_at) AS d, COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND created_at BETWEEN ? AND ? GROUP BY DATE(created_at)", [date('Y-m-d 00:00:00', $sTs), date('Y-m-d 23:59:59', $eTs)])->getResultArray();
        $prevRows = $db->query("SELECT DATE(created_at) AS d, COALESCE(SUM(grand_total),0) AS t FROM orders WHERE deleted_at IS NULL AND payment_status='paid' AND order_status!='cancelled' AND created_at BETWEEN ? AND ? GROUP BY DATE(created_at)", [date('Y-m-d 00:00:00', $psTs), date('Y-m-d 23:59:59', $sTs - 1)])->getResultArray();

        $cMap = array_column($currRows, 't', 'd');
        $pMap = array_column($prevRows, 't', 'd');

        for ($i = 0; $i < $days; $i++) {
            $cd         = date('Y-m-d', strtotime("+{$i} days", $sTs));
            $pd         = date('Y-m-d', strtotime("+{$i} days", $psTs));
            $labels[]   = date('d M', strtotime($cd));
            $currVals[] = (float) ($cMap[$cd] ?? 0);
            $prevVals[] = (float) ($pMap[$pd] ?? 0);
        }

        return ['labels' => $labels, 'current' => $currVals, 'previous' => $prevVals];
    }
}
