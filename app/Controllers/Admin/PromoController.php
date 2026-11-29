<?php

namespace App\Controllers\Admin;

use App\Libraries\ExportService;
use App\Libraries\MailerService;
use App\Libraries\UploadService;
use App\Models\ActivityLogModel;
use App\Models\BannerModel;
use App\Models\CategoryModel;
use App\Models\CouponModel;
use App\Models\NewsletterModel;
use App\Models\ProductModel;
use App\Models\VoucherModel;

class PromoController extends AdminBaseController
{
    /**
     * Menu 19: Promo dan Diskon (Product Discounts, Category Batch Discount, Flash Sale / Scheduled Coupons)
     */
    public function index(): string
    {
        $productModel = new ProductModel();
        return $this->renderAdmin('admin/promos/index', [
            'pageTitle'     => 'Promo, Flash Sale & Diskon Produk',
            'activeMenu'    => 'promos',
            'coupons'       => (new CouponModel())->orderBy('id', 'DESC')->findAll(),
            'vouchers'      => (new VoucherModel())->orderBy('id', 'DESC')->findAll(6),
            'categories'    => (new CategoryModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'products'      => $productModel->baseCatalogBuilder()->orderBy('products.id', 'ASC')->findAll(),
        ]);
    }

    public function applyCategoryDiscount()
    {
        $categoryId = (int) $this->request->getPost('category_id');
        $percent    = (float) $this->request->getPost('discount_percent');

        if ($categoryId <= 0 || $percent < 0 || $percent >= 95) {
            return redirect()->back()->with('error', 'Pilih kategori dan masukkan persentase diskon antara 0%–90%.');
        }

        $db = \Config\Database::connect();
        if ($percent == 0) {
            $db->table('products')->where('category_id', $categoryId)->update(['discount_price' => null]);
            ActivityLogModel::record('admin_category_discount_cleared', "Mereset diskon produk kategori #{$categoryId}", 'category', $categoryId);
            return redirect()->back()->with('success', 'Diskon kategori berhasil direset ke harga normal.');
        }

        $factor = (100 - $percent) / 100;
        $db->query('UPDATE products SET discount_price = ROUND(normal_price * ?, -2) WHERE category_id = ? AND deleted_at IS NULL', [$factor, $categoryId]);

        ActivityLogModel::record('admin_category_discount_applied', "Menerapkan diskon {$percent}% pada kategori #{$categoryId}", 'category', $categoryId);
        return redirect()->back()->with('success', "Diskon {$percent}% berhasil diterapkan ke seluruh produk pada kategori terpilih.");
    }

    public function updateProductFlags(int $productId)
    {
        $discRaw = trim((string) $this->request->getPost('discount_price'));
        $model   = new ProductModel();
        $prod    = $model->find($productId);
        if (! $prod) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }

        $disc = ($discRaw !== '' && (float) $discRaw > 0 && (float) $discRaw < (float) $prod['normal_price']) ? (float) $discRaw : null;
        $model->update($productId, [
            'discount_price' => $disc,
            'is_featured'    => $this->request->getPost('is_featured') ? 1 : 0,
            'is_recommended' => $this->request->getPost('is_recommended') ? 1 : 0,
        ]);

        return redirect()->back()->with('success', "Pengaturan promo produk \"{$prod['name']}\" diperbarui.");
    }

    /**
     * Menu 20: Dedicated Voucher Manager
     */
    public function vouchers(): string
    {
        return $this->renderAdmin('admin/promos/vouchers', [
            'pageTitle'  => 'Manajemen Kode Voucher Diskon',
            'activeMenu' => 'vouchers',
            'vouchers'   => (new VoucherModel())->orderBy('id', 'DESC')->findAll(),
            'categories' => (new CategoryModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'products'   => (new ProductModel())->where('status', 'active')->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function storeVoucher()
    {
        $rules = [
            'code'           => 'required|min_length[3]|max_length[50]|is_unique[vouchers.code]',
            'name'           => 'required|max_length[140]',
            'discount_type'  => 'required|in_list[percentage,fixed]',
            'discount_value' => 'required|numeric|greater_than[0]',
            'start_date'     => 'required',
            'end_date'       => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $scope = (string) ($this->request->getPost('scope_type') ?: 'all');
        $id    = (int) (new VoucherModel())->insert([
            'code'           => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'           => trim((string) $this->request->getPost('name')),
            'description'    => trim((string) $this->request->getPost('description')),
            'discount_type'  => $this->request->getPost('discount_type'),
            'discount_value' => (float) $this->request->getPost('discount_value'),
            'min_purchase'   => max(0, (float) ($this->request->getPost('min_purchase') ?: 0)),
            'max_discount'   => $this->request->getPost('max_discount') !== '' ? (float) $this->request->getPost('max_discount') : null,
            'scope_type'     => $scope,
            'category_id'    => $scope === 'category' ? ((int) $this->request->getPost('category_id') ?: null) : null,
            'product_id'     => $scope === 'product' ? ((int) $this->request->getPost('product_id') ?: null) : null,
            'usage_limit'    => $this->request->getPost('usage_limit') !== '' ? (int) $this->request->getPost('usage_limit') : null,
            'per_user_limit' => max(1, (int) ($this->request->getPost('per_user_limit') ?: 1)),
            'start_date'     => date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('start_date'))),
            'end_date'       => date('Y-m-d 23:59:59', strtotime((string) $this->request->getPost('end_date'))),
            'is_active'      => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        ActivityLogModel::record('admin_voucher_created', 'Voucher baru dibuat: ' . $this->request->getPost('code'), 'voucher', $id);
        return redirect()->back()->with('success', 'Voucher promo berhasil dibuat.');
    }

    public function toggleVoucher(int $id)
    {
        $model = new VoucherModel();
        $v     = $model->find($id);
        if ($v) {
            $model->update($id, ['is_active' => (int) $v['is_active'] === 1 ? 0 : 1]);
        }
        return redirect()->back()->with('success', 'Status voucher diperbarui.');
    }

    public function deleteVoucher(int $id)
    {
        (new VoucherModel())->delete($id);
        return redirect()->back()->with('success', 'Voucher berhasil dihapus.');
    }

    public function storeCoupon()
    {
        $rules = [
            'code'           => 'required|min_length[3]|max_length[50]|is_unique[coupons.code]',
            'title'          => 'required|max_length[150]',
            'discount_type'  => 'required|in_list[percentage,fixed]',
            'discount_value' => 'required|numeric|greater_than[0]',
            'valid_from'     => 'required',
            'valid_until'    => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new CouponModel())->insert([
            'code'               => strtoupper(trim((string) $this->request->getPost('code'))),
            'title'              => trim((string) $this->request->getPost('title')),
            'description'        => trim((string) $this->request->getPost('description')),
            'discount_type'      => $this->request->getPost('discount_type'),
            'discount_value'     => (float) $this->request->getPost('discount_value'),
            'min_purchase'       => max(0, (float) ($this->request->getPost('min_purchase') ?: 0)),
            'max_discount'       => $this->request->getPost('max_discount') !== '' ? (float) $this->request->getPost('max_discount') : null,
            'target_category_id' => ((int) $this->request->getPost('target_category_id')) ?: null,
            'target_product_id'  => ((int) $this->request->getPost('target_product_id')) ?: null,
            'quota'              => $this->request->getPost('quota') !== '' ? (int) $this->request->getPost('quota') : null,
            'valid_from'         => date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('valid_from'))),
            'valid_until'        => date('Y-m-d 23:59:59', strtotime((string) $this->request->getPost('valid_until'))),
            'is_public'          => 1,
            'is_active'          => 1,
        ]);

        return redirect()->back()->with('success', 'Flash Sale / Kupon promo tanggal tertentu berhasil dibuat.');
    }

    public function deleteCoupon(int $id)
    {
        (new CouponModel())->delete($id);
        return redirect()->back()->with('success', 'Kupon promo berhasil dihapus.');
    }

    /**
     * Menu 21: Banner Promosi Homepage
     */
    public function banners(): string
    {
        return $this->renderAdmin('admin/promos/banners', [
            'pageTitle'  => 'Manajemen Banner Promosi',
            'activeMenu' => 'banners',
            'banners'    => (new BannerModel())->orderBy('sort_order', 'ASC')->findAll(),
        ]);
    }

    public function storeBanner()
    {
        $rules = ['title' => 'required|max_length[180]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $imagePath = 'assets/images/banners/hero-skincare.jpg';
        $file      = $this->request->getFile('image');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $up = UploadService::uploadImage($file, 'banners', 4096);
            if (! $up['status']) {
                return redirect()->back()->with('error', $up['message']);
            }
            $imagePath = $up['path'];
        }

        (new BannerModel())->insert([
            'badge_text'         => trim((string) $this->request->getPost('badge_text')),
            'title'              => trim((string) $this->request->getPost('title')),
            'subtitle'           => trim((string) $this->request->getPost('subtitle')),
            'cta_primary_text'   => trim((string) ($this->request->getPost('cta_primary_text') ?: 'Belanja Sekarang')),
            'cta_primary_url'    => trim((string) ($this->request->getPost('cta_primary_url') ?: 'products')),
            'cta_secondary_text' => trim((string) $this->request->getPost('cta_secondary_text')) ?: null,
            'cta_secondary_url'  => trim((string) $this->request->getPost('cta_secondary_url')) ?: null,
            'image_path'         => $imagePath,
            'sort_order'         => (int) ($this->request->getPost('sort_order') ?: 1),
            'is_active'          => 1,
        ]);

        ActivityLogModel::record('admin_banner_created', 'Menambahkan banner promosi: ' . $this->request->getPost('title'), 'banner', null);
        return redirect()->back()->with('success', 'Banner promosi berhasil ditambahkan.');
    }

    public function toggleBanner(int $id)
    {
        $m = new BannerModel();
        $b = $m->find($id);
        if ($b) {
            $m->update($id, ['is_active' => (int) $b['is_active'] === 1 ? 0 : 1]);
        }
        return redirect()->back()->with('success', 'Status tampil banner diperbarui.');
    }

    public function deleteBanner(int $id)
    {
        (new BannerModel())->delete($id);
        return redirect()->back()->with('success', 'Banner berhasil dihapus.');
    }

    /**
     * Menu 22: Newsletter Pelanggan
     */
    public function newsletters(): string
    {
        $model = new NewsletterModel();
        $subs  = $model->orderBy('id', 'DESC')->paginate(20);

        return $this->renderAdmin('admin/promos/newsletters', [
            'pageTitle'   => 'Newsletter Pelanggan',
            'activeMenu'  => 'newsletters',
            'subscribers' => $subs,
            'pager'       => $model->pager,
        ]);
    }

    public function exportNewsletters()
    {
        $rows = (new NewsletterModel())->orderBy('id', 'DESC')->findAll();
        $data = array_map(fn($r) => [$r['email'], (int) $r['is_active'] === 1 ? 'Aktif' : 'Nonaktif', $r['subscribed_at']], $rows);

        return ExportService::downloadExcel(
            'subscriber-newsletter-glow-' . date('Ymd') . '.xls',
            'Newsletter',
            ['Email Pelanggan', 'Status', 'Tanggal Berlangganan'],
            $data
        );
    }

    public function broadcastNewsletter()
    {
        $subject = trim((string) $this->request->getPost('subject'));
        $message = trim((string) $this->request->getPost('message'));
        if ($subject === '' || $message === '') {
            return redirect()->back()->with('error', 'Subjek dan isi pesan broadcast wajib diisi.');
        }

        $subs   = (new NewsletterModel())->where('is_active', 1)->findAll(50);
        $mailer = new MailerService();
        $sent   = 0;
        $safeMsg = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

        foreach ($subs as $s) {
            if ($mailer->sendHtml($s['email'], $subject, "<div style='font-family:sans-serif;max-width:560px;margin:auto;padding:24px;border:1px solid #eee;border-radius:16px;'><h3 style='color:#8F385B;'>GLOW BEAUTY STORE</h3><div>{$safeMsg}</div></div>")) {
                $sent++;
            }
        }

        ActivityLogModel::record('admin_newsletter_broadcast', "Mengirim broadcast newsletter '{$subject}' ke {$sent} pelanggan", 'newsletter', null);
        return redirect()->back()->with('success', "Broadcast newsletter berhasil dikirim ke {$sent} subscriber aktif.");
    }
}
