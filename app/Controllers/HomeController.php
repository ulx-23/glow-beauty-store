<?php

namespace App\Controllers;

use App\Models\BannerModel;
use App\Models\BrandModel;
use App\Models\CategoryModel;
use App\Models\CouponModel;
use App\Models\NewsletterModel;
use App\Models\ProductModel;
use App\Models\ReviewModel;
use App\Models\VoucherModel;

class HomeController extends BaseController
{
    public function index(): string
    {
        $productModel  = new ProductModel();
        $categoryModel = new CategoryModel();
        $brandModel    = new BrandModel();
        $bannerModel   = new BannerModel();
        $reviewModel   = new ReviewModel();
        $voucherModel  = new VoucherModel();

        return $this->renderFront('frontend/home', [
            'pageTitle'          => glow_setting('store_name', 'GLOW BEAUTY STORE') . ' — Reveal Your Natural Beauty',
            'banners'            => $bannerModel->getActiveBanners(),
            'featuredCategories' => $categoryModel->getFeaturedCategories(8),
            'bestSellers'        => $productModel->getBestSellers(8),
            'latestProducts'     => $productModel->getLatestProducts(8),
            'recommendedProducts'=> $productModel->getRecommendedProducts(4),
            'promoProducts'      => $productModel->getPromoProducts(4),
            'brands'             => $brandModel->getActiveBrands(),
            'testimonials'       => $reviewModel->getFeaturedTestimonials(6),
            'activeVouchers'     => $voucherModel->getActiveVouchers(),
        ]);
    }

    public function categories(): string
    {
        return $this->renderFront('frontend/categories', [
            'pageTitle'  => 'Kategori Kosmetik & Skincare — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'categories' => (new CategoryModel())->getWithProductCounts(),
            'brands'     => (new BrandModel())->getActiveBrands(),
        ]);
    }

    public function promo(): string
    {
        $productModel = new ProductModel();
        return $this->renderFront('frontend/promo', [
            'pageTitle'     => 'Promo & Voucher Spesial — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'vouchers'      => (new VoucherModel())->getActiveVouchers(),
            'coupons'       => (new CouponModel())->getPublicActiveCoupons(),
            'promoProducts' => $productModel->getPromoProducts(12),
        ]);
    }

    public function subscribeNewsletter()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => false, 'message' => 'Format alamat email tidak valid.']);
            }
            return redirect()->back()->with('error', 'Format alamat email tidak valid.');
        }

        $model = new NewsletterModel();
        $exist = $model->where('email', $email)->first();
        if ($exist) {
            $msg = 'Email Anda sudah terdaftar di Beauty Club Glow Beauty Store.';
            return $this->request->isAJAX()
                ? $this->response->setJSON(['status' => true, 'message' => $msg])
                : redirect()->back()->with('success', $msg);
        }

        $model->insert([
            'email'         => $email,
            'is_active'     => 1,
            'subscribed_at' => date('Y-m-d H:i:s'),
        ]);

        $msg = 'Terima kasih telah bergabung! Nantikan penawaran eksklusif & tips kecantikan di inbox Anda.';
        return $this->request->isAJAX()
            ? $this->response->setJSON(['status' => true, 'message' => $msg])
            : redirect()->back()->with('success', $msg);
    }
}
