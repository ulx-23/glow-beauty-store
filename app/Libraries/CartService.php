<?php

namespace App\Libraries;

use App\Models\CartItemModel;
use App\Models\CartModel;
use App\Models\CouponModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\ProductVariantModel;
use App\Models\VoucherModel;
use App\Models\VoucherUsageModel;

class CartService
{
    protected CartModel $cartModel;
    protected CartItemModel $cartItemModel;
    protected ProductModel $productModel;
    protected ProductVariantModel $variantModel;
    protected ProductImageModel $imageModel;
    protected VoucherModel $voucherModel;
    protected VoucherUsageModel $voucherUsageModel;
    protected CouponModel $couponModel;

    public function __construct()
    {
        $this->cartModel         = new CartModel();
        $this->cartItemModel     = new CartItemModel();
        $this->productModel      = new ProductModel();
        $this->variantModel      = new ProductVariantModel();
        $this->imageModel        = new ProductImageModel();
        $this->voucherModel      = new VoucherModel();
        $this->voucherUsageModel = new VoucherUsageModel();
        $this->couponModel       = new CouponModel();
    }

    public function getOrCreateCart(): array
    {
        $user = current_user();
        if ($user && ! empty($user['id'])) {
            $cart = $this->cartModel->where('user_id', (int) $user['id'])->first();
            if (! $cart) {
                $id   = $this->cartModel->insert(['user_id' => (int) $user['id']]);
                $cart = $this->cartModel->find($id);
            }
            return $cart;
        }

        $sessionId = session_id();
        if ($sessionId === '') {
            session()->start();
            $sessionId = session_id();
        }

        $cart = $this->cartModel->where('session_id', $sessionId)->where('user_id IS NULL', null, false)->first();
        if (! $cart) {
            $id   = $this->cartModel->insert(['session_id' => $sessionId]);
            $cart = $this->cartModel->find($id);
        }
        return $cart;
    }

    /**
     * Merge guest session cart into logged-in user's persistent cart seamlessly.
     */
    public function mergeGuestCartToUser(int $userId, string $oldSessionId): void
    {
        if ($oldSessionId === '') {
            return;
        }

        $guestCart = $this->cartModel->where('session_id', $oldSessionId)->where('user_id IS NULL', null, false)->first();
        if (! $guestCart) {
            return;
        }

        $userCart = $this->cartModel->where('user_id', $userId)->first();
        if (! $userCart) {
            $this->cartModel->update($guestCart['id'], ['user_id' => $userId, 'session_id' => null]);
            return;
        }

        $guestItems = $this->cartItemModel->where('cart_id', $guestCart['id'])->findAll();
        foreach ($guestItems as $gi) {
            $existing = $this->cartItemModel
                ->where('cart_id', $userCart['id'])
                ->where('product_id', $gi['product_id'])
                ->where('variant_id', $gi['variant_id'])
                ->first();

            $maxStock = $this->getLiveStock((int) $gi['product_id'], $gi['variant_id'] ? (int) $gi['variant_id'] : null);
            if ($maxStock <= 0) {
                continue;
            }

            if ($existing) {
                $newQty = min($maxStock, (int) $existing['quantity'] + (int) $gi['quantity']);
                $this->cartItemModel->update($existing['id'], ['quantity' => $newQty, 'is_selected' => 1]);
            } else {
                $this->cartItemModel->insert([
                    'cart_id'     => $userCart['id'],
                    'product_id'  => $gi['product_id'],
                    'variant_id'  => $gi['variant_id'],
                    'quantity'    => min($maxStock, (int) $gi['quantity']),
                    'is_selected' => (int) $gi['is_selected'],
                ]);
            }
        }

        $this->cartModel->delete($guestCart['id']);
    }

    public function getLiveStock(int $productId, ?int $variantId = null): int
    {
        $product = $this->productModel->find($productId);
        if (! $product || $product['status'] !== 'active') {
            return 0;
        }

        if ($variantId !== null) {
            $variant = $this->variantModel
                ->where('id', $variantId)
                ->where('product_id', $productId)
                ->where('is_active', 1)
                ->first();
            if (! $variant) {
                return 0;
            }
            return max(0, min((int) $variant['stock'], (int) $product['stock']));
        }

        return max(0, (int) $product['stock']);
    }

    public function addItem(int $productId, ?int $variantId, int $quantity): array
    {
        if ($quantity < 1) {
            return ['status' => false, 'message' => 'Jumlah produk minimal 1.'];
        }

        $product = $this->productModel->find($productId);
        if (! $product || $product['status'] !== 'active') {
            return ['status' => false, 'message' => 'Produk tidak tersedia atau sedang tidak aktif.'];
        }

        $activeVariants = $this->variantModel->getActiveByProduct($productId);
        if (! empty($activeVariants)) {
            if ($variantId === null) {
                $variantId = (int) $activeVariants[0]['id'];
            } else {
                $validVariant = false;
                foreach ($activeVariants as $av) {
                    if ((int) $av['id'] === $variantId) {
                        $validVariant = true;
                        break;
                    }
                }
                if (! $validVariant) {
                    return ['status' => false, 'message' => 'Varian produk tidak valid.'];
                }
            }
        } else {
            $variantId = null;
        }

        $availableStock = $this->getLiveStock($productId, $variantId);
        if ($availableStock <= 0) {
            return ['status' => false, 'message' => 'Maaf, stok produk sedang habis.'];
        }

        $cart = $this->getOrCreateCart();
        $builder = $this->cartItemModel
            ->where('cart_id', $cart['id'])
            ->where('product_id', $productId);

        if ($variantId === null) {
            $builder->where('variant_id IS NULL', null, false);
        } else {
            $builder->where('variant_id', $variantId);
        }
        $existing = $builder->first();

        $newQty = $existing ? ((int) $existing['quantity'] + $quantity) : $quantity;
        if ($newQty > $availableStock) {
            return [
                'status'  => false,
                'message' => "Stok tidak mencukupi. Maksimal pembelian untuk produk ini adalah {$availableStock} pcs.",
            ];
        }

        if ($existing) {
            $this->cartItemModel->update($existing['id'], ['quantity' => $newQty, 'is_selected' => 1]);
        } else {
            $this->cartItemModel->insert([
                'cart_id'     => $cart['id'],
                'product_id'  => $productId,
                'variant_id'  => $variantId,
                'quantity'    => $newQty,
                'is_selected' => 1,
            ]);
        }

        return [
            'status'     => true,
            'message'    => 'Produk berhasil ditambahkan ke keranjang belanja.',
            'cart_count' => $this->getCartItemCount(),
        ];
    }

    public function updateItemQuantity(int $cartItemId, int $quantity): array
    {
        $cart = $this->getOrCreateCart();
        $item = $this->cartItemModel->where('id', $cartItemId)->where('cart_id', $cart['id'])->first();
        if (! $item) {
            return ['status' => false, 'message' => 'Item keranjang tidak ditemukan.'];
        }

        if ($quantity < 1) {
            $this->cartItemModel->delete($cartItemId);
            return ['status' => true, 'message' => 'Produk dihapus dari keranjang.', 'summary' => $this->getCartSummary()];
        }

        $stock = $this->getLiveStock((int) $item['product_id'], $item['variant_id'] ? (int) $item['variant_id'] : null);
        if ($stock <= 0) {
            return ['status' => false, 'message' => 'Stok produk sedang habis.'];
        }

        if ($quantity > $stock) {
            return [
                'status'    => false,
                'message'   => "Jumlah melebihi stok tersedia ({$stock} pcs).",
                'max_stock' => $stock,
            ];
        }

        $this->cartItemModel->update($cartItemId, ['quantity' => $quantity]);
        return ['status' => true, 'message' => 'Jumlah produk diperbarui.', 'summary' => $this->getCartSummary()];
    }

    public function toggleItemSelection(int $cartItemId, bool $selected): array
    {
        $cart = $this->getOrCreateCart();
        $item = $this->cartItemModel->where('id', $cartItemId)->where('cart_id', $cart['id'])->first();
        if (! $item) {
            return ['status' => false, 'message' => 'Item tidak ditemukan.'];
        }

        $this->cartItemModel->update($cartItemId, ['is_selected' => $selected ? 1 : 0]);
        return ['status' => true, 'summary' => $this->getCartSummary()];
    }

    public function removeItem(int $cartItemId): array
    {
        $cart = $this->getOrCreateCart();
        $item = $this->cartItemModel->where('id', $cartItemId)->where('cart_id', $cart['id'])->first();
        if (! $item) {
            return ['status' => false, 'message' => 'Item tidak ditemukan.'];
        }

        $this->cartItemModel->delete($cartItemId);
        return ['status' => true, 'message' => 'Produk berhasil dihapus dari keranjang.', 'summary' => $this->getCartSummary()];
    }

    public function applyPromoCode(string $code): array
    {
        $code = strtoupper(trim($code));
        $cart = $this->getOrCreateCart();

        if ($code === '') {
            $this->cartModel->update($cart['id'], ['voucher_id' => null, 'coupon_id' => null]);
            return ['status' => true, 'message' => 'Kode promo dilepas.', 'summary' => $this->getCartSummary()];
        }

        $summary = $this->getCartSummary();
        $selectedItems = array_values(array_filter($summary['items'], fn($i) => $i['is_selected']));
        if (empty($selectedItems)) {
            return ['status' => false, 'message' => 'Pilih minimal satu produk terlebih dahulu sebelum menggunakan promo.'];
        }

        $user   = current_user();
        $userId = $user ? (int) $user['id'] : null;

        // 1. Check vouchers table first
        $voucher = $this->voucherModel->where('code', $code)->first();
        if ($voucher) {
            $validation = $this->validateVoucher($voucher, $selectedItems, $userId);
            if (! $validation['valid']) {
                return ['status' => false, 'message' => $validation['message']];
            }
            $this->cartModel->update($cart['id'], ['voucher_id' => $voucher['id'], 'coupon_id' => null]);
            return [
                'status'  => true,
                'message' => "Voucher {$voucher['code']} berhasil diterapkan! Hemat " . format_rupiah($validation['discount']),
                'summary' => $this->getCartSummary(),
            ];
        }

        // 2. Check coupons table
        $coupon = $this->couponModel->where('code', $code)->first();
        if ($coupon) {
            $validation = $this->validateCoupon($coupon, $selectedItems);
            if (! $validation['valid']) {
                return ['status' => false, 'message' => $validation['message']];
            }
            $this->cartModel->update($cart['id'], ['coupon_id' => $coupon['id'], 'voucher_id' => null]);
            return [
                'status'  => true,
                'message' => "Kupon {$coupon['code']} berhasil diterapkan! Hemat " . format_rupiah($validation['discount']),
                'summary' => $this->getCartSummary(),
            ];
        }

        return ['status' => false, 'message' => 'Kode voucher atau kupon tidak ditemukan.'];
    }

    public function validateVoucher(array $voucher, array $selectedItems, ?int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        if ((int) $voucher['is_active'] !== 1) {
            return ['valid' => false, 'message' => 'Voucher sudah tidak aktif.', 'discount' => 0];
        }
        if ($now < $voucher['start_date'] || $now > $voucher['end_date']) {
            return ['valid' => false, 'message' => 'Voucher berada di luar periode promo.', 'discount' => 0];
        }
        if ($voucher['usage_limit'] !== null && (int) $voucher['used_count'] >= (int) $voucher['usage_limit']) {
            return ['valid' => false, 'message' => 'Kuota penggunaan voucher telah habis.', 'discount' => 0];
        }
        if ($userId !== null && ! empty($voucher['per_user_limit'])) {
            $userUsed = $this->voucherUsageModel
                ->where('voucher_id', $voucher['id'])
                ->where('user_id', $userId)
                ->countAllResults();
            if ($userUsed >= (int) $voucher['per_user_limit']) {
                return ['valid' => false, 'message' => 'Anda telah mencapai batas pemakaian untuk voucher ini.', 'discount' => 0];
            }
        }

        // Calculate eligible subtotal according to scope (all / category / product)
        $eligibleSubtotal = 0.0;
        foreach ($selectedItems as $item) {
            $match = false;
            if ($voucher['scope_type'] === 'all') {
                $match = true;
            } elseif ($voucher['scope_type'] === 'category' && (int) $item['category_id'] === (int) $voucher['category_id']) {
                $match = true;
            } elseif ($voucher['scope_type'] === 'product' && (int) $item['product_id'] === (int) $voucher['product_id']) {
                $match = true;
            }
            if ($match) {
                $eligibleSubtotal += (float) $item['line_total'];
            }
        }

        if ($eligibleSubtotal <= 0) {
            return ['valid' => false, 'message' => 'Produk yang dipilih tidak termasuk dalam cakupan voucher ini.', 'discount' => 0];
        }

        if ($eligibleSubtotal < (float) $voucher['min_purchase']) {
            return [
                'valid'    => false,
                'message'  => 'Minimal belanja untuk voucher ini adalah ' . format_rupiah($voucher['min_purchase']) . '.',
                'discount' => 0,
            ];
        }

        $discount = $voucher['discount_type'] === 'percentage'
            ? round($eligibleSubtotal * ((float) $voucher['discount_value'] / 100), 0)
            : (float) $voucher['discount_value'];

        if (! empty($voucher['max_discount']) && (float) $voucher['max_discount'] > 0) {
            $discount = min($discount, (float) $voucher['max_discount']);
        }
        $discount = min($discount, $eligibleSubtotal);

        return ['valid' => true, 'message' => 'OK', 'discount' => $discount];
    }

    public function validateCoupon(array $coupon, array $selectedItems): array
    {
        $now = date('Y-m-d H:i:s');
        if ((int) $coupon['is_active'] !== 1) {
            return ['valid' => false, 'message' => 'Kupon promo tidak aktif.', 'discount' => 0];
        }
        if ($now < $coupon['valid_from'] || $now > $coupon['valid_until']) {
            return ['valid' => false, 'message' => 'Periode kupon promo sudah berakhir.', 'discount' => 0];
        }
        if ($coupon['quota'] !== null && (int) $coupon['used_count'] >= (int) $coupon['quota']) {
            return ['valid' => false, 'message' => 'Kuota kupon promo telah habis.', 'discount' => 0];
        }

        $eligibleSubtotal = 0.0;
        foreach ($selectedItems as $item) {
            $match = true;
            if (! empty($coupon['target_category_id']) && (int) $item['category_id'] !== (int) $coupon['target_category_id']) {
                $match = false;
            }
            if (! empty($coupon['target_product_id']) && (int) $item['product_id'] !== (int) $coupon['target_product_id']) {
                $match = false;
            }
            if ($match) {
                $eligibleSubtotal += (float) $item['line_total'];
            }
        }

        if ($eligibleSubtotal <= 0) {
            return ['valid' => false, 'message' => 'Kupon tidak berlaku untuk produk yang dipilih.', 'discount' => 0];
        }
        if ($eligibleSubtotal < (float) $coupon['min_purchase']) {
            return ['valid' => false, 'message' => 'Minimal pembelian untuk kupon ini ' . format_rupiah($coupon['min_purchase']) . '.', 'discount' => 0];
        }

        $discount = $coupon['discount_type'] === 'percentage'
            ? round($eligibleSubtotal * ((float) $coupon['discount_value'] / 100), 0)
            : (float) $coupon['discount_value'];

        if (! empty($coupon['max_discount']) && (float) $coupon['max_discount'] > 0) {
            $discount = min($discount, (float) $coupon['max_discount']);
        }
        $discount = min($discount, $eligibleSubtotal);

        return ['valid' => true, 'message' => 'OK', 'discount' => $discount];
    }

    /**
     * Always recalculates ALL prices, discounts, weights, and totals strictly from MySQL database.
     */
    public function getCartSummary(?string $province = null, string $courierService = 'REG'): array
    {
        $cart      = $this->getOrCreateCart();
        $rawItems  = $this->cartItemModel->where('cart_id', $cart['id'])->orderBy('id', 'DESC')->findAll();
        $items     = [];
        $subtotal  = 0.0;
        $selectedQty = 0;
        $totalWeight = 0;
        $selectedItems = [];

        foreach ($rawItems as $ri) {
            $product = $this->productModel->find($ri['product_id']);
            if (! $product || $product['status'] !== 'active') {
                continue;
            }

            $variant = null;
            if (! empty($ri['variant_id'])) {
                $variant = $this->variantModel
                    ->where('id', $ri['variant_id'])
                    ->where('product_id', $product['id'])
                    ->where('is_active', 1)
                    ->first();
            }

            $normalPrice   = $variant && $variant['price'] !== null ? (float) $variant['price'] : (float) $product['normal_price'];
            $discountPrice = $variant
                ? ($variant['discount_price'] !== null ? (float) $variant['discount_price'] : null)
                : ($product['discount_price'] !== null ? (float) $product['discount_price'] : null);

            $unitPrice  = effective_price($normalPrice, $discountPrice);
            $liveStock  = $this->getLiveStock((int) $product['id'], $variant ? (int) $variant['id'] : null);
            $weightGram = $variant && ! empty($variant['weight_gram']) ? (int) $variant['weight_gram'] : (int) $product['weight_gram'];
            $qty        = (int) $ri['quantity'];
            $lineTotal  = $unitPrice * $qty;

            $img = $this->imageModel->where('product_id', $product['id'])->orderBy('is_primary', 'DESC')->orderBy('sort_order', 'ASC')->first();

            $entry = [
                'cart_item_id'  => (int) $ri['id'],
                'product_id'    => (int) $product['id'],
                'category_id'   => (int) $product['category_id'],
                'brand_id'      => (int) $product['brand_id'],
                'variant_id'    => $variant ? (int) $variant['id'] : null,
                'product_name'  => $product['name'],
                'product_slug'  => $product['slug'],
                'variant_name'  => $variant ? $variant['variant_name'] : null,
                'product_image' => $img['image_path'] ?? 'assets/images/products/prod-serum.jpg',
                'normal_price'  => $normalPrice,
                'unit_price'    => $unitPrice,
                'quantity'      => $qty,
                'live_stock'    => $liveStock,
                'stock_valid'   => $liveStock >= $qty && $liveStock > 0,
                'weight_gram'   => $weightGram,
                'line_total'    => $lineTotal,
                'is_selected'   => (int) $ri['is_selected'] === 1,
            ];

            $items[] = $entry;

            if ($entry['is_selected']) {
                $selectedItems[] = $entry;
                $subtotal       += $lineTotal;
                $selectedQty    += $qty;
                $totalWeight    += ($weightGram * $qty);
            }
        }

        // Recalculate promo strictly from DB
        $discountAmount = 0.0;
        $appliedPromo   = null;
        $user           = current_user();
        $userId         = $user ? (int) $user['id'] : null;

        if (! empty($cart['voucher_id']) && ! empty($selectedItems)) {
            $voucher = $this->voucherModel->find($cart['voucher_id']);
            if ($voucher) {
                $check = $this->validateVoucher($voucher, $selectedItems, $userId);
                if ($check['valid']) {
                    $discountAmount = $check['discount'];
                    $appliedPromo   = ['type' => 'voucher', 'id' => (int) $voucher['id'], 'code' => $voucher['code'], 'name' => $voucher['name'], 'discount' => $discountAmount];
                } else {
                    $this->cartModel->update($cart['id'], ['voucher_id' => null]);
                }
            }
        } elseif (! empty($cart['coupon_id']) && ! empty($selectedItems)) {
            $coupon = $this->couponModel->find($cart['coupon_id']);
            if ($coupon) {
                $check = $this->validateCoupon($coupon, $selectedItems);
                if ($check['valid']) {
                    $discountAmount = $check['discount'];
                    $appliedPromo   = ['type' => 'coupon', 'id' => (int) $coupon['id'], 'code' => $coupon['code'], 'name' => $coupon['title'], 'discount' => $discountAmount];
                } else {
                    $this->cartModel->update($cart['id'], ['coupon_id' => null]);
                }
            }
        }

        $shippingCost = $this->calculateShippingCost($subtotal, $totalWeight, $province, $courierService);
        $grandTotal   = max(0, $subtotal - $discountAmount + $shippingCost);

        return [
            'cart_id'         => (int) $cart['id'],
            'items'           => $items,
            'selected_items'  => $selectedItems,
            'selected_count'  => count($selectedItems),
            'selected_qty'    => $selectedQty,
            'total_weight'    => $totalWeight,
            'subtotal'        => $subtotal,
            'discount_amount' => $discountAmount,
            'applied_promo'   => $appliedPromo,
            'shipping_cost'   => $shippingCost,
            'grand_total'     => $grandTotal,
            'free_ship_min'   => (float) glow_setting('free_shipping_min', 300000),
        ];
    }

    public function calculateShippingCost(float $subtotal, int $weightGram, ?string $province = null, string $courierService = 'REG'): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        $freeMin = (float) glow_setting('free_shipping_min', 300000);
        if ($courierService === 'REG' && $freeMin > 0 && $subtotal >= $freeMin) {
            return 0.0;
        }

        $javaProvinces = ['DKI Jakarta', 'Jawa Barat', 'Jawa Tengah', 'Jawa Timur', 'DI Yogyakarta', 'Banten'];
        $isJava        = empty($province) || in_array($province, $javaProvinces, true);
        $baseRate      = $isJava
            ? (float) glow_setting('base_shipping_java', 15000)
            : (float) glow_setting('base_shipping_outer', 28000);

        $kg = max(1, (int) ceil($weightGram / 1000));

        $multiplier = 1.0;
        if ($courierService === 'YES') {
            $multiplier = 1.6;
        } elseif ($courierService === 'INSTANT') {
            $multiplier = 2.0;
        }

        return round($baseRate * $kg * $multiplier, 0);
    }

    public function getCartItemCount(): int
    {
        try {
            $cart = $this->getOrCreateCart();
            $row  = $this->cartItemModel->selectSum('quantity')->where('cart_id', $cart['id'])->first();
            return (int) ($row['quantity'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function clearSelectedItems(int $cartId): void
    {
        $this->cartItemModel->where('cart_id', $cartId)->where('is_selected', 1)->delete();
        $this->cartModel->update($cartId, ['voucher_id' => null, 'coupon_id' => null]);
    }
}
