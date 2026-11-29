<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Models\VoucherModel;

class CartController extends BaseController
{
    protected CartService $cartService;

    public function __construct()
    {
        $this->cartService = new CartService();
    }

    public function index(): string
    {
        $summary = $this->cartService->getCartSummary();
        return $this->renderFront('frontend/cart/index', [
            'pageTitle'      => 'Keranjang Belanja — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'summary'        => $summary,
            'activeVouchers' => (new VoucherModel())->getActiveVouchers(),
        ]);
    }

    public function add()
    {
        $productId = (int) $this->request->getPost('product_id');
        $variantId = $this->request->getPost('variant_id');
        $variantId = ($variantId !== '' && $variantId !== null) ? (int) $variantId : null;
        $quantity  = max(1, (int) ($this->request->getPost('quantity') ?: 1));

        $result = $this->cartService->addItem($productId, $variantId, $quantity);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($result);
        }

        if ($result['status']) {
            if ($this->request->getPost('buy_now') === '1') {
                return redirect()->to(site_url('checkout'));
            }
            return redirect()->back()->with('success', $result['message']);
        }
        return redirect()->back()->with('error', $result['message']);
    }

    public function update()
    {
        $itemId = (int) $this->request->getPost('cart_item_id');
        $qty    = (int) $this->request->getPost('quantity');

        $result = $this->cartService->updateItemQuantity($itemId, $qty);
        $result['cart_count'] = $this->cartService->getCartItemCount();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($result);
        }
        return redirect()->to(site_url('cart'))->with($result['status'] ? 'success' : 'error', $result['message']);
    }

    public function toggle()
    {
        $itemId   = (int) $this->request->getPost('cart_item_id');
        $selected = $this->request->getPost('is_selected') === '1' || $this->request->getPost('is_selected') === 'true';

        $result = $this->cartService->toggleItemSelection($itemId, $selected);
        return $this->response->setJSON($result);
    }

    public function remove()
    {
        $itemId = (int) $this->request->getPost('cart_item_id');
        $result = $this->cartService->removeItem($itemId);
        $result['cart_count'] = $this->cartService->getCartItemCount();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($result);
        }
        return redirect()->to(site_url('cart'))->with($result['status'] ? 'success' : 'error', $result['message']);
    }

    public function applyPromo()
    {
        $code   = trim((string) $this->request->getPost('promo_code'));
        $result = $this->cartService->applyPromoCode($code);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($result);
        }
        return redirect()->to(site_url('cart'))->with($result['status'] ? 'success' : 'error', $result['message']);
    }

    public function summary()
    {
        $province = trim((string) $this->request->getGet('province'));
        $service  = trim((string) ($this->request->getGet('service') ?: 'REG'));
        return $this->response->setJSON([
            'status'  => true,
            'summary' => $this->cartService->getCartSummary($province ?: null, $service),
        ]);
    }
}
