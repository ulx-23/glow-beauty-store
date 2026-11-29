<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Complete Beauty Directory</span>
            <h1 class="section-title">Kategori Kosmetik &amp; Skincare</h1>
            <p class="text-muted mx-auto" style="max-width: 580px;">Temukan rangkaian perawatan wajah, tubuh, makeup, dan wewangian sesuai kebutuhan kulit Anda.</p>
        </div>

        <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-4 mb-5">
            <?php foreach ($categories as $cat): ?>
            <div class="col">
                <a href="<?= site_url('products?category=' . esc($cat['slug'])) ?>" class="glow-cat-card p-4">
                    <div class="glow-cat-thumb" style="width: 84px; height: 84px;">
                        <img src="<?= product_image_url($cat['image']) ?>" alt="<?= esc($cat['name']) ?>">
                    </div>
                    <h5 class="fw-bold text-dark mb-1 fs-6"><?= esc($cat['name']) ?></h5>
                    <p class="small text-muted mb-2"><?= esc(character_limiter($cat['description'] ?? '', 65)) ?></p>
                    <span class="badge rounded-pill bg-soft-pink text-rose"><?= (int) $cat['product_count'] ?> Produk</span>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mb-4 pt-3">
            <span class="section-eyebrow">Official Brands</span>
            <h2 class="section-title">Jelajahi Berdasarkan Brand</h2>
        </div>
        <div class="row g-3 row-cols-2 row-cols-md-4">
            <?php foreach ($brands as $b): ?>
            <div class="col">
                <a href="<?= site_url('products?brand=' . esc($b['slug'])) ?>" class="glow-card p-4 d-block text-center h-100">
                    <div class="font-serif-luxury fs-5 fw-bold text-rose mb-1"><?= esc($b['name']) ?></div>
                    <div class="small text-muted"><?= esc($b['tagline']) ?></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
