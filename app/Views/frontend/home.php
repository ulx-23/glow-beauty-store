<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>

<!-- 1. HERO PROMOTIONAL SLIDER -->
<section class="pt-4 pb-5">
    <div class="container">
        <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5500">
            <div class="carousel-indicators mb-3">
                <?php foreach ($banners as $idx => $bn): ?>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $idx ?>" class="<?= $idx === 0 ? 'active' : '' ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($banners as $idx => $bn): ?>
                <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                    <div class="glow-hero-slide" style="background-image: url('<?= product_image_url($bn['image_path']) ?>');">
                        <div class="glow-hero-overlay"></div>
                        <div class="glow-hero-content">
                            <?php if (! empty($bn['badge_text'])): ?>
                                <span class="glow-eyebrow mb-3"><i class="bi bi-stars"></i> <?= esc($bn['badge_text']) ?></span>
                            <?php endif; ?>
                            <h1 class="display-5 fw-bold mb-3" style="color: var(--glow-deep-plum);">
                                <?= esc($bn['title']) ?>
                            </h1>
                            <p class="lead fs-6 text-muted mb-4">
                                <?= esc($bn['subtitle']) ?>
                            </p>
                            <div class="d-flex flex-wrap gap-3">
                                <a href="<?= site_url(ltrim($bn['cta_primary_url'] ?? 'products', '/')) ?>" class="btn btn-glow px-4 py-2.5">
                                    <?= esc($bn['cta_primary_text'] ?: 'Belanja Sekarang') ?> <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                                <?php if (! empty($bn['cta_secondary_text'])): ?>
                                    <a href="<?= site_url(ltrim($bn['cta_secondary_url'] ?? 'categories', '/')) ?>" class="btn btn-glow-outline px-4 py-2.5 glow-hero-btn-sec">
                                        <?= esc($bn['cta_secondary_text']) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Value Proposition Bar -->
        <div class="row g-3 mt-3">
            <div class="col-6 col-lg-3">
                <div class="glow-card p-3 d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle bg-soft-pink text-rose d-flex align-items-center justify-content-center flex-shrink-0" style="width:46px;height:46px;"><i class="bi bi-patch-check-fill fs-5"></i></div>
                    <div>
                        <div class="fw-bold small">100% Original &amp; BPOM</div>
                        <div class="text-muted" style="font-size:0.78rem;">Jaminan keaslian resmi</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="glow-card p-3 d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle bg-soft-pink text-rose d-flex align-items-center justify-content-center flex-shrink-0" style="width:46px;height:46px;"><i class="bi bi-truck fs-5"></i></div>
                    <div>
                        <div class="fw-bold small">Pengiriman Aman</div>
                        <div class="text-muted" style="font-size:0.78rem;">Bubble wrap tebal gratis</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="glow-card p-3 d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle bg-soft-pink text-rose d-flex align-items-center justify-content-center flex-shrink-0" style="width:46px;height:46px;"><i class="bi bi-shield-lock-fill fs-5"></i></div>
                    <div>
                        <div class="fw-bold small">Midtrans &amp; COD</div>
                        <div class="text-muted" style="font-size:0.78rem;">QRIS, VA, E-Wallet &amp; Bayar di Tempat</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="glow-card p-3 d-flex align-items-center gap-3 h-100">
                    <div class="rounded-circle bg-soft-pink text-rose d-flex align-items-center justify-content-center flex-shrink-0" style="width:46px;height:46px;"><i class="bi bi-heart-pulse-fill fs-5"></i></div>
                    <div>
                        <div class="fw-bold small">Dermatology Curated</div>
                        <div class="text-muted" style="font-size:0.78rem;">Aman untuk kulit tropis</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. KATEGORI PRODUK UNGGULAN -->
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <span class="section-eyebrow">Curated Rituals</span>
                <h2 class="section-title mb-0">Kategori Unggulan</h2>
            </div>
            <a href="<?= site_url('categories') ?>" class="fw-semibold small">Lihat Semua Kategori <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-3 row-cols-2 row-cols-sm-4 row-cols-lg-8">
            <?php foreach ($featuredCategories as $cat): ?>
            <div class="col">
                <a href="<?= site_url('products?category=' . esc($cat['slug'])) ?>" class="glow-cat-card">
                    <div class="glow-cat-thumb">
                        <img src="<?= product_image_url($cat['image']) ?>" alt="<?= esc($cat['name']) ?>" loading="lazy">
                    </div>
                    <div class="fw-semibold small text-dark"><?= esc($cat['name']) ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. PRODUK TERLARIS -->
<section class="py-5 bg-white border-top border-bottom" style="border-color: var(--glow-border) !important;">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <span class="section-eyebrow">Most Loved</span>
                <h2 class="section-title mb-0">Produk Terlaris Minggu Ini</h2>
            </div>
            <a href="<?= site_url('products?sort=bestseller') ?>" class="btn btn-glow-outline btn-sm">Lihat Semua</a>
        </div>

        <div class="row g-3 g-md-4 row-cols-2 row-cols-md-3 row-cols-lg-4">
            <?php foreach ($bestSellers as $p): ?>
                <div class="col"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. PROMO DAN DISKON SPESIAL + VOUCHER -->
<section class="py-5">
    <div class="container">
        <div class="p-4 p-lg-5 rounded-5 position-relative overflow-hidden shadow-sm glow-promo-surface">
            <div class="row align-items-center g-4 mb-4">
                <div class="col-lg-7">
                    <span class="glow-eyebrow mb-2"><i class="bi bi-gift-fill me-1"></i>Beauty Privilege Offer</span>
                    <h2 class="section-title mb-2">Promo &amp; Voucher Eksklusif</h2>
                    <p class="text-muted mb-0">Klaim kode voucher di bawah ini pada halaman Keranjang atau Checkout dan nikmati penghematan instan.</p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <a href="<?= site_url('promo') ?>" class="btn btn-glow">Lihat Semua Promo <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>

            <?php if (! empty($activeVouchers)): ?>
            <div class="row g-3 mb-4">
                <?php foreach (array_slice($activeVouchers, 0, 3) as $vc): ?>
                <div class="col-md-4">
                    <div class="glow-voucher-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge rounded-pill bg-rose text-white px-3 py-1" style="background: var(--glow-dark-rose);"><?= esc($vc['code']) ?></span>
                                <span class="small text-muted">Min. <?= format_rupiah($vc['min_purchase']) ?></span>
                            </div>
                            <h6 class="fw-bold mb-1"><?= esc($vc['name']) ?></h6>
                            <p class="small text-muted mb-3"><?= esc($vc['description']) ?></p>
                        </div>
                        <button type="button" class="btn btn-sm btn-glow-outline w-100 js-copy-code" data-code="<?= esc($vc['code']) ?>">
                            <i class="bi bi-clipboard-check me-1"></i>Salin Kode Voucher
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="row g-3 g-md-4 row-cols-2 row-cols-lg-4">
                <?php foreach ($promoProducts as $p): ?>
                    <div class="col"><?= view('partials/product_card', ['p' => $p]) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- 5. PRODUK TERBARU & REKOMENDASI -->
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
            <div>
                <span class="section-eyebrow">Fresh From Lab</span>
                <h2 class="section-title mb-0">Koleksi Terbaru</h2>
            </div>
            <a href="<?= site_url('products?sort=newest') ?>" class="fw-semibold small">Jelajahi Katalog <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="row g-3 g-md-4 row-cols-2 row-cols-md-3 row-cols-lg-4 mb-5">
            <?php foreach ($latestProducts as $p): ?>
                <div class="col"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach; ?>
        </div>

        <!-- Produk Rekomendasi Editor -->
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pt-3">
            <div>
                <span class="section-eyebrow">Beauty Director's Pick</span>
                <h2 class="section-title mb-0">Rekomendasi Spesial Untukmu</h2>
            </div>
        </div>
        <div class="row g-3 g-md-4 row-cols-2 row-cols-lg-4">
            <?php foreach ($recommendedProducts as $p): ?>
                <div class="col"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. BANNER BRAND KOSMETIK -->
<section class="py-5 bg-white border-top border-bottom" style="border-color: var(--glow-border) !important;">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">Official Partner Brands</span>
            <h2 class="section-title">Brand Kosmetik &amp; Skincare Pilihan</h2>
        </div>
        <div class="row g-3 row-cols-2 row-cols-md-4">
            <?php foreach ($brands as $br): ?>
            <div class="col">
                <a href="<?= site_url('products?brand=' . esc($br['slug'])) ?>" class="glow-card p-3 p-md-4 d-block text-center h-100">
                    <div class="font-serif-luxury fs-5 fw-bold text-rose mb-1"><?= esc($br['name']) ?></div>
                    <div class="small text-muted"><?= esc($br['tagline'] ?: 'Luxury Beauty') ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 7. TESTIMONI PELANGGAN -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">Real Glow Stories</span>
            <h2 class="section-title">Testimoni Pelanggan Terverifikasi</h2>
        </div>

        <div class="row g-4">
            <?php foreach (array_slice($testimonials, 0, 3) as $rv): ?>
            <div class="col-md-4">
                <div class="glow-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="mb-2"><?= render_stars((float) $rv['rating']) ?></div>
                        <p class="small text-dark fst-italic mb-3">"<?= esc($rv['comment']) ?>"</p>
                    </div>
                    <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                        <div>
                            <div class="fw-bold small"><?= esc($rv['customer_name'] ?? 'Pelanggan Glow') ?></div>
                            <a href="<?= site_url('product/' . esc($rv['product_slug'] ?? '')) ?>" class="small text-rose"><?= esc($rv['product_name'] ?? '') ?></a>
                        </div>
                        <span class="badge bg-success-subtle text-success rounded-pill small"><i class="bi bi-check2-circle me-1"></i>Verified</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 8. NEWSLETTER -->
<section class="py-5">
    <div class="container">
        <div class="p-4 p-lg-5 rounded-5 text-center mx-auto shadow-sm" style="max-width: 860px; background: linear-gradient(135deg, #3B1F2B 0%, #6D2E4A 100%); color: #fff;">
            <span class="badge rounded-pill px-3 py-1.5 mb-3" style="background: rgba(248,220,229,0.2); color: #F8DCE5;">GLOW BEAUTY INSIDER</span>
            <h2 class="font-serif-luxury mb-2">Dapatkan Voucher Diskon &amp; Tips Skincare Mingguan</h2>
            <p class="small opacity-75 mb-4 mx-auto" style="max-width: 540px;">
                Daftar ke newsletter kami untuk mendapatkan info peluncuran produk eksklusif, panduan jenis kulit, dan promo member lebih awal.
            </p>
            <form action="<?= site_url('newsletter/subscribe') ?>" method="post" class="row g-2 justify-content-center mx-auto" style="max-width: 520px;">
                <?= csrf_field() ?>
                <div class="col-sm-8">
                    <input type="email" name="email" required class="form-control rounded-pill px-4 py-2.5 border-0" placeholder="Masukkan alamat email Anda...">
                </div>
                <div class="col-sm-4">
                    <button type="submit" class="btn btn-gold w-100 py-2.5">Berlangganan</button>
                </div>
            </form>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
