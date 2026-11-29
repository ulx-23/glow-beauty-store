<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="base-url" content="<?= rtrim(site_url(), '/') ?>">
    <title><?= esc($pageTitle ?? 'GLOW BEAUTY STORE — Luxury Cosmetics & Skincare') ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('glow_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {}
        })();
    </script>

    <!-- Google Fonts: Plus Jakarta Sans & Playfair Display -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Glow Beauty Custom Theme -->
    <link href="<?= base_url('assets/css/glow-theme.css?v=2.1') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body>

<?php if (! empty($announcement)): ?>
<div class="glow-topbar text-center">
    <div class="container px-3">
        <i class="bi bi-stars text-warning me-1"></i>
        <span><?= esc($announcement) ?></span>
    </div>
</div>
<?php endif; ?>

<!-- Main Header Navigation -->
<header class="glow-navbar sticky-top">
    <div class="container">
        <nav class="navbar navbar-expand-lg p-0">
            <!-- Brand Logo -->
            <a class="navbar-brand glow-brand me-lg-4" href="<?= site_url('/') ?>">
                <span class="glow-brand-mark">G</span>
                <span>
                    <span class="glow-brand-text"><?= esc($storeName ?? 'GLOW BEAUTY') ?></span>
                    <span class="glow-brand-sub">Luxury Cosmetics &amp; Skincare</span>
                </span>
            </a>

            <!-- Mobile Theme, Cart & Toggle -->
            <div class="d-flex align-items-center gap-2 d-lg-none">
                <button type="button" class="glow-icon-btn js-theme-toggle" title="Ganti Mode Gelap / Terang" aria-label="Ganti Mode Gelap / Terang">
                    <i class="bi bi-moon-stars fs-6"></i>
                </button>
                <a href="<?= site_url('cart') ?>" class="glow-icon-btn" aria-label="Keranjang Belanja">
                    <i class="bi bi-bag-heart fs-5"></i>
                    <span class="glow-badge-count js-cart-count <?= empty($cartCount) ? 'd-none' : '' ?>"><?= (int) ($cartCount ?? 0) ?></span>
                </a>
                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbarCollapse" aria-label="Toggle Menu">
                    <i class="bi bi-list fs-2 text-rose"></i>
                </button>
            </div>

            <div class="collapse navbar-collapse mt-3 mt-lg-0" id="mainNavbarCollapse">
                <!-- Primary Navigation Links -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link glow-nav-link <?= uri_string() === '' ? 'active' : '' ?>" href="<?= site_url('/') ?>">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link glow-nav-link <?= str_starts_with(uri_string(), 'products') || str_starts_with(uri_string(), 'product/') ? 'active' : '' ?>" href="<?= site_url('products') ?>">Produk</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link glow-nav-link dropdown-toggle <?= uri_string() === 'categories' ? 'active' : '' ?>" href="<?= site_url('categories') ?>" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Kategori
                        </a>
                        <ul class="dropdown-menu border-0 shadow-lg rounded-4 p-2 mt-2" style="min-width: 240px;">
                            <li>
                                <a class="dropdown-item rounded-3 py-2 fw-semibold text-rose" href="<?= site_url('categories') ?>">
                                    <i class="bi bi-grid me-2"></i>Semua Kategori Kosmetik
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <?php foreach (array_slice($navCategories ?? [], 0, 10) as $navCat): ?>
                                <li>
                                    <a class="dropdown-item rounded-3 py-1.5 small" href="<?= site_url('products?category=' . esc($navCat['slug'])) ?>">
                                        <i class="bi <?= esc($navCat['icon'] ?: 'bi-stars') ?> text-gold me-2"></i><?= esc($navCat['name']) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link glow-nav-link <?= uri_string() === 'promo' ? 'active' : '' ?>" href="<?= site_url('promo') ?>">
                            Promo <span class="badge rounded-pill bg-soft-pink text-rose ms-1">Hot</span>
                        </a>
                    </li>
                </ul>

                <!-- Search Form -->
                <form action="<?= site_url('products') ?>" method="get" class="glow-search-wrap me-lg-3 my-2 my-lg-0">
                    <i class="bi bi-search glow-search-icon"></i>
                    <input type="search" name="q" id="navbarSearchInput" value="<?= esc(service('request')->getGet('q') ?? '') ?>" class="form-control glow-search-input" placeholder="Cari serum, lipstick, brand..." autocomplete="off">
                    <div id="navbarSearchDropdown" class="glow-search-dropdown"></div>
                </form>

                <!-- Right Action Icons & Auth -->
                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <button type="button" class="glow-icon-btn d-none d-lg-inline-flex js-theme-toggle" title="Ganti Mode Gelap / Terang" aria-label="Ganti Mode Gelap / Terang">
                        <i class="bi bi-moon-stars fs-5"></i>
                    </button>

                    <a href="<?= site_url('cart') ?>" class="glow-icon-btn d-none d-lg-inline-flex" title="Keranjang Belanja">
                        <i class="bi bi-bag-heart fs-5"></i>
                        <span class="glow-badge-count js-cart-count <?= empty($cartCount) ? 'd-none' : '' ?>"><?= (int) ($cartCount ?? 0) ?></span>
                    </a>

                    <?php if (! empty($authUser)): ?>
                        <a href="<?= site_url('account/notifications') ?>" class="glow-icon-btn" title="Notifikasi">
                            <i class="bi bi-bell fs-5"></i>
                            <?php if (! empty($unreadNotif)): ?>
                                <span class="glow-badge-count"><?= (int) $unreadNotif ?></span>
                            <?php endif; ?>
                        </a>

                        <div class="dropdown">
                            <button class="btn btn-sm rounded-pill border px-3 py-2 bg-white d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle text-rose fs-6"></i>
                                <span class="fw-semibold small text-truncate" style="max-width: 110px;"><?= esc($authUser['name']) ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-2 mt-2">
                                <?php if (\App\Libraries\RbacService::isStaffRole($authUser['role_slug'] ?? null)): ?>
                                    <li><a class="dropdown-item rounded-3 py-2 fw-semibold text-rose" href="<?= site_url('admin/dashboard') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/profile') ?>"><i class="bi bi-person me-2 text-muted"></i>Profil Saya</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/orders') ?>"><i class="bi bi-receipt me-2 text-muted"></i>Riwayat Pesanan</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="<?= site_url('account/addresses') ?>"><i class="bi bi-geo-alt me-2 text-muted"></i>Buku Alamat</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="dropdown-item rounded-3 py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= site_url('login') ?>" class="btn btn-glow-outline btn-sm px-3 py-2">Login</a>
                        <a href="<?= site_url('register') ?>" class="btn btn-glow btn-sm px-3 py-2">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </div>
</header>

<!-- Flash Alerts -->
<?php if (session()->getFlashdata('success') || session()->getFlashdata('error') || session()->getFlashdata('warning') || session()->getFlashdata('errors')): ?>
<div class="container mt-3">
    <?php if ($msg = session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= esc($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($msg = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($msg = session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i><?= esc($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($errs = session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i>Mohon periksa kembali isian formulir:</div>
            <ul class="mb-0 small">
                <?php foreach ((array) $errs as $er): ?>
                    <li><?= esc($er) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Page Main Content -->
<main>
    <?= $this->renderSection('content') ?>
</main>

<!-- Luxury Footer -->
<footer class="glow-footer">
    <div class="container pb-4">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="glow-brand-mark">G</span>
                    <span class="font-serif-luxury fs-4 text-white fw-bold"><?= esc($storeName ?? 'GLOW BEAUTY STORE') ?></span>
                </div>
                <p class="small mb-3" style="max-width: 360px;">
                    <?= esc(glow_setting('store_description', 'Destinasi belanja kosmetik & skincare terpercaya dengan kurasi produk original berizin BPOM untuk kulit sehat dan bercahaya.')) ?>
                </p>
                <div class="d-flex gap-2">
                    <a href="<?= esc(glow_setting('instagram_url', '#')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;"><i class="bi bi-instagram"></i></a>
                    <a href="<?= esc(glow_setting('tiktok_url', '#')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;"><i class="bi bi-tiktok"></i></a>
                    <a href="https://wa.me/6281234567890" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-bold mb-3">Belanja</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="<?= site_url('products') ?>">Semua Produk</a></li>
                    <li><a href="<?= site_url('products?category=skincare') ?>">Skincare</a></li>
                    <li><a href="<?= site_url('products?category=serum') ?>">Serum Wajah</a></li>
                    <li><a href="<?= site_url('products?category=makeup') ?>">Makeup</a></li>
                    <li><a href="<?= site_url('promo') ?>">Promo Spesial</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-bold mb-3">Pelanggan</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="<?= site_url('account/profile') ?>">Akun Saya</a></li>
                    <li><a href="<?= site_url('account/orders') ?>">Lacak Pesanan</a></li>
                    <li><a href="<?= site_url('cart') ?>">Keranjang Belanja</a></li>
                    <li><a href="<?= site_url('account/addresses') ?>">Buku Alamat</a></li>
                </ul>
            </div>

            <div class="col-lg-4">
                <h6 class="text-white fw-bold mb-3">Layanan Pelanggan &amp; Keamanan</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-3">
                    <li><i class="bi bi-geo-alt text-warning me-2"></i><?= esc(glow_setting('store_address', 'Jakarta Selatan')) ?></li>
                    <li><i class="bi bi-telephone text-warning me-2"></i><?= esc(glow_setting('store_phone', '+62 812-3456-7890')) ?></li>
                    <li><i class="bi bi-envelope text-warning me-2"></i><?= esc(glow_setting('store_email', 'care@glowbeautystore.id')) ?></li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark px-2.5 py-1.5"><i class="bi bi-shield-check text-success me-1"></i>100% BPOM Original</span>
                    <span class="badge bg-light text-dark px-2.5 py-1.5"><i class="bi bi-credit-card text-primary me-1"></i>Midtrans Snap</span>
                    <span class="badge bg-light text-dark px-2.5 py-1.5"><i class="bi bi-cash-coin text-warning me-1"></i>COD Tersedia</span>
                </div>
            </div>
        </div>

        <hr class="border-secondary my-4 opacity-25">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small opacity-75 gap-2">
            <div>&copy; <?= date('Y') ?> <?= esc($storeName ?? 'GLOW BEAUTY STORE') ?>. Seluruh hak cipta dilindungi.</div>
            <div>Crafted with CodeIgniter 4 &amp; Midtrans Secure Payment</div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/glow-app.js?v=2.1') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
