<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= esc($pageTitle ?? 'Admin Dashboard') ?> — <?= esc($storeName ?? 'GLOW BEAUTY STORE') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin-theme.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="admin-body">

<div class="admin-wrapper">
    <!-- Sidebar (All 16 Admin Menu Items) -->
    <aside class="admin-sidebar" id="adminSidebar">
        <a href="<?= site_url('admin/dashboard') ?>" class="admin-sidebar-brand">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:38px;height:38px;background:linear-gradient(135deg,#D982A3,#A94F73);font-family:'Playfair Display',serif;">G</span>
            <div>
                <div class="fw-bold small" style="letter-spacing:0.06em;">GLOW BEAUTY</div>
                <div style="font-size:0.65rem;color:#C6A15B;letter-spacing:0.14em;">ADMIN CONSOLE</div>
            </div>
        </a>

        <div class="flex-grow-1 overflow-y-auto py-2">
            <div class="admin-nav-section">Utama</div>
            <a href="<?= site_url('admin/dashboard') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>">
                <span><i class="bi bi-speedometer2 me-2"></i>Dashboard</span>
            </a>

            <div class="admin-nav-section">Katalog &amp; Inventori</div>
            <a href="<?= site_url('admin/products') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'products' ? 'active' : '' ?>">
                <span><i class="bi bi-box-seam me-2"></i>Data Produk</span>
            </a>
            <a href="<?= site_url('admin/categories') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'categories' ? 'active' : '' ?>">
                <span><i class="bi bi-tags me-2"></i>Kategori Produk</span>
            </a>
            <a href="<?= site_url('admin/brands') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'brands' ? 'active' : '' ?>">
                <span><i class="bi bi-award me-2"></i>Brand Kosmetik</span>
            </a>
            <a href="<?= site_url('admin/stocks') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'stocks' ? 'active' : '' ?>">
                <span><i class="bi bi-boxes me-2"></i>Stok Produk</span>
                <?php if (($lowStockCount ?? 0) > 0): ?>
                    <span class="badge bg-warning text-dark rounded-pill"><?= (int) $lowStockCount ?></span>
                <?php endif; ?>
            </a>

            <div class="admin-nav-section">Transaksi &amp; Pelanggan</div>
            <a href="<?= site_url('admin/customers') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'customers' ? 'active' : '' ?>">
                <span><i class="bi bi-people me-2"></i>Data Pelanggan</span>
            </a>
            <a href="<?= site_url('admin/orders') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'orders' ? 'active' : '' ?>">
                <span><i class="bi bi-receipt me-2"></i>Pesanan</span>
                <?php if (($pendingOrdersCount ?? 0) > 0): ?>
                    <span class="badge bg-danger rounded-pill"><?= (int) $pendingOrdersCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= site_url('admin/payments') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'payments' ? 'active' : '' ?>">
                <span><i class="bi bi-credit-card me-2"></i>Pembayaran</span>
            </a>
            <a href="<?= site_url('admin/shipping') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'shipping' ? 'active' : '' ?>">
                <span><i class="bi bi-truck me-2"></i>Pengiriman</span>
            </a>

            <div class="admin-nav-section">Pemasaran &amp; Analitik</div>
            <a href="<?= site_url('admin/promos') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'promos' ? 'active' : '' ?>">
                <span><i class="bi bi-ticket-perforated me-2"></i>Promo dan Diskon</span>
            </a>
            <a href="<?= site_url('admin/reviews') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'reviews' ? 'active' : '' ?>">
                <span><i class="bi bi-chat-heart me-2"></i>Ulasan Pelanggan</span>
                <?php if (($pendingReviewCount ?? 0) > 0): ?>
                    <span class="badge bg-info text-dark rounded-pill"><?= (int) $pendingReviewCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= site_url('admin/reports') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'reports' ? 'active' : '' ?>">
                <span><i class="bi bi-bar-chart-line me-2"></i>Laporan Penjualan</span>
            </a>

            <div class="admin-nav-section">Sistem &amp; Konfigurasi</div>
            <a href="<?= site_url('admin/admins') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'admins' ? 'active' : '' ?>">
                <span><i class="bi bi-shield-lock me-2"></i>Manajemen Admin</span>
            </a>
            <a href="<?= site_url('admin/settings') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'settings' ? 'active' : '' ?>">
                <span><i class="bi bi-gear me-2"></i>Pengaturan Website</span>
            </a>
            <a href="<?= site_url('admin/settings/midtrans') ?>" class="admin-nav-link <?= ($activeMenu ?? '') === 'midtrans' ? 'active' : '' ?>">
                <span><i class="bi bi-wallet2 me-2"></i>Pengaturan Midtrans</span>
            </a>

            <form action="<?= site_url('logout') ?>" method="post" class="mt-2 px-3 pb-3">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm w-100 rounded-3 opacity-75">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light btn-sm d-lg-none" id="btnToggleSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 fw-bold mb-0"><?= esc($pageTitle ?? 'Dashboard') ?></h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= site_url('/') ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-shop me-1"></i>Lihat Toko
                </a>
                <div class="d-none d-sm-flex align-items-center gap-2">
                    <div class="text-end">
                        <div class="small fw-bold lh-1"><?= esc($adminUser['name'] ?? 'Admin') ?></div>
                        <span class="text-muted" style="font-size:0.72rem;"><?= esc($adminUser['role_name'] ?? 'Administrator') ?></span>
                    </div>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold" style="width:36px;height:36px;background:#A94F73;">
                        <?= esc(strtoupper(mb_substr($adminUser['name'] ?? 'A', 0, 1))) ?>
                    </span>
                </div>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($msg = session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm small" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= esc($msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($msg = session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm small" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($msg) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($errs = session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm small" role="alert">
                    <ul class="mb-0">
                        <?php foreach ((array) $errs as $er): ?><li><?= esc($er) ?></li><?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('btnToggleSidebar')?.addEventListener('click', () => {
    document.getElementById('adminSidebar')?.classList.toggle('open');
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
