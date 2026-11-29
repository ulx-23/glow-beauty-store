<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Breadcrumb & Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb small mb-1">
                        <li class="breadcrumb-item"><a href="<?= site_url('/') ?>">Beranda</a></li>
                        <li class="breadcrumb-item active">Katalog Produk</li>
                    </ol>
                </nav>
                <h1 class="font-serif-luxury h2 fw-bold mb-0">Katalog Kosmetik &amp; Skincare</h1>
            </div>

            <button class="btn btn-glow-outline d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterOffcanvas">
                <i class="bi bi-sliders me-1"></i>Filter &amp; Urutkan
            </button>
        </div>

        <div class="row g-4">
            <!-- Sidebar Filter (Desktop + Offcanvas on Mobile) -->
            <div class="col-lg-3">
                <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filterOffcanvas">
                    <div class="offcanvas-header border-bottom">
                        <h5 class="offcanvas-title fw-bold">Filter Produk</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterOffcanvas"></button>
                    </div>
                    <div class="offcanvas-body p-lg-0">
                        <form action="<?= site_url('products') ?>" method="get" class="glow-card p-3.5 p-4 w-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0"><i class="bi bi-funnel text-rose me-1"></i>Filter Pencarian</h6>
                                <a href="<?= site_url('products') ?>" class="small text-muted">Reset</a>
                            </div>

                            <!-- Keyword -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Produk</label>
                                <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="Contoh: Serum, Lipstick...">
                            </div>

                            <!-- Kategori -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kategori</label>
                                <select name="category" class="form-select form-select-sm">
                                    <option value="">Semua Kategori</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= esc($c['slug']) ?>" <?= $filters['category'] === $c['slug'] || $filters['category'] === (string) $c['id'] ? 'selected' : '' ?>>
                                            <?= esc($c['name']) ?> (<?= (int) $c['product_count'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Brand -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Brand</label>
                                <select name="brand" class="form-select form-select-sm">
                                    <option value="">Semua Brand</option>
                                    <?php foreach ($brands as $b): ?>
                                        <option value="<?= esc($b['slug']) ?>" <?= $filters['brand'] === $b['slug'] || $filters['brand'] === (string) $b['id'] ? 'selected' : '' ?>>
                                            <?= esc($b['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Jenis Kulit -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jenis Kulit</label>
                                <select name="skin_type" class="form-select form-select-sm">
                                    <option value="">Semua Jenis Kulit</option>
                                    <?php foreach ($skinTypes as $st): ?>
                                        <option value="<?= esc($st) ?>" <?= $filters['skin_type'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Rentang Harga -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Rentang Harga (Rp)</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="min_price" value="<?= esc($filters['min_price']) ?>" class="form-control form-control-sm" placeholder="Min" min="0">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="max_price" value="<?= esc($filters['max_price']) ?>" class="form-control form-control-sm" placeholder="Maks" min="0">
                                    </div>
                                </div>
                            </div>

                            <!-- Rating Minimal -->
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Rating Minimal</label>
                                <select name="rating" class="form-select form-select-sm">
                                    <option value="">Semua Rating</option>
                                    <option value="4.5" <?= $filters['rating'] === '4.5' ? 'selected' : '' ?>>&#9733; 4.5 ke atas</option>
                                    <option value="4" <?= $filters['rating'] === '4' ? 'selected' : '' ?>>&#9733; 4.0 ke atas</option>
                                    <option value="3" <?= $filters['rating'] === '3' ? 'selected' : '' ?>>&#9733; 3.0 ke atas</option>
                                </select>
                            </div>

                            <!-- Promo Checkbox -->
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="promo" value="1" id="chkPromoOnly" <?= ! empty($filters['promo']) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="chkPromoOnly">Hanya Produk Diskon</label>
                            </div>

                            <input type="hidden" name="sort" value="<?= esc($filters['sort']) ?>">
                            <button type="submit" class="btn btn-glow w-100 btn-sm py-2">Terapkan Filter</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Product Grid & Sorting Bar -->
            <div class="col-lg-9">
                <div class="glow-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="small text-muted">
                        Menampilkan <strong><?= count($products) ?></strong> produk pilihan
                        <?php if (! empty($filters['q'])): ?>
                            untuk pencarian <strong>"<?= esc($filters['q']) ?>"</strong>
                        <?php endif; ?>
                    </div>

                    <form action="<?= site_url('products') ?>" method="get" class="d-flex align-items-center gap-2">
                        <?php foreach ($filters as $fk => $fv): ?>
                            <?php if ($fk !== 'sort' && $fv !== ''): ?>
                                <input type="hidden" name="<?= esc($fk) ?>" value="<?= esc($fv) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <label class="small text-muted text-nowrap mb-0">Urutkan:</label>
                        <select name="sort" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Produk Terbaru</option>
                            <option value="bestseller" <?= $filters['sort'] === 'bestseller' ? 'selected' : '' ?>>Produk Terlaris</option>
                            <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
                            <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
                            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                        </select>
                    </form>
                </div>

                <?php if (empty($products)): ?>
                    <div class="glow-card p-5 text-center">
                        <i class="bi bi-search-heart display-4 text-rose opacity-50"></i>
                        <h5 class="fw-bold mt-3">Produk Tidak Ditemukan</h5>
                        <p class="text-muted small mb-3">Coba ubah kata kunci atau reset filter pencarian Anda untuk menemukan koleksi lainnya.</p>
                        <a href="<?= site_url('products') ?>" class="btn btn-glow btn-sm">Lihat Semua Produk</a>
                    </div>
                <?php else: ?>
                    <div class="row g-3 g-md-4 row-cols-2 row-cols-md-3">
                        <?php foreach ($products as $p): ?>
                            <div class="col"><?= view('partials/product_card', ['p' => $p]) ?></div>
                        <?php endforeach; ?>
                    </div>

                    <?= $pager->links('default', 'glow_pager') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
