<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$activeCouriers = array_map('trim', explode(',', $settings['active_couriers'] ?? 'JNE,SiCepat,J&T Express,AnterAja'));
?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Tarif Ongkos Kirim, Ekspedisi &amp; Batas COD</h6>
            <form action="<?= site_url('admin/settings/shipping/update') ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Minimal Gratis Ongkir REG (Rp)</label>
                        <input type="number" name="free_shipping_min" value="<?= esc($settings['free_shipping_min'] ?? '300000') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tarif Dasar Pulau Jawa / kg (Rp)</label>
                        <input type="number" name="base_shipping_java" value="<?= esc($settings['base_shipping_java'] ?? '15000') ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tarif Dasar Luar Jawa / kg (Rp)</label>
                        <input type="number" name="base_shipping_outer" value="<?= esc($settings['base_shipping_outer'] ?? '28000') ?>" class="form-control form-control-sm">
                    </div>
                </div>

                <label class="form-label small fw-semibold mb-2">Mitra Ekspedisi Pengiriman Aktif</label>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <?php foreach (['JNE', 'SiCepat', 'J&T Express', 'AnterAja'] as $cr): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="couriers[]" value="<?= esc($cr) ?>" id="cr_<?= md5($cr) ?>" <?= in_array($cr, $activeCouriers, true) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="cr_<?= md5($cr) ?>"><?= esc($cr) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="border-top pt-3 mb-4">
                    <h6 class="fw-bold small mb-2">Aturan Cash on Delivery (COD)</h6>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="cod_enabled" value="1" id="chkCodShip" <?= ($settings['cod_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="chkCodShip">Izinkan Pembayaran COD di Checkout</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Maksimal Nilai Pesanan COD (Rp)</label>
                            <input type="number" name="cod_max_amount" value="<?= esc($settings['cod_max_amount'] ?? '2000000') ?>" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-adm-primary px-4 py-2">Simpan Pengaturan Pengiriman</button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
