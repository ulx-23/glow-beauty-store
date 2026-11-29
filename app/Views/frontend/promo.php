<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="p-4 p-lg-5 rounded-5 mb-5 text-center glow-promo-surface">
            <span class="glow-eyebrow mb-2"><i class="bi bi-stars me-1"></i>Glow Beauty Deals</span>
            <h1 class="section-title mb-2">Promo, Voucher &amp; Diskon Spesial</h1>
            <p class="text-muted mb-0 mx-auto" style="max-width: 600px;">Salin kode voucher atau kupon di bawah dan masukkan saat checkout untuk menikmati harga spesial.</p>
        </div>

        <?php if (! empty($vouchers) || ! empty($coupons)): ?>
        <div class="mb-5">
            <h4 class="font-serif-luxury fw-bold mb-3">Voucher &amp; Kupon Aktif</h4>
            <div class="row g-3">
                <?php foreach ($vouchers as $vc): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="glow-voucher-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge rounded-pill px-3 py-1 text-white" style="background: var(--glow-dark-rose);"><?= esc($vc['code']) ?></span>
                                <span class="small text-muted">s/d <?= date('d M Y', strtotime($vc['end_date'])) ?></span>
                            </div>
                            <h6 class="fw-bold mb-1"><?= esc($vc['name']) ?></h6>
                            <p class="small text-muted mb-2"><?= esc($vc['description']) ?></p>
                            <div class="small text-rose fw-semibold mb-3">Min. belanja <?= format_rupiah($vc['min_purchase']) ?></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-glow w-100 js-copy-code" data-code="<?= esc($vc['code']) ?>">
                            <i class="bi bi-clipboard-check me-1"></i>Salin Kode <?= esc($vc['code']) ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php foreach ($coupons as $cp): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="glow-voucher-card h-100 d-flex flex-column justify-content-between" style="border-color: var(--glow-gold);">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge rounded-pill px-3 py-1 text-white" style="background: var(--glow-gold);"><?= esc($cp['code']) ?></span>
                                <span class="small text-muted">Kupon Spesial</span>
                            </div>
                            <h6 class="fw-bold mb-1"><?= esc($cp['title']) ?></h6>
                            <p class="small text-muted mb-2"><?= esc($cp['description']) ?></p>
                            <div class="small text-gold fw-semibold mb-3">Min. belanja <?= format_rupiah($cp['min_purchase']) ?></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-gold w-100 js-copy-code" data-code="<?= esc($cp['code']) ?>">
                            <i class="bi bi-clipboard-check me-1"></i>Salin Kupon <?= esc($cp['code']) ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="font-serif-luxury fw-bold mb-0">Produk Sedang Diskon</h4>
                <a href="<?= site_url('products?promo=1') ?>" class="small fw-semibold">Lihat Semua di Katalog <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row g-3 g-md-4 row-cols-2 row-cols-md-3 row-cols-lg-4">
                <?php foreach ($promoProducts as $p): ?>
                    <div class="col"><?= view('partials/product_card', ['p' => $p]) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
