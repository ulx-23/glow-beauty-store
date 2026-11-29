<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Libraries\MidtransService;
use App\Libraries\OrderService;
use App\Models\OrderModel;
use App\Models\PaymentModel;
use App\Models\UserAddressModel;

class CheckoutController extends BaseController
{
    public const PROVINCES = [
        'DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur',
        'Bali', 'Sumatera Utara', 'Sumatera Barat', 'Sumatera Selatan', 'Riau', 'Kepulauan Riau',
        'Lampung', 'Aceh', 'Kalimantan Barat', 'Kalimantan Timur', 'Kalimantan Selatan',
        'Sulawesi Selatan', 'Sulawesi Utara', 'Nusa Tenggara Barat', 'Papua',
    ];

    public function index()
    {
        $user        = current_user();
        $cartService = new CartService();
        $addresses   = (new UserAddressModel())->getByUser((int) $user['id']);
        $defaultAddr = $addresses[0] ?? null;

        $summary = $cartService->getCartSummary($defaultAddr['province'] ?? 'DKI Jakarta', 'REG');
        if (empty($summary['selected_items'])) {
            return redirect()->to(site_url('cart'))->with('error', 'Pilih minimal satu produk di keranjang sebelum checkout.');
        }

        $midtrans = new MidtransService();

        return $this->renderFront('frontend/checkout/index', [
            'pageTitle'          => 'Checkout — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'summary'            => $summary,
            'addresses'          => $addresses,
            'defaultAddress'     => $defaultAddr,
            'provinces'          => self::PROVINCES,
            'codEnabled'         => glow_setting('cod_enabled', '1') === '1',
            'codMaxAmount'       => (float) glow_setting('cod_max_amount', 2000000),
            'midtransEnabled'    => glow_setting('midtrans_enabled', '1') === '1',
            'midtransConfigured' => $midtrans->isConfigured(),
        ]);
    }

    public function calculateShipping()
    {
        $province = trim((string) $this->request->getPost('province'));
        $service  = trim((string) ($this->request->getPost('courier_service') ?: 'REG'));
        $summary  = (new CartService())->getCartSummary($province, $service);

        return $this->response->setJSON([
            'status'          => true,
            'subtotal'        => $summary['subtotal'],
            'subtotal_fmt'    => format_rupiah($summary['subtotal']),
            'discount'        => $summary['discount_amount'],
            'discount_fmt'    => format_rupiah($summary['discount_amount']),
            'shipping_cost'   => $summary['shipping_cost'],
            'shipping_fmt'    => $summary['shipping_cost'] <= 0 ? 'GRATIS' : format_rupiah($summary['shipping_cost']),
            'grand_total'     => $summary['grand_total'],
            'grand_total_fmt' => format_rupiah($summary['grand_total']),
        ]);
    }

    public function placeOrder()
    {
        $rules = [
            'recipient_name'  => 'required|min_length[3]|max_length[120]',
            'recipient_phone' => 'required|min_length[9]|max_length[25]',
            'address_line'    => 'required|min_length[10]|max_length[500]',
            'province'        => 'required|max_length[100]',
            'city'            => 'required|max_length[100]',
            'district'        => 'required|max_length[100]',
            'postal_code'     => 'required|min_length[4]|max_length[15]',
            'payment_method'  => 'required|in_list[cod,midtrans]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user         = current_user();
        $orderService = new OrderService();

        $payload = [
            'recipient_name'  => $this->request->getPost('recipient_name'),
            'recipient_phone' => $this->request->getPost('recipient_phone'),
            'address_line'    => $this->request->getPost('address_line'),
            'province'        => $this->request->getPost('province'),
            'city'            => $this->request->getPost('city'),
            'district'        => $this->request->getPost('district'),
            'postal_code'     => $this->request->getPost('postal_code'),
            'customer_note'   => $this->request->getPost('customer_note'),
            'courier_name'    => $this->request->getPost('courier_name') ?: 'JNE',
            'courier_service' => $this->request->getPost('courier_service') ?: 'REG',
            'payment_method'  => $this->request->getPost('payment_method'),
        ];

        // Optionally save shipping address to customer's address book
        if ($this->request->getPost('save_address') === '1') {
            $addrModel = new UserAddressModel();
            $hasAny    = $addrModel->where('user_id', (int) $user['id'])->countAllResults() > 0;
            $addrModel->insert([
                'user_id'        => (int) $user['id'],
                'label'          => 'Alamat Pengiriman',
                'recipient_name' => trim((string) $payload['recipient_name']),
                'phone'          => trim((string) $payload['recipient_phone']),
                'address_line'   => trim((string) $payload['address_line']),
                'province'       => trim((string) $payload['province']),
                'city'           => trim((string) $payload['city']),
                'district'       => trim((string) $payload['district']),
                'postal_code'    => trim((string) $payload['postal_code']),
                'is_default'     => $hasAny ? 0 : 1,
            ]);
        }

        $result = $orderService->createOrderFromCart($user, $payload);
        if (! $result['status']) {
            return redirect()->back()->withInput()->with('error', $result['message']);
        }

        $order = $result['order'];

        // If Midtrans selected & configured, generate real Snap Token from backend immediately
        if ($order['payment_method'] === 'midtrans') {
            $midtrans = new MidtransService();
            if ($midtrans->isConfigured()) {
                $snap = $midtrans->createSnapTransaction($order, $result['order_items'], $user);
                if (! $snap['status']) {
                    session()->setFlashdata('warning', $snap['message']);
                }
            } else {
                session()->setFlashdata('warning', 'Pesanan tersimpan, namun Midtrans Server/Client Key belum dikonfigurasi di .env. Admin dapat melengkapi konfigurasi Midtrans di Dashboard Admin.');
            }
        }

        return redirect()->to(site_url('checkout/success/' . $order['order_code']))
            ->with('success', 'Pesanan ' . $order['invoice_number'] . ' berhasil dibuat!');
    }

    public function success(string $orderCode)
    {
        $user       = current_user();
        $orderModel = new OrderModel();
        $row        = $orderModel->where('order_code', $orderCode)->where('user_id', (int) $user['id'])->first();

        if (! $row) {
            return redirect()->to(site_url('account/orders'))->with('error', 'Pesanan tidak ditemukan.');
        }

        $order    = $orderModel->findFullOrder((int) $row['id']);
        $midtrans = new MidtransService();
        $config   = $midtrans->getConfig();

        return $this->renderFront('frontend/checkout/success', [
            'pageTitle'          => 'Konfirmasi Pesanan ' . $order['invoice_number'] . ' — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'order'              => $order,
            'midtransConfigured' => $midtrans->isConfigured(),
            'midtransClientKey'  => $config->clientKey,
            'midtransSnapJsUrl'  => $config->getSnapJsUrl(),
            'midtransIsProd'     => $config->isProduction,
        ]);
    }

    /**
     * Regenerate or create a fresh Midtrans Snap Token strictly on the backend for an unpaid Midtrans order.
     */
    public function requestSnapToken(string $orderCode)
    {
        $user       = current_user();
        $orderModel = new OrderModel();
        $row        = $orderModel->where('order_code', $orderCode)->where('user_id', (int) $user['id'])->first();

        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Pesanan tidak ditemukan.']);
        }
        if ($row['payment_method'] !== 'midtrans') {
            return $this->response->setStatusCode(400)->setJSON(['status' => false, 'message' => 'Pesanan ini menggunakan metode COD.']);
        }
        if ($row['payment_status'] === 'paid' || $row['order_status'] === 'cancelled') {
            return $this->response->setStatusCode(400)->setJSON(['status' => false, 'message' => 'Pesanan tidak dapat dibayar ulang karena sudah lunas atau dibatalkan.']);
        }

        $full     = $orderModel->findFullOrder((int) $row['id']);
        $midtrans = new MidtransService();
        $snap     = $midtrans->createSnapTransaction($full, $full['items'], $user);

        if (! $snap['status']) {
            return $this->response->setStatusCode(422)->setJSON($snap);
        }

        return $this->response->setJSON([
            'status'     => true,
            'snap_token' => $snap['snap_token'],
        ]);
    }

    /**
     * Server-side status verification against Midtrans API (NEVER trusting frontend Snap callback as payment proof!).
     */
    public function checkMidtransStatus(string $orderCode)
    {
        $user       = current_user();
        $orderModel = new OrderModel();
        $row        = $orderModel->where('order_code', $orderCode)->where('user_id', (int) $user['id'])->first();

        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Pesanan tidak ditemukan.']);
        }

        $payment = (new PaymentModel())->where('order_id', $row['id'])->orderBy('id', 'DESC')->first();
        if (! $payment || empty($payment['midtrans_order_id'])) {
            return $this->response->setJSON([
                'status'         => true,
                'order_status'   => $row['order_status'],
                'payment_status' => $row['payment_status'],
                'message'        => 'Menunggu inisiasi pembayaran Midtrans.',
            ]);
        }

        $midtrans = new MidtransService();
        if ($midtrans->isConfigured()) {
            $res = $midtrans->fetchTransactionStatus($payment['midtrans_order_id']);
            if ($res['ok'] && ! empty($res['body']) && ! empty($res['body']['transaction_status'])) {
                $body = $res['body'];
                $body['signature_key'] = hash(
                    'sha512',
                    ($body['order_id'] ?? '') . ($body['status_code'] ?? '') . ($body['gross_amount'] ?? '') . $midtrans->getConfig()->serverKey
                );
                $midtrans->handleNotification($body);
            }
        }

        $fresh = $orderModel->find($row['id']);
        return $this->response->setJSON([
            'status'               => true,
            'order_status'         => $fresh['order_status'],
            'order_status_label'   => order_status_label($fresh['order_status']),
            'payment_status'       => $fresh['payment_status'],
            'payment_status_label' => payment_status_label($fresh['payment_status']),
        ]);
    }

    /**
     * Public Server-to-Server Midtrans Webhook Notification Endpoint (CSRF-excluded, SHA-512 signature verified).
     */
    public function midtransWebhook()
    {
        $raw     = (string) $this->request->getBody();
        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (! is_array($payload) || empty($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['status' => false, 'message' => 'Empty payload']);
        }

        $midtrans = new MidtransService();
        $result   = $midtrans->handleNotification($payload);

        return $this->response
            ->setStatusCode((int) ($result['http_code'] ?? 200))
            ->setJSON([
                'status'  => (bool) $result['status'],
                'message' => $result['message'],
            ]);
    }
}
