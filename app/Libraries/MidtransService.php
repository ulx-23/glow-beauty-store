<?php

namespace App\Libraries;

use App\Models\ActivityLogModel;
use App\Models\OrderModel;
use App\Models\OrderStatusHistoryModel;
use App\Models\PaymentModel;
use App\Models\PaymentNotificationModel;
use App\Models\UserNotificationModel;
use Config\Midtrans;

class MidtransService
{
    protected Midtrans $config;

    public function __construct()
    {
        $this->config = new Midtrans();
    }

    public function getConfig(): Midtrans
    {
        return $this->config;
    }

    public function isConfigured(): bool
    {
        return $this->config->isConfigured();
    }

    /**
     * Create Snap Transaction Token strictly from Backend using Server Key & DB Order Data.
     */
    public function createSnapTransaction(array $order, array $orderItems, array $customer): array
    {
        if (! $this->isConfigured()) {
            return [
                'status'  => false,
                'message' => 'Konfigurasi Midtrans (Server Key & Client Key) belum diatur di file .env.',
            ];
        }

        $midtransOrderId = $order['order_code'] . '-' . time();
        $grossAmount     = (int) round((float) $order['grand_total']);

        $itemDetails = [];
        $itemsSum    = 0;
        foreach ($orderItems as $item) {
            $unitPrice = (int) round((float) $item['unit_price']);
            $qty       = (int) $item['quantity'];
            $itemDetails[] = [
                'id'       => 'PROD-' . $item['product_id'] . ($item['variant_id'] ? '-' . $item['variant_id'] : ''),
                'price'    => $unitPrice,
                'quantity' => $qty,
                'name'     => mb_substr($item['product_name'] . ($item['variant_name'] ? ' (' . $item['variant_name'] . ')' : ''), 0, 50),
            ];
            $itemsSum += ($unitPrice * $qty);
        }

        $shippingCost = (int) round((float) $order['shipping_cost']);
        if ($shippingCost > 0) {
            $itemDetails[] = [
                'id'       => 'SHIPPING',
                'price'    => $shippingCost,
                'quantity' => 1,
                'name'     => 'Biaya Pengiriman',
            ];
            $itemsSum += $shippingCost;
        }

        $discount = (int) round((float) $order['discount_amount']);
        if ($discount > 0) {
            $itemDetails[] = [
                'id'       => 'DISCOUNT',
                'price'    => -$discount,
                'quantity' => 1,
                'name'     => 'Diskon Promo' . (! empty($order['voucher_code']) ? ' (' . $order['voucher_code'] . ')' : ''),
            ];
            $itemsSum -= $discount;
        }

        // Safeguard exact gross_amount consistency required by Midtrans Snap API
        if ($itemsSum !== $grossAmount) {
            $diff = $grossAmount - $itemsSum;
            $itemDetails[] = [
                'id'       => 'ADJUSTMENT',
                'price'    => $diff,
                'quantity' => 1,
                'name'     => 'Penyesuaian Pembulatan',
            ];
        }

        $channelsSetting = trim((string) glow_setting('midtrans_channels', ''));
        $enabledPayments = $channelsSetting !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $channelsSetting))))
            : null;

        $payload = [
            'transaction_details' => [
                'order_id'     => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details'        => $itemDetails,
            'customer_details'    => [
                'first_name'       => mb_substr($order['recipient_name'], 0, 50),
                'email'            => $customer['email'] ?? 'customer@glowbeautystore.id',
                'phone'            => $order['recipient_phone'],
                'shipping_address' => [
                    'first_name'   => mb_substr($order['recipient_name'], 0, 50),
                    'phone'        => $order['recipient_phone'],
                    'address'      => mb_substr($order['address_line'], 0, 200),
                    'city'         => $order['city'],
                    'postal_code'  => $order['postal_code'],
                    'country_code' => 'IDN',
                ],
            ],
            'credit_card' => [
                'secure' => $this->config->is3ds,
            ],
            'callbacks'   => [
                'finish' => site_url('account/orders/' . $order['order_code'] . '?payment_return=1'),
            ],
        ];

        if (! empty($enabledPayments)) {
            $payload['enabled_payments'] = $enabledPayments;
        }

        $response = $this->httpRequest('POST', $this->config->getSnapUrl(), $payload);
        if (! $response['ok']) {
            log_message('error', 'Midtrans Snap create error for ' . $order['order_code'] . ': ' . ($response['error'] ?? json_encode($response['body'])));
            return [
                'status'  => false,
                'message' => 'Gagal terhubung ke Midtrans Snap: ' . ($response['error'] ?? ($response['body']['error_messages'][0] ?? 'Terjadi kesalahan gateway.')),
            ];
        }

        $body = $response['body'];
        if (empty($body['token'])) {
            return [
                'status'  => false,
                'message' => 'Midtrans tidak mengembalikan Snap token. Periksa Server Key & konfigurasi Midtrans.',
            ];
        }

        // Persist Snap Token & unique midtrans_order_id into payments table
        $paymentModel = new PaymentModel();
        $existing     = $paymentModel->where('order_id', $order['id'])->orderBy('id', 'DESC')->first();
        $paymentData  = [
            'order_id'           => $order['id'],
            'midtrans_order_id'  => $midtransOrderId,
            'payment_method'     => 'midtrans',
            'gross_amount'       => $grossAmount,
            'snap_token'         => $body['token'],
            'snap_redirect_url'  => $body['redirect_url'] ?? null,
            'transaction_status' => 'pending',
            'expired_at'         => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'raw_response'       => json_encode($body),
        ];

        if ($existing) {
            $paymentModel->update($existing['id'], $paymentData);
        } else {
            $paymentModel->insert($paymentData);
        }

        return [
            'status'            => true,
            'snap_token'        => $body['token'],
            'redirect_url'      => $body['redirect_url'] ?? null,
            'midtrans_order_id' => $midtransOrderId,
        ];
    }

    /**
     * Fetch live transaction status directly from Midtrans API (server-to-server).
     */
    public function fetchTransactionStatus(string $midtransOrderId): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'Midtrans belum dikonfigurasi.'];
        }
        $url = $this->config->getApiBaseUrl() . '/' . rawurlencode($midtransOrderId) . '/status';
        return $this->httpRequest('GET', $url);
    }

    /**
     * Official Midtrans SHA-512 Signature Verification:
     * SHA512(order_id + status_code + gross_amount + ServerKey)
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey   = trim($this->config->serverKey);
        $orderId     = (string) ($payload['order_id'] ?? '');
        $statusCode  = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature   = (string) ($payload['signature_key'] ?? '');

        if ($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        return hash_equals($expected, strtolower($signature));
    }

    /**
     * Idempotent Midtrans Webhook Handler with signature validation, amount verification,
     * separated order/payment statuses, and double-deduction / double-restoration protection.
     */
    public function handleNotification(array $payload): array
    {
        $midtransOrderId   = (string) ($payload['order_id'] ?? '');
        $transactionId     = (string) ($payload['transaction_id'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus       = (string) ($payload['fraud_status'] ?? '');
        $statusCode        = (string) ($payload['status_code'] ?? '');
        $grossAmountStr    = (string) ($payload['gross_amount'] ?? '0');
        $grossAmount       = (float) $grossAmountStr;
        $paymentType       = (string) ($payload['payment_type'] ?? '');
        $signatureKey      = (string) ($payload['signature_key'] ?? '');

        if ($midtransOrderId === '' || $transactionStatus === '') {
            return ['http_code' => 400, 'status' => false, 'message' => 'Payload notifikasi tidak valid.'];
        }

        $signatureValid = $this->verifySignature($payload);

        // Build deterministic idempotency key so duplicate webhook deliveries are safely ignored
        $idempotencyKey = hash('sha256', implode('|', [
            $midtransOrderId,
            $transactionId,
            $transactionStatus,
            $fraudStatus,
            $statusCode,
            $grossAmountStr,
        ]));

        $notifModel   = new PaymentNotificationModel();
        $paymentModel = new PaymentModel();
        $orderModel   = new OrderModel();

        // Check if this exact notification event has already been processed
        $duplicate = $notifModel->where('idempotency_key', $idempotencyKey)->first();
        if ($duplicate && (int) $duplicate['processed'] === 1) {
            return [
                'http_code' => 200,
                'status'    => true,
                'message'   => 'Notifikasi duplikat terdeteksi dan diabaikan secara idempotent.',
            ];
        }

        // Locate payment & order by midtrans_order_id (or fallback to exact order_code)
        $payment = $paymentModel->where('midtrans_order_id', $midtransOrderId)->first();
        $order   = $payment ? $orderModel->find($payment['order_id']) : $orderModel->where('order_code', $midtransOrderId)->first();

        $notifData = [
            'order_id'           => $order['id'] ?? null,
            'payment_id'         => $payment['id'] ?? null,
            'midtrans_order_id'  => $midtransOrderId,
            'transaction_id'     => $transactionId !== '' ? $transactionId : null,
            'transaction_status' => $transactionStatus,
            'fraud_status'       => $fraudStatus !== '' ? $fraudStatus : null,
            'payment_type'       => $paymentType !== '' ? $paymentType : null,
            'status_code'        => $statusCode !== '' ? $statusCode : null,
            'gross_amount'       => $grossAmount,
            'signature_key'      => $signatureKey,
            'signature_valid'    => $signatureValid ? 1 : 0,
            'idempotency_key'    => $idempotencyKey,
            'processed'          => 0,
            'payload'            => json_encode($payload),
            'created_at'         => date('Y-m-d H:i:s'),
        ];

        if ($duplicate) {
            $notifId = (int) $duplicate['id'];
        } else {
            $notifId = (int) $notifModel->insert($notifData);
        }

        if (! $signatureValid) {
            $notifModel->update($notifId, ['processing_note' => 'Signature key tidak valid']);
            ActivityLogModel::record('midtrans_invalid_signature', "Signature webhook Midtrans tidak valid untuk {$midtransOrderId}", 'order', $order['id'] ?? null, null, 'webhook');
            return ['http_code' => 403, 'status' => false, 'message' => 'Signature key tidak valid.'];
        }

        if (! $order || ! $payment) {
            $notifModel->update($notifId, ['processing_note' => 'Pesanan tidak ditemukan']);
            return ['http_code' => 404, 'status' => false, 'message' => 'Pesanan tidak ditemukan.'];
        }

        // Verify nominal gross_amount matches database grand_total
        $expectedAmount = round((float) $order['grand_total'], 2);
        if (abs($expectedAmount - round($grossAmount, 2)) > 1.0) {
            $notifModel->update($notifId, ['processing_note' => "Nominal tidak cocok: expected {$expectedAmount}, got {$grossAmount}"]);
            ActivityLogModel::record('midtrans_amount_mismatch', "Nominal pembayaran tidak cocok pada {$order['order_code']}: expected {$expectedAmount}, received {$grossAmount}", 'order', (int) $order['id'], null, 'webhook');
            return ['http_code' => 422, 'status' => false, 'message' => 'Nominal pembayaran tidak sesuai dengan total pesanan.'];
        }

        // Map Midtrans transaction_status & fraud_status to separated payment_status & order_status
        $mapped = $this->mapMidtransStatus($transactionStatus, $fraudStatus, $order['order_status']);

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // Lock order row to prevent race conditions from simultaneous webhook deliveries
            $lockedOrder = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [(int) $order['id']])->getRowArray();

            $oldOrderStatus   = $lockedOrder['order_status'];
            $oldPaymentStatus = $lockedOrder['payment_status'];

            // Do not downgrade already completed/shipped/packed order back to payment_success
            $finalOrderStatus = $mapped['order_status'];
            if (in_array($oldOrderStatus, ['processing', 'packed', 'shipped', 'completed'], true) && $finalOrderStatus === 'payment_success') {
                $finalOrderStatus = $oldOrderStatus;
            }

            // Extract VA / Bank metadata if present
            $vaNumber = null;
            $bank     = null;
            if (! empty($payload['va_numbers'][0])) {
                $vaNumber = $payload['va_numbers'][0]['va_number'] ?? null;
                $bank     = $payload['va_numbers'][0]['bank'] ?? null;
            } elseif (! empty($payload['permata_va_number'])) {
                $vaNumber = $payload['permata_va_number'];
                $bank     = 'permata';
            } elseif (! empty($payload['bill_key'])) {
                $vaNumber = $payload['bill_key'];
                $bank     = 'mandiri';
            } elseif (! empty($payload['acquirer'])) {
                $bank = $payload['acquirer'];
            }

            $paymentUpdate = [
                'transaction_id'     => $transactionId !== '' ? $transactionId : $payment['transaction_id'],
                'payment_type'       => $paymentType !== '' ? $paymentType : $payment['payment_type'],
                'transaction_status' => $transactionStatus,
                'fraud_status'       => $fraudStatus !== '' ? $fraudStatus : $payment['fraud_status'],
                'va_number'          => $vaNumber ?? $payment['va_number'],
                'bank'               => $bank ?? $payment['bank'],
                'raw_response'       => json_encode($payload),
            ];
            if ($mapped['payment_status'] === 'paid' && empty($payment['paid_at'])) {
                $paymentUpdate['paid_at'] = date('Y-m-d H:i:s');
            }
            $paymentModel->update($payment['id'], $paymentUpdate);

            $orderUpdate = [
                'payment_status' => $mapped['payment_status'],
                'order_status'   => $finalOrderStatus,
            ];
            if ($finalOrderStatus === 'cancelled' && empty($lockedOrder['cancelled_at'])) {
                $orderUpdate['cancelled_at']     = date('Y-m-d H:i:s');
                $orderUpdate['cancelled_reason'] = "Pembayaran Midtrans berstatus: {$transactionStatus}";
            }
            $orderModel->update($lockedOrder['id'], $orderUpdate);

            // Restore stock ONCE ONLY if payment expired / cancelled / denied / refunded and stock was previously deducted
            if ($mapped['restore_stock'] && (int) $lockedOrder['stock_deducted'] === 1 && (int) $lockedOrder['stock_restored'] === 0) {
                $orderService = new OrderService();
                $orderService->restoreOrderStockWithinTransaction((int) $lockedOrder['id']);
                $orderModel->update($lockedOrder['id'], ['stock_restored' => 1]);
            }

            // Record order status history if status changed
            if ($oldOrderStatus !== $finalOrderStatus || $oldPaymentStatus !== $mapped['payment_status']) {
                (new OrderStatusHistoryModel())->insert([
                    'order_id'           => $lockedOrder['id'],
                    'old_status'         => $oldOrderStatus,
                    'new_status'         => $finalOrderStatus,
                    'old_payment_status' => $oldPaymentStatus,
                    'new_payment_status' => $mapped['payment_status'],
                    'note'               => "Webhook Midtrans: status={$transactionStatus}" . ($paymentType ? ", metode={$paymentType}" : ''),
                    'changed_by'         => null,
                    'changed_by_role'    => 'midtrans_webhook',
                    'created_at'         => date('Y-m-d H:i:s'),
                ]);

                UserNotificationModel::push(
                    (int) $lockedOrder['user_id'],
                    'Update Pembayaran ' . $lockedOrder['invoice_number'],
                    'Status pembayaran pesanan Anda kini: ' . payment_status_label($mapped['payment_status']) . ' (' . order_status_label($finalOrderStatus) . ').',
                    (int) $lockedOrder['id'],
                    'payment'
                );
            }

            $notifModel->update($notifId, [
                'processed'       => 1,
                'processed_at'    => date('Y-m-d H:i:s'),
                'processing_note' => "Berhasil diproses -> order:{$finalOrderStatus}, payment:{$mapped['payment_status']}",
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                return ['http_code' => 500, 'status' => false, 'message' => 'Gagal menyimpan pembaruan transaksi.'];
            }

            $db->transCommit();

            ActivityLogModel::record(
                'midtrans_webhook_processed',
                "Webhook Midtrans {$transactionStatus} diproses untuk {$lockedOrder['order_code']}",
                'order',
                (int) $lockedOrder['id'],
                null,
                'webhook'
            );

            return ['http_code' => 200, 'status' => true, 'message' => 'Notifikasi Midtrans berhasil diproses.'];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Midtrans webhook exception: ' . $e->getMessage());
            return ['http_code' => 500, 'status' => false, 'message' => 'Terjadi kesalahan saat memproses notifikasi.'];
        }
    }

    public function mapMidtransStatus(string $transactionStatus, string $fraudStatus, string $currentOrderStatus): array
    {
        switch ($transactionStatus) {
            case 'capture':
                if ($fraudStatus === 'challenge') {
                    return ['payment_status' => 'pending', 'order_status' => 'pending_payment', 'restore_stock' => false];
                }
                if ($fraudStatus === 'deny') {
                    return ['payment_status' => 'failed', 'order_status' => 'cancelled', 'restore_stock' => true];
                }
                return ['payment_status' => 'paid', 'order_status' => 'payment_success', 'restore_stock' => false];

            case 'settlement':
                return ['payment_status' => 'paid', 'order_status' => 'payment_success', 'restore_stock' => false];

            case 'pending':
                return ['payment_status' => 'pending', 'order_status' => 'pending_payment', 'restore_stock' => false];

            case 'expire':
                return ['payment_status' => 'expired', 'order_status' => 'cancelled', 'restore_stock' => true];

            case 'cancel':
                return ['payment_status' => 'cancelled', 'order_status' => 'cancelled', 'restore_stock' => true];

            case 'deny':
                return ['payment_status' => 'failed', 'order_status' => 'cancelled', 'restore_stock' => true];

            case 'refund':
                return ['payment_status' => 'refunded', 'order_status' => 'cancelled', 'restore_stock' => true];

            case 'partial_refund':
                return ['payment_status' => 'partial_refund', 'order_status' => $currentOrderStatus, 'restore_stock' => false];

            default:
                return ['payment_status' => 'pending', 'order_status' => $currentOrderStatus, 'restore_stock' => false];
        }
    }

    protected function httpRequest(string $method, string $url, ?array $payload = null): array
    {
        $ch = curl_init();
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->config->serverKey . ':'),
        ];

        $opts = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        // Use Laragon CA bundle if available on Windows
        $caBundleCandidates = [
            ini_get('curl.cainfo'),
            'D:\\laragon\\etc\\ssl\\cacert.pem',
        ];
        foreach ($caBundleCandidates as $ca) {
            if (! empty($ca) && is_file($ca)) {
                $opts[CURLOPT_CAINFO] = $ca;
                break;
            }
        }

        if ($method === 'POST') {
            $opts[CURLOPT_POST]       = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
        }

        curl_setopt_array($ch, $opts);
        $raw   = curl_exec($ch);
        $errno = curl_errno($ch);
        $err   = curl_error($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return ['ok' => false, 'http_code' => 0, 'error' => $err, 'body' => null];
        }

        $decoded = json_decode((string) $raw, true);
        return [
            'ok'        => $code >= 200 && $code < 300,
            'http_code' => $code,
            'error'     => $code >= 400 ? ($decoded['error_messages'][0] ?? $decoded['status_message'] ?? "HTTP {$code}") : null,
            'body'      => $decoded,
        ];
    }
}
