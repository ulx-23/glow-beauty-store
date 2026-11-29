<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<form action="<?= site_url('admin/settings/update') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Identitas &amp; Branding Toko</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Toko</label>
                        <input type="text" name="store_name" value="<?= esc($settings['store_name'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tagline Utama</label>
                        <input type="text" name="store_tagline" value="<?= esc($settings['store_tagline'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upload Logo Toko (Opsional)</label>
                        <input type="file" name="store_logo" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Upload Favicon (Opsional)</label>
                        <input type="file" name="store_favicon" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Announcement Bar (Teks Promo Atas)</label>
                        <input type="text" name="announcement_bar" value="<?= esc($settings['announcement_bar'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi Toko</label>
                        <textarea name="store_description" rows="2" class="form-control form-control-sm"><?= esc($settings['store_description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email Layanan Pelanggan</label>
                        <input type="email" name="store_email" value="<?= esc($settings['store_email'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor WhatsApp CS</label>
                        <input type="text" name="store_phone" value="<?= esc($settings['store_phone'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Toko / Gudang</label>
                        <input type="text" name="store_address" value="<?= esc($settings['store_address'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Instagram URL</label>
                        <input type="text" name="instagram_url" value="<?= esc($settings['instagram_url'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">TikTok URL</label>
                        <input type="text" name="tiktok_url" value="<?= esc($settings['tiktok_url'] ?? '') ?>" class="form-control form-control-sm">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <!-- SEO Settings -->
            <div class="admin-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Pengaturan SEO Storefront</h6>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">SEO Meta Title</label>
                    <input type="text" name="seo_meta_title" value="<?= esc($settings['seo_meta_title'] ?? '') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">SEO Meta Description</label>
                    <textarea name="seo_meta_description" rows="2" class="form-control form-control-sm"><?= esc($settings['seo_meta_description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="form-label small fw-semibold mb-1">SEO Keywords</label>
                    <input type="text" name="seo_meta_keywords" value="<?= esc($settings['seo_meta_keywords'] ?? '') ?>" class="form-control form-control-sm">
                </div>
            </div>

            <!-- Tax & Notifications -->
            <div class="admin-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Pengaturan Pajak &amp; Notifikasi</h6>
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-7">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tax_enabled" value="1" id="chkTax" <?= ($settings['tax_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="chkTax">Aktifkan Pajak PPN</label>
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="input-group input-group-sm">
                            <input type="number" name="tax_rate" value="<?= esc($settings['tax_rate'] ?? '11') ?>" class="form-control">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                </div>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="notif_new_order" value="1" id="chkNotifOrd" <?= ($settings['notif_new_order'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chkNotifOrd">Aktifkan notifikasi pesanan &amp; pembayaran baru</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="notif_low_stock" value="1" id="chkNotifStk" <?= ($settings['notif_low_stock'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chkNotifStk">Aktifkan peringatan stok minimum otomatis</label>
                </div>

                <button type="submit" class="btn btn-adm-primary w-100 py-2">Simpan Seluruh Pengaturan Toko</button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>
