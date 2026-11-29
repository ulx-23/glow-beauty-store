<?php

namespace App\Controllers\Admin;

use App\Libraries\ExportService;
use App\Libraries\MidtransService;
use App\Libraries\OrderService;
use App\Models\ActivityLogModel;
use App\Models\OrderModel;
use App\Models\OrderRefundModel;
use App\Models\OrderStatusHistoryModel;
use App\Models\PaymentModel;
use App\Models\PaymentNotificationModel;
use App\Models\ShippingModel;

class OrderController extends AdminBaseController
{
    public function index(): string
    {
        $orderModel = new OrderModel();
        $preset     = trim((string) $this->request->getGet('preset'));
        $q          = trim((string) $this->request->getGet('q'));
        $method     = trim((string) $this->request->getGet('payment_method'));
        $status     = trim((string) $this->request->getGet('order_status'));
        $dateFrom   = trim((string) $this->request->getGet('date_from'));
        $dateTo     = trim((string) $this->request->getGet('date_to'));

        $activeMenu = 'orders';
        $pageTitle  = 'Semua Pesanan';

        $builder = $orderModel->select('orders.*, users.name as customer_name, users.email as customer_email, shipping.tracking_number, shipping.courier_name')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->join('shipping', 'shipping.order_id = orders.id', 'left');

        if ($preset === 'new') {
            $activeMenu = 'orders_new';
            $pageTitle  = 'Pesanan Baru';
            $builder->whereIn('orders.order_status', ['pending_confirmation', 'pending_payment', 'payment_success']);
        } elseif ($preset === 'processing') {
            $activeMenu = 'orders_processing';
            $pageTitle  = 'Pesanan Sedang Diproses';
            $builder->whereIn('orders.order_status', ['processing', 'packed']);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('orders.invoice_number', $q)
                ->orLike('orders.order_code', $q)
                ->orLike('orders.recipient_name', $q)
                ->orLike('users.email', $q)
                ->groupEnd();
        }
        if ($method !== '' && in_array($method, ['cod', 'midtrans'], true)) {
            $builder->where('orders.payment_method', $method);
        }
        if ($status !== '') {
            $builder->where('orders.order_status', $status);
        }
        if ($dateFrom !== '') {
            $builder->where('DATE(orders.created_at) >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $builder->where('DATE(orders.created_at) <=', $dateTo);
        }

        $orders = $builder->orderBy('orders.created_at', 'DESC')->paginate(15);

        return $this->renderAdmin('admin/orders/index', [
            'pageTitle'  => $pageTitle,
            'activeMenu' => $activeMenu,
            'preset'     => $preset,
            'orders'     => $orders,
            'pager'      => $orderModel->pager,
            'filters'    => [
                'q'              => $q,
                'payment_method' => $method,
                'order_status'   => $status,
                'date_from'      => $dateFrom,
                'date_to'        => $dateTo,
            ],
        ]);
    }

    public function exportExcel()
    {
        $rows = (new OrderModel())
            ->select('orders.*, users.email as customer_email')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->orderBy('orders.created_at', 'DESC')
            ->findAll();

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['invoice_number'],
                $r['order_code'],
                $r['created_at'],
                $r['recipient_name'],
                $r['recipient_phone'],
                $r['city'] . ', ' . $r['province'],
                strtoupper($r['payment_method']),
                payment_status_label($r['payment_status']),
                order_status_label($r['order_status']),
                (float) $r['subtotal'],
                (float) $r['discount_amount'],
                (float) $r['shipping_cost'],
                (float) $r['grand_total'],
            ];
        }

        return ExportService::downloadExcel(
            'data-pesanan-glow-beauty-' . date('Ymd') . '.xls',
            'Data Pesanan',
            ['Invoice', 'Kode Order', 'Tanggal', 'Penerima', 'Telepon', 'Kota/Provinsi', 'Metode Bayar', 'Status Pembayaran', 'Status Pesanan', 'Subtotal', 'Diskon', 'Ongkir', 'Total'],
            $data
        );
    }

    /**
     * Menu 14: Dedicated COD Orders Console
     */
    public function codOrders(): string
    {
        $orderModel = new OrderModel();
        $status     = trim((string) $this->request->getGet('status'));

        $db = \Config\Database::connect();
        $codSummary = $db->query("
            SELECT
                COALESCE(SUM(CASE WHEN order_status = 'pending_confirmation' THEN 1 ELSE 0 END), 0) AS waiting_confirm,
                COALESCE(SUM(CASE WHEN payment_status = 'unpaid' AND order_status NOT IN ('cancelled') THEN 1 ELSE 0 END), 0) AS unpaid_cod,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN grand_total ELSE 0 END), 0) AS paid_cod_revenue
            FROM orders
            WHERE deleted_at IS NULL AND payment_method = 'cod'
        ")->getRowArray();

        $builder = $orderModel->where('payment_method', 'cod');
        if ($status === 'unpaid') {
            $builder->where('payment_status', 'unpaid')->where('order_status !=', 'cancelled');
        } elseif ($status === 'paid') {
            $builder->where('payment_status', 'paid');
        } elseif ($status === 'pending_confirmation') {
            $builder->where('order_status', 'pending_confirmation');
        }

        $orders = $builder->orderBy('created_at', 'DESC')->paginate(15);

        return $this->renderAdmin('admin/orders/cod', [
            'pageTitle'  => 'Manajemen Pesanan Cash on Delivery (COD)',
            'activeMenu' => 'orders_cod',
            'codSummary' => $codSummary,
            'orders'     => $orders,
            'pager'      => $orderModel->pager,
            'status'     => $status,
        ]);
    }

    public function show(int $id)
    {
        $orderModel = new OrderModel();
        $order      = $orderModel->findFullOrder($id);
        if (! $order) {
            return redirect()->to(site_url('admin/orders'))->with('error', 'Pesanan tidak ditemukan.');
        }

        $notifications = (new PaymentNotificationModel())
            ->where('order_id', $id)
            ->orderBy('created_at', 'DESC')
            ->findAll(20);

        return $this->renderAdmin('admin/orders/detail', [
            'pageTitle'     => 'Detail Pesanan ' . $order['invoice_number'],
            'activeMenu'    => 'orders',
            'order'         => $order,
            'notifications' => $notifications,
        ]);
    }

    public function confirmCodOrder(int $id)
    {
        $admin  = current_user();
        $note   = trim((string) ($this->request->getPost('note') ?: 'Pesanan COD dikonfirmasi oleh admin dan mulai diproses.'));
        $result = (new OrderService())->updateStatusByAdmin($id, 'processing', $admin, $note);

        return redirect()->back()->with($result['status'] ? 'success' : 'error', $result['message']);
    }

    public function confirmCodPaid(int $id)
    {
        $admin  = current_user();
        $note   = trim((string) ($this->request->getPost('note') ?: 'Uang pembayaran COD telah diterima dan diverifikasi oleh admin.'));
        $result = (new OrderService())->confirmCodPaymentReceived($id, $admin, $note);

        return redirect()->back()->with($result['status'] ? 'success' : 'error', $result['message']);
    }

    public function updateStatus(int $id)
    {
        $admin          = current_user();
        $newStatus      = trim((string) $this->request->getPost('order_status'));
        $note           = trim((string) $this->request->getPost('note'));
        $trackingNumber = trim((string) $this->request->getPost('tracking_number'));
        $courierName    = trim((string) $this->request->getPost('courier_name'));

        $result = (new OrderService())->updateStatusByAdmin(
            $id,
            $newStatus,
            $admin,
            $note,
            $trackingNumber !== '' ? $trackingNumber : null,
            $courierName !== '' ? $courierName : null
        );

        return redirect()->to(site_url('admin/orders/' . $id))
            ->with($result['status'] ? 'success' : 'error', $result['message']);
    }

    public function syncMidtrans(int $id)
    {
        $payment = (new PaymentModel())->where('order_id', $id)->orderBy('id', 'DESC')->first();
        if (! $payment || empty($payment['midtrans_order_id'])) {
            return redirect()->to(site_url('admin/orders/' . $id))->with('error', 'Pesanan ini belum memiliki Midtrans Order ID.');
        }

        $midtrans = new MidtransService();
        $res      = $midtrans->fetchTransactionStatus($payment['midtrans_order_id']);
        if (! $res['ok'] || empty($res['body'])) {
            return redirect()->to(site_url('admin/orders/' . $id))->with('error', 'Gagal memeriksa status Midtrans: ' . ($res['error'] ?? 'Tidak ada respons'));
        }

        $body = $res['body'];
        if (! empty($body['order_id']) && ! empty($body['status_code']) && ! empty($body['gross_amount'])) {
            $body['signature_key'] = hash(
                'sha512',
                $body['order_id'] . $body['status_code'] . $body['gross_amount'] . $midtrans->getConfig()->serverKey
            );
            $midtrans->handleNotification($body);
        }

        return redirect()->to(site_url('admin/orders/' . $id))->with('success', 'Status pembayaran berhasil disinkronkan dari Midtrans API.');
    }

    public function invoice(int $id)
    {
        $order = (new OrderModel())->findFullOrder($id);
        if (! $order) {
            return redirect()->to(site_url('admin/orders'))->with('error', 'Pesanan tidak ditemukan.');
        }
        return view('shared/invoice_print', ['order' => $order]);
    }

    /**
     * Menu 13: Separated Payment Management & Midtrans Webhook Monitor
     */
    public function payments(): string
    {
        $tab          = trim((string) ($this->request->getGet('tab') ?: 'all'));
        $q            = trim((string) $this->request->getGet('q'));
        $paymentModel = new PaymentModel();

        $builder = $paymentModel->select('payments.*, orders.invoice_number, orders.order_code, orders.order_status, orders.payment_status, orders.recipient_name')
            ->join('orders', 'orders.id = payments.order_id')
            ->where('orders.deleted_at IS NULL', null, false);

        if ($tab === 'pending') {
            $builder->whereIn('orders.payment_status', ['unpaid', 'pending']);
        } elseif ($tab === 'paid') {
            $builder->where('orders.payment_status', 'paid');
        } elseif ($tab === 'failed') {
            $builder->where('orders.payment_status', 'failed');
        } elseif ($tab === 'expired') {
            $builder->where('orders.payment_status', 'expired');
        } elseif ($tab === 'cancelled') {
            $builder->where('orders.payment_status', 'cancelled');
        } elseif ($tab === 'refund') {
            $builder->whereIn('orders.payment_status', ['refunded', 'partial_refund']);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('orders.invoice_number', $q)
                ->orLike('payments.midtrans_order_id', $q)
                ->orLike('payments.transaction_id', $q)
                ->orLike('orders.recipient_name', $q)
                ->groupEnd();
        }

        $payments = $builder->orderBy('payments.updated_at', 'DESC')->paginate(15);
        $webhooks = (new PaymentNotificationModel())->orderBy('created_at', 'DESC')->findAll(20);

        return $this->renderAdmin('admin/orders/payments', [
            'pageTitle'  => 'Manajemen Pembayaran & Midtrans',
            'activeMenu' => 'payments',
            'tab'        => $tab,
            'q'          => $q,
            'payments'   => $payments,
            'pager'      => $paymentModel->pager,
            'webhooks'   => $webhooks,
        ]);
    }

    public function shipping(): string
    {
        $shippingModel = new ShippingModel();
        $shipments     = $shippingModel->select('shipping.*, orders.invoice_number, orders.order_code, orders.order_status, orders.payment_method, orders.payment_status, orders.recipient_name, orders.city, orders.province')
            ->join('orders', 'orders.id = shipping.order_id')
            ->where('orders.order_status !=', 'cancelled')
            ->orderBy('shipping.updated_at', 'DESC')
            ->paginate(15);

        return $this->renderAdmin('admin/orders/shipping', [
            'pageTitle'  => 'Manajemen Pengiriman & Nomor Resi',
            'activeMenu' => 'shipping',
            'shipments'  => $shipments,
            'pager'      => $shippingModel->pager,
        ]);
    }

    public function updateShipping(int $orderId)
    {
        $courier  = trim((string) $this->request->getPost('courier_name'));
        $tracking = trim((string) $this->request->getPost('tracking_number'));
        $status   = trim((string) $this->request->getPost('shipping_status'));

        $admin = current_user();
        $mapOrderStatus = [
            'packed'     => 'packed',
            'shipped'    => 'shipped',
            'in_transit' => 'shipped',
            'delivered'  => 'completed',
        ];

        if (isset($mapOrderStatus[$status])) {
            $res = (new OrderService())->updateStatusByAdmin(
                $orderId,
                $mapOrderStatus[$status],
                $admin,
                'Update pengiriman & nomor resi: ' . $tracking,
                $tracking,
                $courier
            );
            return redirect()->to(site_url('admin/shipping'))->with($res['status'] ? 'success' : 'error', $res['message']);
        }

        (new ShippingModel())->where('order_id', $orderId)->set([
            'courier_name'    => $courier,
            'tracking_number' => $tracking,
        ])->update();

        return redirect()->to(site_url('admin/shipping'))->with('success', 'Informasi pengiriman diperbarui.');
    }

    // =====================================================================
    // MENU 15: PENGEMBALIAN DAN REFUND
    // =====================================================================
    public function refunds(): string
    {
        $refundModel = new OrderRefundModel();
        $refunds     = $refundModel->select('order_refunds.*, orders.invoice_number, orders.order_code, orders.grand_total, orders.payment_method, users.name as customer_name')
            ->join('orders', 'orders.id = order_refunds.order_id')
            ->join('users', 'users.id = order_refunds.user_id', 'left')
            ->orderBy('order_refunds.created_at', 'DESC')
            ->paginate(15);

        $eligibleOrders = (new OrderModel())
            ->select('id, invoice_number, recipient_name, grand_total, payment_status')
            ->where('payment_status', 'paid')
            ->orderBy('id', 'DESC')
            ->findAll(50);

        return $this->renderAdmin('admin/orders/refunds', [
            'pageTitle'      => 'Pengembalian & Refund Pesanan',
            'activeMenu'     => 'refunds',
            'refunds'        => $refunds,
            'pager'          => $refundModel->pager,
            'eligibleOrders' => $eligibleOrders,
        ]);
    }

    public function storeRefund()
    {
        $rules = [
            'order_id'    => 'required|integer',
            'amount'      => 'required|numeric|greater_than[0]',
            'refund_type' => 'required|in_list[full,partial]',
            'reason'      => 'required|min_length[5]|max_length[220]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $orderModel = new OrderModel();
        $order      = $orderModel->find((int) $this->request->getPost('order_id'));
        if (! $order) {
            return redirect()->back()->with('error', 'Pesanan tidak ditemukan.');
        }

        $amount = min((float) $order['grand_total'], (float) $this->request->getPost('amount'));
        $model  = new OrderRefundModel();
        $id     = (int) $model->insert([
            'refund_code'   => $model->generateRefundCode(),
            'order_id'      => (int) $order['id'],
            'user_id'       => (int) $order['user_id'],
            'amount'        => $amount,
            'refund_type'   => (string) $this->request->getPost('refund_type'),
            'reason'        => trim((string) $this->request->getPost('reason')),
            'admin_notes'   => trim((string) $this->request->getPost('admin_notes')) ?: null,
            'status'        => 'requested',
            'restock_items' => $this->request->getPost('restock_items') ? 1 : 0,
            'restocked'     => 0,
        ]);

        ActivityLogModel::record('admin_refund_created', "Pengajuan refund dibuat untuk {$order['invoice_number']}", 'refund', $id);
        return redirect()->to(site_url('admin/refunds'))->with('success', 'Pengajuan pengembalian/refund berhasil dicatat.');
    }

    public function processRefund(int $id)
    {
        $refundModel = new OrderRefundModel();
        $refund      = $refundModel->find($id);
        if (! $refund) {
            return redirect()->back()->with('error', 'Data refund tidak ditemukan.');
        }

        $newStatus  = (string) $this->request->getPost('status');
        $adminNotes = trim((string) $this->request->getPost('admin_notes'));
        if (! in_array($newStatus, ['requested', 'approved', 'rejected', 'completed'], true)) {
            return redirect()->back()->with('error', 'Status refund tidak valid.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [(int) $refund['order_id']])->getRowArray();
            $updateRefund = [
                'status'       => $newStatus,
                'admin_notes'  => $adminNotes ?: $refund['admin_notes'],
                'processed_by' => current_user()['id'] ?? null,
                'processed_at' => date('Y-m-d H:i:s'),
            ];

            if ($newStatus === 'completed' && $order) {
                $newPayStatus   = $refund['refund_type'] === 'partial' ? 'partial_refund' : 'refunded';
                $newOrderStatus = $refund['refund_type'] === 'full' ? 'cancelled' : $order['order_status'];

                (new OrderModel())->update($order['id'], [
                    'payment_status' => $newPayStatus,
                    'order_status'   => $newOrderStatus,
                ]);

                // Return stock ONCE if restock_items == 1 and not yet restored
                if ((int) $refund['restock_items'] === 1 && (int) $refund['restocked'] === 0 && (int) $order['stock_restored'] === 0) {
                    (new OrderService())->restoreOrderStockWithinTransaction((int) $order['id']);
                    (new OrderModel())->update($order['id'], ['stock_restored' => 1]);
                    $updateRefund['restocked'] = 1;
                }

                (new OrderStatusHistoryModel())->insert([
                    'order_id'           => (int) $order['id'],
                    'old_status'         => $order['order_status'],
                    'new_status'         => $newOrderStatus,
                    'old_payment_status' => $order['payment_status'],
                    'new_payment_status' => $newPayStatus,
                    'note'               => "Refund {$refund['refund_code']} selesai diproses (" . format_rupiah($refund['amount']) . ')',
                    'changed_by'         => current_user()['id'] ?? null,
                    'changed_by_role'    => current_user()['role_slug'] ?? 'admin',
                    'created_at'         => date('Y-m-d H:i:s'),
                ]);
            }

            $refundModel->update($id, $updateRefund);
            $db->transCommit();

            ActivityLogModel::record('admin_refund_processed', "Refund {$refund['refund_code']} diubah menjadi {$newStatus}", 'refund', $id);
            return redirect()->to(site_url('admin/refunds'))->with('success', 'Status refund berhasil diperbarui.');
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal memproses refund: ' . $e->getMessage());
        }
    }
}
