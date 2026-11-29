<?php

namespace App\Controllers\Admin;

use App\Models\CustomerInquiryModel;
use App\Models\OrderModel;
use App\Models\OrderRefundModel;
use App\Models\ProductModel;
use App\Models\ReviewModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class AdminBaseController extends Controller
{
    protected $helpers = ['url', 'form', 'text', 'glow'];

    protected array $adminShared = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $orderModel   = new OrderModel();
        $productModel = new ProductModel();
        $reviewModel  = new ReviewModel();

        $pendingOrdersCount = $orderModel->whereIn('order_status', ['pending_confirmation', 'pending_payment', 'payment_success'])->countAllResults();
        $lowStockCount      = $productModel->where('stock <= low_stock_alert', null, false)->countAllResults();
        $pendingReviewCount = $reviewModel->where('status', 'pending')->countAllResults();

        $openInquiriesCount = 0;
        $pendingRefundCount = 0;
        try {
            $openInquiriesCount = (new CustomerInquiryModel())->where('status', 'open')->countAllResults();
            $pendingRefundCount = (new OrderRefundModel())->where('status', 'requested')->countAllResults();
        } catch (\Throwable $e) {
        }

        $latestOrder = $orderModel->select('id')->orderBy('id', 'DESC')->first();
        $paidCount   = (new OrderModel())->where('payment_status', 'paid')->countAllResults();

        $notifications = $this->buildLiveNotifications();

        $this->adminShared = [
            'adminUser'          => current_user(),
            'pendingOrdersCount' => $pendingOrdersCount,
            'lowStockCount'      => $lowStockCount,
            'pendingReviewCount' => $pendingReviewCount,
            'openInquiriesCount' => $openInquiriesCount,
            'pendingRefundCount' => $pendingRefundCount,
            'notifications'      => $notifications,
            'notifBadgeTotal'    => $pendingOrdersCount + $lowStockCount + $openInquiriesCount + $pendingRefundCount,
            'latestOrderId'      => (int) ($latestOrder['id'] ?? 0),
            'paidOrdersCount'    => $paidCount,
            'storeName'          => glow_setting('store_name', 'GLOW BEAUTY STORE'),
        ];
    }

    protected function buildLiveNotifications(): array
    {
        $items = [];
        $db    = \Config\Database::connect();

        // 1. Recent new / paid / failed orders from actual DB
        $recentOrders = $db->table('orders')
            ->select('id, invoice_number, recipient_name, grand_total, payment_method, payment_status, order_status, updated_at')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('updated_at', 'DESC')
            ->limit(4)
            ->get()
            ->getResultArray();

        foreach ($recentOrders as $ro) {
            if ($ro['payment_status'] === 'paid') {
                $items[] = [
                    'icon'     => 'bi-check2-circle',
                    'tone'     => 'kpi-icon-green',
                    'title'    => 'Pembayaran Berhasil • ' . $ro['invoice_number'],
                    'subtitle' => $ro['recipient_name'] . ' — ' . format_rupiah($ro['grand_total']) . ' (' . strtoupper($ro['payment_method']) . ')',
                    'time'     => date('d M Y, H:i', strtotime($ro['updated_at'])),
                    'url'      => site_url('admin/orders/' . (int) $ro['id']),
                ];
            } elseif (in_array($ro['payment_status'], ['failed', 'expired'], true)) {
                $items[] = [
                    'icon'     => 'bi-exclamation-octagon',
                    'tone'     => 'kpi-icon-red',
                    'title'    => 'Pembayaran ' . payment_status_label($ro['payment_status']),
                    'subtitle' => $ro['invoice_number'] . ' — ' . $ro['recipient_name'],
                    'time'     => date('d M Y, H:i', strtotime($ro['updated_at'])),
                    'url'      => site_url('admin/orders/' . (int) $ro['id']),
                ];
            } else {
                $items[] = [
                    'icon'     => 'bi-bag-plus',
                    'tone'     => 'kpi-icon-pink',
                    'title'    => 'Pesanan Baru • ' . $ro['invoice_number'],
                    'subtitle' => $ro['recipient_name'] . ' — ' . format_rupiah($ro['grand_total']) . ' (' . strtoupper($ro['payment_method']) . ')',
                    'time'     => date('d M Y, H:i', strtotime($ro['updated_at'])),
                    'url'      => site_url('admin/orders/' . (int) $ro['id']),
                ];
            }
        }

        // 2. Low stock products
        $lowStocks = $db->table('products')
            ->select('id, name, stock, low_stock_alert')
            ->where('deleted_at IS NULL', null, false)
            ->where('stock <= low_stock_alert', null, false)
            ->orderBy('stock', 'ASC')
            ->limit(3)
            ->get()
            ->getResultArray();

        foreach ($lowStocks as $ls) {
            $items[] = [
                'icon'     => 'bi-box-seam',
                'tone'     => 'kpi-icon-amber',
                'title'    => ((int) $ls['stock'] <= 0 ? 'Stok Habis: ' : 'Stok Menipis: ') . $ls['name'],
                'subtitle' => 'Tersisa ' . (int) $ls['stock'] . ' pcs (batas minimum ' . (int) $ls['low_stock_alert'] . ' pcs)',
                'time'     => 'Perlu Restock',
                'url'      => site_url('admin/stocks?filter=low'),
            ];
        }

        // 3. Latest customer review
        $rev = $db->table('reviews r')
            ->select('r.rating, r.created_at, u.name as customer_name, p.name as product_name')
            ->join('users u', 'u.id = r.user_id', 'left')
            ->join('products p', 'p.id = r.product_id', 'left')
            ->orderBy('r.created_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($rev) {
            $items[] = [
                'icon'     => 'bi-star-fill',
                'tone'     => 'kpi-icon-gold',
                'title'    => 'Ulasan Baru (' . (int) $rev['rating'] . '★) dari ' . ($rev['customer_name'] ?? 'Pelanggan'),
                'subtitle' => $rev['product_name'] ?? 'Produk',
                'time'     => date('d M Y, H:i', strtotime($rev['created_at'])),
                'url'      => site_url('admin/reviews'),
            ];
        }

        return array_slice($items, 0, 8);
    }

    protected function renderAdmin(string $view, array $data = []): string
    {
        return view($view, array_merge($this->adminShared, $data));
    }
}
