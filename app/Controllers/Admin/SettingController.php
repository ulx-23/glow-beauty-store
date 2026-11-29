<?php

namespace App\Controllers\Admin;

use App\Libraries\MidtransService;
use App\Libraries\UploadService;
use App\Models\ActivityLogModel;
use App\Models\BannerModel;
use App\Models\SettingModel;

class SettingController extends AdminBaseController
{
    /**
     * Menu 27: Pengaturan Toko (Identitas, Logo, Favicon, Sosial Media, Pajak, Notifikasi, SEO)
     */
    public function website(): string
    {
        $settings = (new SettingModel())->getAllAssoc();
        $banners  = (new BannerModel())->orderBy('sort_order', 'ASC')->findAll();

        return $this->renderAdmin('admin/settings/website', [
            'pageTitle'  => 'Pengaturan Toko, Pajak & SEO',
            'activeMenu' => 'settings',
            'settings'   => $settings,
            'banners'    => $banners,
        ]);
    }

    public function updateWebsite()
    {
        $keys = [
            'store_name'           => 'general',
            'store_tagline'        => 'general',
            'store_description'    => 'general',
            'store_email'          => 'general',
            'store_phone'          => 'general',
            'store_address'        => 'general',
            'instagram_url'        => 'general',
            'tiktok_url'           => 'general',
            'announcement_bar'     => 'general',
            'seo_meta_title'       => 'seo',
            'seo_meta_description' => 'seo',
            'seo_meta_keywords'    => 'seo',
            'tax_rate'             => 'tax',
        ];

        $model = new SettingModel();
        foreach ($keys as $key => $group) {
            if ($this->request->getPost($key) !== null) {
                $model->setValue($key, trim((string) $this->request->getPost($key)), $group);
            }
        }

        // Also keep backward-compatible shipping fields if posted from website form
        foreach (['free_shipping_min', 'base_shipping_java', 'base_shipping_outer', 'cod_max_amount'] as $sKey) {
            if ($this->request->getPost($sKey) !== null) {
                $model->setValue($sKey, trim((string) $this->request->getPost($sKey)), 'shipping');
            }
        }

        $model->setValue('tax_enabled', $this->request->getPost('tax_enabled') ? '1' : '0', 'tax', 'boolean');
        $model->setValue('notif_new_order', $this->request->getPost('notif_new_order') ? '1' : '0', 'notification', 'boolean');
        $model->setValue('notif_low_stock', $this->request->getPost('notif_low_stock') ? '1' : '0', 'notification', 'boolean');

        // Logo & Favicon Uploads
        $logoFile = $this->request->getFile('store_logo');
        if ($logoFile && $logoFile->isValid() && ! $logoFile->hasMoved()) {
            $up = UploadService::uploadImage($logoFile, 'brands', 2048);
            if ($up['status']) {
                $model->setValue('store_logo', $up['path'], 'general');
            }
        }

        $favFile = $this->request->getFile('store_favicon');
        if ($favFile && $favFile->isValid() && ! $favFile->hasMoved()) {
            $up = UploadService::uploadImage($favFile, 'brands', 1024);
            if ($up['status']) {
                $model->setValue('store_favicon', $up['path'], 'general');
            }
        }

        ActivityLogModel::record('admin_settings_updated', 'Pengaturan toko, pajak, dan SEO diperbarui.', 'setting', null);

        return redirect()->to(site_url('admin/settings'))->with('success', 'Pengaturan toko berhasil disimpan.');
    }

    /**
     * Menu 29: Pengaturan Pengiriman & COD
     */
    public function shipping(): string
    {
        return $this->renderAdmin('admin/settings/shipping', [
            'pageTitle'  => 'Pengaturan Pengiriman & Ekspedisi',
            'activeMenu' => 'settings_shipping',
            'settings'   => (new SettingModel())->getAllAssoc(),
        ]);
    }

    public function updateShippingSettings()
    {
        $model = new SettingModel();
        $model->setValue('free_shipping_min', trim((string) $this->request->getPost('free_shipping_min')), 'shipping');
        $model->setValue('base_shipping_java', trim((string) $this->request->getPost('base_shipping_java')), 'shipping');
        $model->setValue('base_shipping_outer', trim((string) $this->request->getPost('base_shipping_outer')), 'shipping');
        $model->setValue('cod_max_amount', trim((string) $this->request->getPost('cod_max_amount')), 'shipping');
        $model->setValue('cod_enabled', $this->request->getPost('cod_enabled') ? '1' : '0', 'shipping', 'boolean');

        $couriers = (array) $this->request->getPost('couriers');
        if (! empty($couriers)) {
            $model->setValue('active_couriers', implode(',', array_map('trim', $couriers)), 'shipping');
        }

        ActivityLogModel::record('admin_shipping_settings_updated', 'Pengaturan tarif pengiriman & COD diperbarui.', 'setting', null);
        return redirect()->to(site_url('admin/settings/shipping'))->with('success', 'Pengaturan pengiriman & COD berhasil disimpan.');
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

        return redirect()->back()->with('success', 'Banner hero promosi berhasil ditambahkan.');
    }

    public function deleteBanner(int $id)
    {
        (new BannerModel())->delete($id);
        return redirect()->back()->with('success', 'Banner berhasil dihapus.');
    }

    /**
     * Menu 28: Pengaturan Pembayaran (Midtrans Snap + COD)
     */
    public function midtrans(): string
    {
        $service  = new MidtransService();
        $config   = $service->getConfig();
        $settings = (new SettingModel())->getAllAssoc();

        return $this->renderAdmin('admin/settings/midtrans', [
            'pageTitle'          => 'Pengaturan Pembayaran & Midtrans Snap',
            'activeMenu'         => 'midtrans',
            'isProduction'       => $config->isProduction,
            'merchantId'         => $config->merchantId,
            'clientKey'          => $config->clientKey,
            'maskedServerKey'    => mask_secret($config->serverKey),
            'serverKeySet'       => trim($config->serverKey) !== '',
            'midtransConfigured' => $service->isConfigured(),
            'midtransEnabled'    => ($settings['midtrans_enabled'] ?? '1') === '1',
            'channels'           => $settings['midtrans_channels'] ?? 'credit_card,bca_va,bni_va,bri_va,echannel,permata_va,other_va,gopay,shopeepay,qris,dana',
            'webhookUrl'         => site_url('webhook/midtrans'),
        ]);
    }

    public function updateMidtrans()
    {
        $isProduction = $this->request->getPost('midtrans_mode') === 'production' ? 'true' : 'false';
        $merchantId   = trim((string) $this->request->getPost('merchant_id'));
        $clientKey    = trim((string) $this->request->getPost('client_key'));
        $newServerKey = trim((string) $this->request->getPost('server_key'));

        $settingModel = new SettingModel();
        $settingModel->setValue('midtrans_enabled', $this->request->getPost('midtrans_enabled') ? '1' : '0', 'midtrans', 'boolean');

        $selectedChannels = $this->request->getPost('channels');
        if (is_array($selectedChannels)) {
            $settingModel->setValue('midtrans_channels', implode(',', array_map('trim', $selectedChannels)), 'midtrans');
        }

        $envUpdates = [
            'midtrans.isProduction' => $isProduction,
            'midtrans.merchantId'   => "'{$merchantId}'",
            'midtrans.clientKey'    => "'{$clientKey}'",
        ];
        if ($newServerKey !== '') {
            $envUpdates['midtrans.serverKey'] = "'{$newServerKey}'";
        }

        $this->updateEnvValues($envUpdates);

        ActivityLogModel::record('admin_midtrans_updated', 'Pengaturan Midtrans diperbarui (Mode: ' . ($isProduction === 'true' ? 'Production' : 'Sandbox') . ')', 'setting', null);

        return redirect()->to(site_url('admin/settings/midtrans'))->with('success', 'Konfigurasi pembayaran Midtrans berhasil diperbarui.');
    }

    protected function updateEnvValues(array $pairs): void
    {
        $envPath = ROOTPATH . '.env';
        if (! is_file($envPath) || ! is_writable($envPath)) {
            return;
        }
        $content = (string) file_get_contents($envPath);
        foreach ($pairs as $key => $val) {
            $safeVal = str_replace(["\r", "\n"], '', $val);
            $pattern = '/^' . preg_quote($key, '/') . '\s*=.*$/m';
            if (preg_match($pattern, $content)) {
                $content = (string) preg_replace($pattern, $key . ' = ' . $safeVal, $content);
            } else {
                $content .= "\n{$key} = {$safeVal}";
            }
        }
        file_put_contents($envPath, $content);
    }
}
