<?php

namespace App\Controllers\Admin;

use App\Libraries\ExportService;
use App\Models\OrderModel;

class ReportController extends AdminBaseController
{
    /**
     * Menu 23: Laporan Penjualan & Pembayaran (Harian, Mingguan, Bulanan, Tahunan, Custom; Excludes Cancelled)
     */
    public function index()
    {
        return $this->sales();
    }

    public function sales()
    {
        $period   = trim((string) ($this->request->getGet('period') ?: 'monthly'));
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?: date('Y-m-01', strtotime('-2 months'))));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?: date('Y-m-d')));
        $method   = trim((string) $this->request->getGet('payment_method'));

        $db          = \Config\Database::connect();
        $whereMethod = '';
        $binds       = [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'];
        if (in_array($method, ['cod', 'midtrans'], true)) {
            $whereMethod = ' AND payment_method = ? ';
            $binds[]     = $method;
        }

        // Strict calculation: Cancelled transactions are NEVER counted as revenue!
        $summary = $db->query("
            SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN grand_total ELSE 0 END), 0) AS paid_revenue,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' AND payment_method = 'midtrans' THEN grand_total ELSE 0 END), 0) AS midtrans_paid_rev,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' AND payment_method = 'cod' THEN grand_total ELSE 0 END), 0) AS cod_paid_rev,
                COALESCE(SUM(CASE WHEN payment_status IN ('failed','expired','cancelled') THEN 1 ELSE 0 END), 0) AS failed_payments,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN 1 ELSE 0 END), 0) AS success_payments,
                COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_count
            FROM orders
            WHERE deleted_at IS NULL AND created_at BETWEEN ? AND ? {$whereMethod}
        ", $binds)->getRowArray();

        $groupExpr = match ($period) {
            'weekly'  => "CONCAT(YEAR(created_at), '-W', LPAD(WEEK(created_at, 1), 2, '0'))",
            'monthly' => "DATE_FORMAT(created_at, '%Y-%m')",
            'yearly'  => "YEAR(created_at)",
            default   => "DATE(created_at)",
        };

        $trendRows = $db->query("
            SELECT {$groupExpr} AS period_key,
                   COUNT(*) AS tx_count,
                   COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN grand_total ELSE 0 END), 0) AS paid_amount
            FROM orders
            WHERE deleted_at IS NULL AND order_status != 'cancelled' AND created_at BETWEEN ? AND ? {$whereMethod}
            GROUP BY period_key
            ORDER BY period_key ASC
        ", $binds)->getResultArray();

        $ordersBuilder = (new OrderModel())
            ->select('orders.*, users.name as customer_name')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->where('orders.created_at >=', $dateFrom . ' 00:00:00')
            ->where('orders.created_at <=', $dateTo . ' 23:59:59')
            ->orderBy('orders.created_at', 'DESC');

        if (in_array($method, ['cod', 'midtrans'], true)) {
            $ordersBuilder->where('orders.payment_method', $method);
        }
        $orders = $ordersBuilder->findAll(100);

        if ($this->request->getGet('export') === 'excel') {
            $excelRows = array_map(fn($o) => [
                $o['invoice_number'],
                $o['created_at'],
                $o['customer_name'] ?? $o['recipient_name'],
                strtoupper($o['payment_method']),
                payment_status_label($o['payment_status']),
                order_status_label($o['order_status']),
                $o['order_status'] === 'cancelled' ? 0 : (float) $o['grand_total'],
            ], $orders);

            return ExportService::downloadExcel(
                "laporan-penjualan-{$dateFrom}-{$dateTo}.xls",
                'Laporan Penjualan',
                ['Invoice', 'Tanggal', 'Pelanggan', 'Metode', 'Status Pembayaran', 'Status Pesanan', 'Nominal Valid (Rp)'],
                $excelRows
            );
        }

        return $this->renderAdmin('admin/reports/sales', [
            'pageTitle'  => 'Laporan Penjualan & Pembayaran',
            'activeMenu' => 'reports_sales',
            'period'     => $period,
            'dateFrom'   => $dateFrom,
            'dateTo'     => $dateTo,
            'method'     => $method,
            'summary'    => $summary,
            'trendRows'  => $trendRows,
            'orders'     => $orders,
        ]);
    }

    /**
     * Backward-compatible CSV export route
     */
    public function exportCsv()
    {
        $this->request->setGlobal('get', array_merge($this->request->getGet(), ['export' => 'excel']));
        return $this->sales();
    }

    /**
     * Menu 24: Laporan Produk (Terlaris, Kurang Diminati, Pendapatan Tertinggi)
     */
    public function products()
    {
        $sort = trim((string) ($this->request->getGet('sort') ?: 'bestseller'));
        $db   = \Config\Database::connect();

        $orderSql = match ($sort) {
            'slow'    => 'qty_sold ASC, p.stock DESC',
            'revenue' => 'total_revenue DESC, qty_sold DESC',
            default   => 'qty_sold DESC, total_revenue DESC',
        };

        $rows = $db->query("
            SELECT
                p.id, p.sku, p.name, p.stock, p.normal_price, p.discount_price,
                c.name AS category_name, b.name AS brand_name,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL AND o.order_status != 'cancelled' AND o.deleted_at IS NULL THEN oi.quantity ELSE 0 END), 0) AS qty_sold,
                COALESCE(SUM(CASE WHEN o.id IS NOT NULL AND o.payment_status = 'paid' AND o.order_status != 'cancelled' AND o.deleted_at IS NULL THEN oi.line_total ELSE 0 END), 0) AS total_revenue
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id
            WHERE p.deleted_at IS NULL
            GROUP BY p.id
            ORDER BY {$orderSql}
        ")->getResultArray();

        if ($this->request->getGet('export') === 'excel') {
            $data = array_map(fn($r) => [
                $r['sku'], $r['name'], $r['category_name'], $r['brand_name'],
                (int) $r['qty_sold'], (float) $r['total_revenue'], (int) $r['stock'],
            ], $rows);

            return ExportService::downloadExcel(
                'laporan-produk-glow-' . date('Ymd') . '.xls',
                'Laporan Produk',
                ['SKU', 'Nama Produk', 'Kategori', 'Brand', 'Unit Terjual', 'Total Pendapatan Lunas', 'Stok Tersisa'],
                $data
            );
        }

        return $this->renderAdmin('admin/reports/products', [
            'pageTitle'  => 'Laporan Performa Produk',
            'activeMenu' => 'reports_products',
            'sort'       => $sort,
            'rows'       => $rows,
        ]);
    }

    /**
     * Menu 25: Laporan Stok & Pergerakan Inventori
     */
    public function stocks()
    {
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT
                p.sku, p.name, p.stock, p.low_stock_alert, c.name AS category_name, b.name AS brand_name,
                COALESCE(SUM(CASE WHEN sm.movement_type = 'in' THEN sm.quantity ELSE 0 END), 0) AS total_in,
                COALESCE(SUM(CASE WHEN sm.movement_type = 'out' THEN sm.quantity ELSE 0 END), 0) AS total_out
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            LEFT JOIN stock_movements sm ON sm.product_id = p.id
            WHERE p.deleted_at IS NULL
            GROUP BY p.id
            ORDER BY p.stock ASC
        ")->getResultArray();

        if ($this->request->getGet('export') === 'excel') {
            $data = array_map(fn($r) => [
                $r['sku'], $r['name'], $r['category_name'],
                (int) $r['total_in'], (int) $r['total_out'], (int) $r['stock'],
                (int) $r['stock'] <= 0 ? 'Habis' : ((int) $r['stock'] <= (int) $r['low_stock_alert'] ? 'Menipis' : 'Tersedia'),
            ], $rows);

            return ExportService::downloadExcel(
                'laporan-stok-inventori-' . date('Ymd') . '.xls',
                'Laporan Stok',
                ['SKU', 'Nama Produk', 'Kategori', 'Total Stok Masuk', 'Total Stok Keluar', 'Stok Saat Ini', 'Status Inventori'],
                $data
            );
        }

        return $this->renderAdmin('admin/reports/stocks', [
            'pageTitle'  => 'Laporan Stok & Pergerakan Inventori',
            'activeMenu' => 'reports_stocks',
            'rows'       => $rows,
        ]);
    }

    /**
     * Menu 26: Laporan Pelanggan (Baru, Aktif, Berdasarkan Jumlah Transaksi & Belanja)
     */
    public function customers()
    {
        $db   = \Config\Database::connect();
        $rows = $db->query("
            SELECT
                u.id, u.name, u.email, u.phone, u.created_at, u.is_active, u.email_verified_at,
                COUNT(CASE WHEN o.id IS NOT NULL AND o.order_status != 'cancelled' THEN 1 END) AS tx_count,
                COALESCE(SUM(CASE WHEN o.payment_status = 'paid' AND o.order_status != 'cancelled' THEN o.grand_total ELSE 0 END), 0) AS total_spent,
                MAX(o.created_at) AS last_tx
            FROM users u
            JOIN roles r ON r.id = u.role_id AND r.slug = 'customer'
            LEFT JOIN orders o ON o.user_id = u.id AND o.deleted_at IS NULL
            WHERE u.deleted_at IS NULL
            GROUP BY u.id
            ORDER BY tx_count DESC, total_spent DESC
        ")->getResultArray();

        if ($this->request->getGet('export') === 'excel') {
            $data = array_map(fn($r) => [
                $r['name'], $r['email'], $r['phone'] ?? '-',
                (int) $r['tx_count'], (float) $r['total_spent'],
                $r['last_tx'] ?: '-', $r['created_at'],
            ], $rows);

            return ExportService::downloadExcel(
                'laporan-pelanggan-glow-' . date('Ymd') . '.xls',
                'Laporan Pelanggan',
                ['Nama Pelanggan', 'Email', 'Telepon', 'Jumlah Transaksi Valid', 'Total Belanja Lunas', 'Transaksi Terakhir', 'Tanggal Registrasi'],
                $data
            );
        }

        return $this->renderAdmin('admin/reports/customers', [
            'pageTitle'  => 'Laporan Analitik Pelanggan',
            'activeMenu' => 'reports_customers',
            'rows'       => $rows,
        ]);
    }
}
