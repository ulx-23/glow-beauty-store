<?php

namespace App\Libraries;

use App\Models\ActivityLogModel;
use App\Models\CouponModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusHistoryModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;
use App\Models\ProductVariantModel;
use App\Models\ShippingModel;
use App\Models\UserNotificationModel;
use App\Models\VoucherModel;
use App\Models\VoucherUsageModel;

class OrderService
{
    protected OrderModel $orderModel;
    protected OrderItemModel $orderItemModel;
    protected PaymentModel $paymentModel;
    protected ShippingModel $shippingModel;
    protected OrderStatusHistoryModel $historyModel;
    protected ProductModel $productModel;
    protected ProductVariantModel $variantModel;
    protected VoucherModel $voucherModel;
    protected VoucherUsageModel $voucherUsageModel;
    protected CouponModel $couponModel;

    public function __construct()
    {
        $this->orderModel        = new OrderModel();
        $this->orderItemModel    = new OrderItemModel();
        $this->paymentModel      = new PaymentModel();
        $this->shippingModel     = new ShippingModel();
        $this->historyModel      = new OrderStatusHistoryModel();
        $this->productModel      = new ProductModel();
        $this->variantModel      = new ProductVariantModel();
        $this->voucherModel      = new VoucherModel();
        $this->voucherUsageModel = new VoucherUsageModel();
        $this->couponModel       = new CouponModel();
    }

    /**
     * Transactional Checkout:
     * - Recalculates all prices, discounts, shipping strictly from DB
     * - Locks product & variant rows with FOR UPDATE to prevent race conditions & negative stock
     * - Handles COD vs Midtrans cleanly with separate order_status & payment_status
     * - Guarantees atomic all-or-nothing execution
     */
    public function createOrderFromCart(array $user, array $input): array
    {
        $paymentMethod = in_array($input['payment_method'] ?? '', ['cod', 'midtrans'], true)
            ? $input['payment_method']
            : 'midtrans';

        if ($paymentMethod === 'cod' && glow_setting('cod_enabled', '1') !== '1') {
            return ['status' => false, 'message' => 'Metode pembayaran COD sedang dinonaktifkan.'];
        }
        if ($paymentMethod === 'midtrans' && glow_setting('midtrans_enabled', '1') !== '1') {
            return ['status' => false, 'message' => 'Metode pembayaran online Midtrans sedang dinonaktifkan.'];
        }

        $courierName    = trim((string) ($input['courier_name'] ?? 'JNE'));
        $courierService = trim((string) ($input['courier_service'] ?? 'REG'));
        $province       = trim((string) ($input['province'] ?? ''));

        $cartService = new CartService();
        $summary     = $cartService->getCartSummary($province, $courierService);

        if (empty($summary['selected_items'])) {
            return ['status' => false, 'message' => 'Tidak ada produk yang dipilih di keranjang belanja.'];
        }

        if ($paymentMethod === 'cod') {
            $maxCod = (float) glow_setting('cod_max_amount', 2000000);
            if ($maxCod > 0 && $summary['grand_total'] > $maxCod) {
                return [
                    'status'  => false,
                    'message' => 'Maksimal nominal pembayaran COD adalah ' . format_rupiah($maxCod) . '. Silakan gunakan Pembayaran Online Midtrans.',
                ];
            }
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $verifiedItems  = [];
            $subtotal       = 0.0;
            $totalWeight    = 0;
            $now            = date('Y-m-d H:i:s');

            // 1. Lock rows and validate stock + fresh DB prices
            foreach ($summary['selected_items'] as $ci) {
                $product = $db->query('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [(int) $ci['product_id']])->getRowArray();
                if (! $product || $product['status'] !== 'active') {
                    throw new \RuntimeException("Produk \"{$ci['product_name']}\" sudah tidak tersedia.");
                }

                $variant = null;
                if (! empty($ci['variant_id'])) {
                    $variant = $db->query('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1 FOR UPDATE', [(int) $ci['variant_id'], (int) $product['id']])->getRowArray();
                    if (! $variant) {
                        throw new \RuntimeException("Varian untuk produk \"{$product['name']}\" tidak ditemukan.");
                    }
                    if ((int) $variant['stock'] < (int) $ci['quantity']) {
                        throw new \RuntimeException("Stok varian {$product['name']} ({$variant['variant_name']}) tersisa {$variant['stock']} pcs.");
                    }
                }

                if ((int) $product['stock'] < (int) $ci['quantity']) {
                    throw new \RuntimeException("Stok produk \"{$product['name']}\" tersisa {$product['stock']} pcs.");
                }

                $normalPrice   = $variant && $variant['price'] !== null ? (float) $variant['price'] : (float) $product['normal_price'];
                $discountPrice = $variant
                    ? ($variant['discount_price'] !== null ? (float) $variant['discount_price'] : null)
                    : ($product['discount_price'] !== null ? (float) $product['discount_price'] : null);
                $unitPrice     = effective_price($normalPrice, $discountPrice);
                $weightGram    = $variant && ! empty($variant['weight_gram']) ? (int) $variant['weight_gram'] : (int) $product['weight_gram'];
                $qty           = (int) $ci['quantity'];
                $lineTotal     = $unitPrice * $qty;

                $subtotal    += $lineTotal;
                $totalWeight += ($weightGram * $qty);

                $verifiedItems[] = [
                    'product_id'    => (int) $product['id'],
                    'category_id'   => (int) $product['category_id'],
                    'variant_id'    => $variant ? (int) $variant['id'] : null,
                    'product_name'  => $product['name'],
                    'variant_name'  => $variant ? $variant['variant_name'] : null,
                    'product_image' => $ci['product_image'],
                    'normal_price'  => $normalPrice,
                    'unit_price'    => $unitPrice,
                    'quantity'      => $qty,
                    'weight_gram'   => $weightGram,
                    'line_total'    => $lineTotal,
                ];
            }

            // 2. Re-verify promo strictly inside transaction
            $discountAmount = 0.0;
            $voucherId      = null;
            $voucherCode    = null;
            $couponId       = null;

            if (! empty($summary['applied_promo'])) {
                if ($summary['applied_promo']['type'] === 'voucher') {
                    $voucher = $db->query('SELECT * FROM vouchers WHERE id = ? FOR UPDATE', [(int) $summary['applied_promo']['id']])->getRowArray();
                    if ($voucher) {
                        $vCheck = $cartService->validateVoucher($voucher, $verifiedItems, (int) $user['id']);
                        if (! $vCheck['valid']) {
                            throw new \RuntimeException($vCheck['message']);
                        }
                        $discountAmount = $vCheck['discount'];
                        $voucherId      = (int) $voucher['id'];
                        $voucherCode    = $voucher['code'];
                    }
                } elseif ($summary['applied_promo']['type'] === 'coupon') {
                    $coupon = $db->query('SELECT * FROM coupons WHERE id = ? FOR UPDATE', [(int) $summary['applied_promo']['id']])->getRowArray();
                    if ($coupon) {
                        $cCheck = $cartService->validateCoupon($coupon, $verifiedItems);
                        if (! $cCheck['valid']) {
                            throw new \RuntimeException($cCheck['message']);
                        }
                        $discountAmount = $cCheck['discount'];
                        $couponId       = (int) $coupon['id'];
                        $voucherCode    = $coupon['code'];
                    }
                }
            }

            $shippingCost = $cartService->calculateShippingCost($subtotal, $totalWeight, $province, $courierService);
            $grandTotal   = max(0, $subtotal - $discountAmount + $shippingCost);

            // 3. Create Order
            $orderCode     = $this->orderModel->generateOrderCode();
            $invoiceNumber = $this->orderModel->generateInvoiceNumber();

            $initialOrderStatus   = $paymentMethod === 'cod' ? 'pending_confirmation' : 'pending_payment';
            $initialPaymentStatus = $paymentMethod === 'cod' ? 'unpaid' : 'pending';

            $orderId = (int) $this->orderModel->insert([
                'order_code'      => $orderCode,
                'invoice_number'  => $invoiceNumber,
                'user_id'         => (int) $user['id'],
                'recipient_name'  => trim((string) $input['recipient_name']),
                'recipient_phone' => trim((string) $input['recipient_phone']),
                'address_line'    => trim((string) $input['address_line']),
                'province'        => $province,
                'city'            => trim((string) $input['city']),
                'district'        => trim((string) $input['district']),
                'postal_code'     => trim((string) $input['postal_code']),
                'customer_note'   => trim((string) ($input['customer_note'] ?? '')) ?: null,
                'payment_method'  => $paymentMethod,
                'order_status'    => $initialOrderStatus,
                'payment_status'  => $initialPaymentStatus,
                'subtotal'        => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_cost'   => $shippingCost,
                'grand_total'     => $grandTotal,
                'voucher_id'      => $voucherId,
                'voucher_code'    => $voucherCode,
                'coupon_id'       => $couponId,
                'stock_deducted'  => 1,
                'stock_restored'  => 0,
            ]);

            // 4. Insert Order Items + Deduct Stock Atomically
            foreach ($verifiedItems as $vi) {
                $this->orderItemModel->insert([
                    'order_id'      => $orderId,
                    'product_id'    => $vi['product_id'],
                    'variant_id'    => $vi['variant_id'],
                    'product_name'  => $vi['product_name'],
                    'variant_name'  => $vi['variant_name'],
                    'product_image' => $vi['product_image'],
                    'normal_price'  => $vi['normal_price'],
                    'unit_price'    => $vi['unit_price'],
                    'quantity'      => $vi['quantity'],
                    'weight_gram'   => $vi['weight_gram'],
                    'line_total'    => $vi['line_total'],
                    'created_at'    => $now,
                ]);

                // Atomic guarded deduction (never goes below 0)
                $beforeStockRow = $db->query('SELECT stock FROM products WHERE id = ?', [$vi['product_id']])->getRowArray();
                $stockBefore    = (int) ($beforeStockRow['stock'] ?? 0);

                $db->query(
                    'UPDATE products SET stock = stock - ?, sold_count = sold_count + ?, status = IF(stock - ? <= 0, "out_of_stock", status) WHERE id = ? AND stock >= ?',
                    [$vi['quantity'], $vi['quantity'], $vi['quantity'], $vi['product_id'], $vi['quantity']]
                );
                if ($db->affectedRows() === 0) {
                    throw new \RuntimeException("Stok produk \"{$vi['product_name']}\" berubah saat checkout. Silakan coba lagi.");
                }

                if ($vi['variant_id'] !== null) {
                    $db->query(
                        'UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?',
                        [$vi['quantity'], $vi['variant_id'], $vi['quantity']]
                    );
                    if ($db->affectedRows() === 0) {
                        throw new \RuntimeException("Stok varian \"{$vi['variant_name']}\" tidak mencukupi.");
                    }
                }

                // Record stock movement ledger entry
                if ($db->tableExists('stock_movements')) {
                    $db->table('stock_movements')->insert([
                        'product_id'     => $vi['product_id'],
                        'variant_id'     => $vi['variant_id'],
                        'movement_type'  => 'out',
                        'quantity'       => $vi['quantity'],
                        'stock_before'   => $stockBefore,
                        'stock_after'    => max(0, $stockBefore - $vi['quantity']),
                        'reference_type' => 'order',
                        'reference_id'   => $orderId,
                        'reason'         => 'Penjualan Pesanan ' . $invoiceNumber,
                        'notes'          => 'Pemotongan stok otomatis saat checkout',
                        'created_by'     => (int) $user['id'],
                        'created_at'     => $now,
                    ]);
                }
            }

            // 5. Record Voucher / Coupon Usage
            if ($voucherId !== null) {
                $this->voucherUsageModel->insert([
                    'voucher_id'      => $voucherId,
                    'user_id'         => (int) $user['id'],
                    'order_id'        => $orderId,
                    'discount_amount' => $discountAmount,
                    'used_at'         => $now,
                ]);
                $db->query('UPDATE vouchers SET used_count = used_count + 1 WHERE id = ?', [$voucherId]);
            } elseif ($couponId !== null) {
                $db->query('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [$couponId]);
            }

            // 6. Create Payment Record
            $this->paymentModel->insert([
                'order_id'           => $orderId,
                'midtrans_order_id'  => null,
                'payment_method'     => $paymentMethod,
                'payment_type'       => $paymentMethod === 'cod' ? 'cod' : null,
                'gross_amount'       => $grandTotal,
                'transaction_status' => $paymentMethod === 'cod' ? 'unpaid' : 'pending',
            ]);

            // 7. Create Shipping Record
            $serviceLabels = [
                'REG'     => 'Reguler (2-3 Hari)',
                'YES'     => 'Express (1 Hari)',
                'INSTANT' => 'Same Day / Instant',
            ];
            $this->shippingModel->insert([
                'order_id'          => $orderId,
                'courier_name'      => $courierName,
                'courier_service'   => $serviceLabels[$courierService] ?? $courierService,
                'shipping_cost'     => $shippingCost,
                'total_weight_gram' => $totalWeight,
                'shipping_status'   => 'pending',
            ]);

            // 8. Record Initial Status History
            $this->historyModel->insert([
                'order_id'           => $orderId,
                'old_status'         => null,
                'new_status'         => $initialOrderStatus,
                'old_payment_status' => null,
                'new_payment_status' => $initialPaymentStatus,
                'note'               => $paymentMethod === 'cod'
                    ? 'Pesanan COD berhasil dibuat. Menunggu konfirmasi dari admin toko.'
                    : 'Pesanan berhasil dibuat. Menunggu pembayaran online melalui Midtrans.',
                'changed_by'         => (int) $user['id'],
                'changed_by_role'    => 'customer',
                'created_at'         => $now,
            ]);

            // 9. Clear selected items from cart
            $cartService->clearSelectedItems($summary['cart_id']);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal disimpan.');
            }

            $db->transCommit();

            UserNotificationModel::push(
                (int) $user['id'],
                'Pesanan ' . $invoiceNumber . ' Dibuat',
                $paymentMethod === 'cod'
                    ? 'Pesanan COD Anda menunggu konfirmasi admin. Pembayaran dilakukan saat barang diterima.'
                    : 'Silakan selesaikan pembayaran melalui Midtrans agar pesanan segera diproses.',
                $orderId,
                'order'
            );

            ActivityLogModel::record(
                'order_created',
                "Pesanan {$orderCode} ({$paymentMethod}) senilai " . format_rupiah($grandTotal) . " berhasil dibuat.",
                'order',
                $orderId
            );

            $order = $this->orderModel->find($orderId);

            return [
                'status'      => true,
                'message'     => 'Pesanan berhasil dibuat.',
                'order'       => $order,
                'order_items' => $verifiedItems,
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Restore stock atomically within an existing DB transaction.
     */
    public function restoreOrderStockWithinTransaction(int $orderId): void
    {
        $db    = \Config\Database::connect();
        $items = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
        $hasLedger = $db->tableExists('stock_movements');
        foreach ($items as $it) {
            $qty       = (int) $it['quantity'];
            $beforeRow = $db->query('SELECT stock FROM products WHERE id = ?', [(int) $it['product_id']])->getRowArray();
            $before    = (int) ($beforeRow['stock'] ?? 0);

            $db->query(
                'UPDATE products SET stock = stock + ?, sold_count = GREATEST(0, sold_count - ?), status = IF(status = "out_of_stock", "active", status) WHERE id = ?',
                [$qty, $qty, (int) $it['product_id']]
            );
            if (! empty($it['variant_id'])) {
                $db->query(
                    'UPDATE product_variants SET stock = stock + ? WHERE id = ?',
                    [$qty, (int) $it['variant_id']]
                );
            }
            if ($hasLedger) {
                $db->table('stock_movements')->insert([
                    'product_id'     => (int) $it['product_id'],
                    'variant_id'     => ! empty($it['variant_id']) ? (int) $it['variant_id'] : null,
                    'movement_type'  => 'in',
                    'quantity'       => $qty,
                    'stock_before'   => $before,
                    'stock_after'    => $before + $qty,
                    'reference_type' => 'cancel',
                    'reference_id'   => $orderId,
                    'reason'         => 'Pengembalian stok pesanan dibatalkan / kedaluwarsa #' . $orderId,
                    'notes'          => 'Restock otomatis sistem',
                    'created_by'     => current_user()['id'] ?? null,
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    /**
     * Customer cancels their own order (only when still unpaid & not yet packed/shipped).
     */
    public function cancelOrderByCustomer(int $orderId, int $userId, string $reason = 'Dibatalkan oleh pelanggan'): array
    {
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE', [$orderId, $userId])->getRowArray();
            if (! $order) {
                throw new \RuntimeException('Pesanan tidak ditemukan.');
            }

            if (! in_array($order['order_status'], ['pending_confirmation', 'pending_payment'], true)) {
                throw new \RuntimeException('Pesanan yang sudah diproses atau dibayar tidak dapat dibatalkan secara langsung. Hubungi CS kami.');
            }

            $oldStatus        = $order['order_status'];
            $oldPaymentStatus = $order['payment_status'];

            $this->orderModel->update($orderId, [
                'order_status'     => 'cancelled',
                'payment_status'   => 'cancelled',
                'cancelled_reason' => $reason,
                'cancelled_at'     => date('Y-m-d H:i:s'),
            ]);

            if ((int) $order['stock_deducted'] === 1 && (int) $order['stock_restored'] === 0) {
                $this->restoreOrderStockWithinTransaction($orderId);
                $this->orderModel->update($orderId, ['stock_restored' => 1]);
            }

            $this->paymentModel->where('order_id', $orderId)->set(['transaction_status' => 'cancel'])->update();

            $this->historyModel->insert([
                'order_id'           => $orderId,
                'old_status'         => $oldStatus,
                'new_status'         => 'cancelled',
                'old_payment_status' => $oldPaymentStatus,
                'new_payment_status' => 'cancelled',
                'note'               => $reason,
                'changed_by'         => $userId,
                'changed_by_role'    => 'customer',
                'created_at'         => date('Y-m-d H:i:s'),
            ]);

            $db->transCommit();
            ActivityLogModel::record('order_cancelled_customer', "Pelanggan membatalkan pesanan {$order['order_code']}", 'order', $orderId);

            return ['status' => true, 'message' => 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.'];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Admin updates order status with strict COD vs Midtrans payment separation rules.
     */
    public function updateStatusByAdmin(int $orderId, string $newStatus, array $adminUser, string $note = '', ?string $trackingNumber = null, ?string $courierName = null): array
    {
        $allowed = ['pending_confirmation', 'pending_payment', 'payment_success', 'processing', 'packed', 'shipped', 'completed', 'cancelled'];
        if (! in_array($newStatus, $allowed, true)) {
            return ['status' => false, 'message' => 'Status pesanan tidak valid.'];
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->getRowArray();
            if (! $order) {
                throw new \RuntimeException('Pesanan tidak ditemukan.');
            }

            // Security Rule: Midtrans unpaid orders cannot be forced into processing/completed without real payment!
            if ($order['payment_method'] === 'midtrans'
                && $order['payment_status'] !== 'paid'
                && in_array($newStatus, ['payment_success', 'processing', 'packed', 'shipped', 'completed'], true)
            ) {
                throw new \RuntimeException('Pesanan Midtrans belum terverifikasi lunas oleh gateway Midtrans. Tidak dapat diproses sebelum status pembayaran Lunas.');
            }

            // Security Rule: COD completed requires payment confirmed received
            if ($order['payment_method'] === 'cod' && $newStatus === 'completed' && $order['payment_status'] !== 'paid') {
                throw new \RuntimeException('Untuk menyelesaikan pesanan COD, konfirmasi pembayaran COD diterima terlebih dahulu.');
            }

            $oldStatus        = $order['order_status'];
            $oldPaymentStatus = $order['payment_status'];
            $newPaymentStatus = $oldPaymentStatus;
            $now              = date('Y-m-d H:i:s');

            $updateData = ['order_status' => $newStatus];

            if ($order['payment_method'] === 'cod' && $oldStatus === 'pending_confirmation' && $newStatus === 'processing') {
                $updateData['cod_confirmed_by'] = (int) $adminUser['id'];
                $updateData['cod_confirmed_at'] = $now;
            }

            if ($newStatus === 'completed') {
                $updateData['completed_at'] = $now;
            }

            if ($newStatus === 'cancelled') {
                $updateData['cancelled_at']     = $now;
                $updateData['cancelled_reason'] = $note !== '' ? $note : 'Dibatalkan oleh admin.';
                if ($oldPaymentStatus !== 'paid') {
                    $newPaymentStatus             = 'cancelled';
                    $updateData['payment_status'] = 'cancelled';
                }
                if ((int) $order['stock_deducted'] === 1 && (int) $order['stock_restored'] === 0) {
                    $this->restoreOrderStockWithinTransaction($orderId);
                    $updateData['stock_restored'] = 1;
                }
            }

            $this->orderModel->update($orderId, $updateData);

            // Sync shipping record
            $shipUpdate = [];
            if ($newStatus === 'packed') {
                $shipUpdate['shipping_status'] = 'packed';
            } elseif ($newStatus === 'shipped') {
                $shipUpdate['shipping_status'] = 'shipped';
                $shipUpdate['shipped_at']      = $now;
            } elseif ($newStatus === 'completed') {
                $shipUpdate['shipping_status'] = 'delivered';
                $shipUpdate['delivered_at']    = $now;
            }
            if ($trackingNumber !== null && trim($trackingNumber) !== '') {
                $shipUpdate['tracking_number'] = trim($trackingNumber);
            }
            if ($courierName !== null && trim($courierName) !== '') {
                $shipUpdate['courier_name'] = trim($courierName);
            }
            if (! empty($shipUpdate)) {
                $this->shippingModel->where('order_id', $orderId)->set($shipUpdate)->update();
            }

            $this->historyModel->insert([
                'order_id'           => $orderId,
                'old_status'         => $oldStatus,
                'new_status'         => $newStatus,
                'old_payment_status' => $oldPaymentStatus,
                'new_payment_status' => $newPaymentStatus,
                'note'               => $note !== '' ? $note : 'Status pesanan diperbarui oleh admin menjadi ' . order_status_label($newStatus),
                'changed_by'         => (int) $adminUser['id'],
                'changed_by_role'    => $adminUser['role_slug'] ?? 'admin',
                'created_at'         => $now,
            ]);

            $db->transCommit();

            UserNotificationModel::push(
                (int) $order['user_id'],
                'Status Pesanan ' . $order['invoice_number'],
                'Status pesanan Anda diperbarui menjadi: ' . order_status_label($newStatus) . ($trackingNumber ? " (Resi: {$trackingNumber})" : '.'),
                $orderId,
                'order'
            );

            ActivityLogModel::record(
                'admin_update_order_status',
                "Admin mengubah status {$order['order_code']} dari {$oldStatus} -> {$newStatus}",
                'order',
                $orderId
            );

            return ['status' => true, 'message' => 'Status pesanan berhasil diperbarui.'];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Explicit, audited COD cash received confirmation (NEVER allowed for Midtrans orders).
     */
    public function confirmCodPaymentReceived(int $orderId, array $adminUser, string $note = ''): array
    {
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $order = $db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->getRowArray();
            if (! $order) {
                throw new \RuntimeException('Pesanan tidak ditemukan.');
            }
            if ($order['payment_method'] !== 'cod') {
                throw new \RuntimeException('Konfirmasi tunai hanya berlaku untuk pesanan COD. Pesanan Midtrans diverifikasi otomatis melalui webhook Midtrans.');
            }
            if ($order['payment_status'] === 'paid') {
                throw new \RuntimeException('Pembayaran COD untuk pesanan ini sudah dikonfirmasi diterima.');
            }
            if ($order['order_status'] === 'cancelled') {
                throw new \RuntimeException('Pesanan yang dibatalkan tidak dapat dikonfirmasi pembayarannya.');
            }

            $now              = date('Y-m-d H:i:s');
            $oldPaymentStatus = $order['payment_status'];

            $this->orderModel->update($orderId, [
                'payment_status'        => 'paid',
                'cod_paid_confirmed_by' => (int) $adminUser['id'],
                'cod_paid_confirmed_at' => $now,
            ]);

            $this->paymentModel->where('order_id', $orderId)->set([
                'transaction_status' => 'settlement',
                'paid_at'            => $now,
                'verified_by'        => (int) $adminUser['id'],
            ])->update();

            $this->historyModel->insert([
                'order_id'           => $orderId,
                'old_status'         => $order['order_status'],
                'new_status'         => $order['order_status'],
                'old_payment_status' => $oldPaymentStatus,
                'new_payment_status' => 'paid',
                'note'               => $note !== '' ? $note : 'Pembayaran COD dikonfirmasi telah diterima oleh kurir / admin.',
                'changed_by'         => (int) $adminUser['id'],
                'changed_by_role'    => $adminUser['role_slug'] ?? 'admin',
                'created_at'         => $now,
            ]);

            $db->transCommit();

            UserNotificationModel::push(
                (int) $order['user_id'],
                'Pembayaran COD Diterima - ' . $order['invoice_number'],
                'Terima kasih! Pembayaran COD untuk pesanan Anda telah dikonfirmasi diterima.',
                $orderId,
                'payment'
            );

            ActivityLogModel::record(
                'admin_confirm_cod_payment',
                "Admin mengonfirmasi pembayaran COD diterima untuk {$order['order_code']} senilai " . format_rupiah($order['grand_total']),
                'order',
                $orderId
            );

            return ['status' => true, 'message' => 'Pembayaran COD berhasil dikonfirmasi diterima.'];
        } catch (\Throwable $e) {
            $db->transRollback();
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }
}
