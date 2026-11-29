<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="admin-base-url" content="<?= rtrim(site_url(), '/') ?>">
    <title><?= esc($pageTitle ?? 'Admin Console') ?> — <?= esc($storeName ?? 'GLOW BEAUTY STORE') ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('glow_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/glow-theme.css?v=2.1') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin-theme.css?v=2.1') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<?php
$am = $activeMenu ?? 'dashboard';

$catalogMenus   = ['products', 'categories', 'brands', 'variants', 'stocks', 'stocks_in', 'stocks_out'];
$orderMenus     = ['orders', 'orders_new', 'orders_processing', 'shipping', 'payments', 'orders_cod', 'refunds'];
$customerMenus  = ['customers', 'reviews', 'inquiries'];
$marketingMenus = ['promos', 'vouchers', 'banners', 'newsletters'];
$reportMenus    = ['reports', 'reports_sales', 'reports_products', 'reports_stocks', 'reports_customers'];
$settingMenus   = ['settings', 'midtrans', 'settings_shipping', 'admins', 'roles', 'logs'];

$sectionLabelMap = [
    'dashboard' => 'Overview',
];
foreach ($catalogMenus as $m)   $sectionLabelMap[$m] = 'Katalog & Inventori';
foreach ($orderMenus as $m)     $sectionLabelMap[$m] = 'Transaksi';
foreach ($customerMenus as $m)  $sectionLabelMap[$m] = 'Pelanggan';
foreach ($marketingMenus as $m) $sectionLabelMap[$m] = 'Pemasaran';
foreach ($reportMenus as $m)    $sectionLabelMap[$m] = 'Analitik & Laporan';
foreach ($settingMenus as $m)   $sectionLabelMap[$m] = 'Pengaturan';
$currentSection = $sectionLabelMap[$am] ?? 'Overview';
?>
<body class="admin-body" data-latest-order-id="<?= (int) ($latestOrderId ?? 0) ?>" data-paid-count="<?= (int) ($paidOrdersCount ?? 0) ?>">

<div class="adm-sidebar-backdrop" id="adminSidebarBackdrop"></div>

<div class="admin-wrapper">
    <!-- =================================================================
         LUXURY COLLAPSIBLE SIDEBAR (32 ORGANIZED MENUS)
         ================================================================= -->
    <aside class="admin-sidebar" id="adminSidebar">
        <!-- Brand Header -->
        <a href="<?= site_url('admin/dashboard') ?>" class="admin-sidebar-header">
            <span class="adm-logo-mark">G</span>
            <div class="adm-hide-collapsed min-w-0">
                <div class="adm-brand-title text-truncate">GLOW BEAUTY</div>
                <div class="adm-brand-subtitle">ADMIN CONSOLE</div>
            </div>
        </a>

        <!-- Administrator Profile Strip -->
        <div class="admin-sidebar-profile">
            <?php if (! empty($adminUser['avatar'])): ?>
                <img src="<?= product_image_url($adminUser['avatar']) ?>" alt="Avatar" class="adm-avatar">
            <?php else: ?>
                <span class="adm-avatar"><?= strtoupper(substr($adminUser['name'] ?? 'A', 0, 1)) ?></span>
            <?php endif; ?>
            <div class="adm-hide-collapsed min-w-0">
                <div class="fw-bold small text-truncate" style="max-width:165px;"><?= esc($adminUser['name'] ?? 'Administrator') ?></div>
                <div class="text-muted text-truncate" style="font-size:0.72rem;"><?= esc($adminUser['role_name'] ?? 'Super Admin') ?></div>
            </div>
        </div>

        <!-- Scrollable Menu Groups -->
        <nav class="admin-sidebar-scroll" aria-label="Menu Navigasi Admin">

            <!-- OVERVIEW (1) -->
            <div class="adm-group-label">Overview</div>
            <a href="<?= site_url('admin/dashboard') ?>" class="admin-nav-link <?= $am === 'dashboard' ? 'active' : '' ?>" title="Dashboard">
                <span class="d-flex align-items-center"><i class="bi bi-grid-1x2 adm-nav-icon"></i><span class="adm-hide-collapsed">Dashboard</span></span>
            </a>

            <!-- KATALOG & INVENTORI (2-8) -->
            <?php if (admin_can('catalog') || admin_can('inventory')): ?>
            <div class="adm-group-label">Katalog &amp; Inventori</div>
            <?php $catOpen = in_array($am, $catalogMenus, true); ?>
            <button class="adm-group-btn <?= $catOpen ? 'active-group' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grpCatalog" aria-expanded="<?= $catOpen ? 'true' : 'false' ?>" title="Katalog & Inventori">
                <span class="d-flex align-items-center">
                    <i class="bi bi-box-seam adm-nav-icon"></i>
                    <span class="adm-hide-collapsed">Katalog &amp; Stok</span>
                </span>
                <span class="d-flex align-items-center gap-1 adm-hide-collapsed">
                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis js-adm-low-stock <?= empty($lowStockCount) ? 'd-none' : '' ?>"><?= (int) ($lowStockCount ?? 0) ?></span>
                    <i class="bi bi-chevron-down adm-chevron"></i>
                </span>
            </button>
            <div class="collapse <?= $catOpen ? 'show' : '' ?>" id="grpCatalog">
                <div class="adm-submenu">
                    <?php if (admin_can('catalog')): ?>
                        <a href="<?= site_url('admin/products') ?>" class="admin-nav-link <?= $am === 'products' ? 'active' : '' ?>">Data Produk</a>
                        <a href="<?= site_url('admin/categories') ?>" class="admin-nav-link <?= $am === 'categories' ? 'active' : '' ?>">Kategori Produk</a>
                        <a href="<?= site_url('admin/brands') ?>" class="admin-nav-link <?= $am === 'brands' ? 'active' : '' ?>">Brand Kosmetik</a>
                        <a href="<?= site_url('admin/variants') ?>" class="admin-nav-link <?= $am === 'variants' ? 'active' : '' ?>">Varian Produk</a>
                    <?php endif; ?>
                    <?php if (admin_can('inventory')): ?>
                        <a href="<?= site_url('admin/stocks') ?>" class="admin-nav-link <?= $am === 'stocks' ? 'active' : '' ?>">
                            <span>Stok &amp; Inventori</span>
                            <?php if (! empty($lowStockCount)): ?><span class="badge rounded-pill bg-warning text-dark"><?= (int) $lowStockCount ?></span><?php endif; ?>
                        </a>
                        <a href="<?= site_url('admin/stocks/in') ?>" class="admin-nav-link <?= $am === 'stocks_in' ? 'active' : '' ?>">Stok Masuk</a>
                        <a href="<?= site_url('admin/stocks/out') ?>" class="admin-nav-link <?= $am === 'stocks_out' ? 'active' : '' ?>">Stok Keluar</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- TRANSAKSI (9-15) -->
            <?php if (admin_can('orders') || admin_can('payments') || admin_can('refunds')): ?>
            <div class="adm-group-label">Transaksi</div>
            <?php $ordOpen = in_array($am, $orderMenus, true); ?>
            <button class="adm-group-btn <?= $ordOpen ? 'active-group' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grpOrders" aria-expanded="<?= $ordOpen ? 'true' : 'false' ?>" title="Transaksi">
                <span class="d-flex align-items-center">
                    <i class="bi bi-bag-check adm-nav-icon"></i>
                    <span class="adm-hide-collapsed">Pesanan &amp; Bayar</span>
                </span>
                <span class="d-flex align-items-center gap-1 adm-hide-collapsed">
                    <span class="badge rounded-pill bg-danger js-adm-pending-orders <?= empty($pendingOrdersCount) ? 'd-none' : '' ?>"><?= (int) ($pendingOrdersCount ?? 0) ?></span>
                    <i class="bi bi-chevron-down adm-chevron"></i>
                </span>
            </button>
            <div class="collapse <?= $ordOpen ? 'show' : '' ?>" id="grpOrders">
                <div class="adm-submenu">
                    <?php if (admin_can('orders')): ?>
                        <a href="<?= site_url('admin/orders') ?>" class="admin-nav-link <?= $am === 'orders' ? 'active' : '' ?>">Semua Pesanan</a>
                        <a href="<?= site_url('admin/orders?preset=new') ?>" class="admin-nav-link <?= $am === 'orders_new' ? 'active' : '' ?>">
                            <span>Pesanan Baru</span>
                            <?php if (! empty($pendingOrdersCount)): ?><span class="badge rounded-pill bg-danger"><?= (int) $pendingOrdersCount ?></span><?php endif; ?>
                        </a>
                        <a href="<?= site_url('admin/orders?preset=processing') ?>" class="admin-nav-link <?= $am === 'orders_processing' ? 'active' : '' ?>">Pesanan Diproses</a>
                        <a href="<?= site_url('admin/shipping') ?>" class="admin-nav-link <?= $am === 'shipping' ? 'active' : '' ?>">Pengiriman</a>
                    <?php endif; ?>
                    <?php if (admin_can('payments')): ?>
                        <a href="<?= site_url('admin/payments') ?>" class="admin-nav-link <?= $am === 'payments' ? 'active' : '' ?>">Pembayaran</a>
                    <?php endif; ?>
                    <?php if (admin_can('orders')): ?>
                        <a href="<?= site_url('admin/orders/cod') ?>" class="admin-nav-link <?= $am === 'orders_cod' ? 'active' : '' ?>">Pesanan COD</a>
                    <?php endif; ?>
                    <?php if (admin_can('refunds')): ?>
                        <a href="<?= site_url('admin/refunds') ?>" class="admin-nav-link <?= $am === 'refunds' ? 'active' : '' ?>">
                            <span>Pengembalian &amp; Refund</span>
                            <?php if (! empty($pendingRefundCount)): ?><span class="badge rounded-pill bg-warning text-dark"><?= (int) $pendingRefundCount ?></span><?php endif; ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- PELANGGAN (16-18) -->
            <?php if (admin_can('customers')): ?>
            <div class="adm-group-label">Pelanggan</div>
            <?php $custOpen = in_array($am, $customerMenus, true); ?>
            <button class="adm-group-btn <?= $custOpen ? 'active-group' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grpCustomers" aria-expanded="<?= $custOpen ? 'true' : 'false' ?>" title="Pelanggan">
                <span class="d-flex align-items-center">
                    <i class="bi bi-people adm-nav-icon"></i>
                    <span class="adm-hide-collapsed">Pelanggan &amp; Ulasan</span>
                </span>
                <span class="d-flex align-items-center gap-1 adm-hide-collapsed">
                    <?php if (! empty($openInquiriesCount)): ?><span class="badge rounded-pill bg-info text-white"><?= (int) $openInquiriesCount ?></span><?php endif; ?>
                    <i class="bi bi-chevron-down adm-chevron"></i>
                </span>
            </button>
            <div class="collapse <?= $custOpen ? 'show' : '' ?>" id="grpCustomers">
                <div class="adm-submenu">
                    <a href="<?= site_url('admin/customers') ?>" class="admin-nav-link <?= $am === 'customers' ? 'active' : '' ?>">Data Pelanggan</a>
                    <a href="<?= site_url('admin/reviews') ?>" class="admin-nav-link <?= $am === 'reviews' ? 'active' : '' ?>">Ulasan Produk</a>
                    <a href="<?= site_url('admin/inquiries') ?>" class="admin-nav-link <?= $am === 'inquiries' ? 'active' : '' ?>">
                        <span>Pertanyaan Pelanggan</span>
                        <?php if (! empty($openInquiriesCount)): ?><span class="badge rounded-pill bg-info text-white"><?= (int) $openInquiriesCount ?></span><?php endif; ?>
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- PEMASARAN (19-22) -->
            <?php if (admin_can('marketing')): ?>
            <div class="adm-group-label">Pemasaran</div>
            <?php $mktOpen = in_array($am, $marketingMenus, true); ?>
            <button class="adm-group-btn <?= $mktOpen ? 'active-group' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grpMarketing" aria-expanded="<?= $mktOpen ? 'true' : 'false' ?>" title="Pemasaran">
                <span class="d-flex align-items-center">
                    <i class="bi bi-megaphone adm-nav-icon"></i>
                    <span class="adm-hide-collapsed">Promo &amp; Kampanye</span>
                </span>
                <i class="bi bi-chevron-down adm-chevron adm-hide-collapsed"></i>
            </button>
            <div class="collapse <?= $mktOpen ? 'show' : '' ?>" id="grpMarketing">
                <div class="adm-submenu">
                    <a href="<?= site_url('admin/promos') ?>" class="admin-nav-link <?= $am === 'promos' ? 'active' : '' ?>">Promo &amp; Diskon</a>
                    <a href="<?= site_url('admin/vouchers') ?>" class="admin-nav-link <?= $am === 'vouchers' ? 'active' : '' ?>">Voucher</a>
                    <a href="<?= site_url('admin/banners') ?>" class="admin-nav-link <?= $am === 'banners' ? 'active' : '' ?>">Banner Promosi</a>
                    <a href="<?= site_url('admin/newsletters') ?>" class="admin-nav-link <?= $am === 'newsletters' ? 'active' : '' ?>">Newsletter</a>
                </div>
            </div>
            <?php endif; ?>

            <!-- ANALITIK & LAPORAN (23-26) -->
            <?php if (admin_can('reports')): ?>
            <div class="adm-group-label">Analitik &amp; Laporan</div>
            <?php $repOpen = in_array($am, $reportMenus, true); ?>
            <button class="adm-group-btn <?= $repOpen ? 'active-group' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grpReports" aria-expanded="<?= $repOpen ? 'true' : 'false' ?>" title="Analitik & Laporan">
                <span class="d-flex align-items-center">
                    <i class="bi bi-bar-chart-line adm-nav-icon"></i>
                    <span class="adm-hide-collapsed">Pusat Laporan</span>
                </span>
                <i class="bi bi-chevron-down adm-chevron adm-hide-collapsed"></i>
            </button>
            <div class="collapse <?= $repOpen ? 'show' : '' ?>" id="grpReports">
                <div class="adm-submenu">
                    <a href="<?= site_url('admin/reports/sales') ?>" class="admin-nav-link <?= in_array($am, ['reports', 'reports_sales'], true) ? 'active' : '' ?>">Laporan Penjualan</a>
                    <a href="<?= site_url('admin/reports/products') ?>" class="admin-nav-link <?= $am === 'reports_products' ? 'active' : '' ?>">Laporan Produk</a>
                    <a href="<?= site_url('admin/reports/stocks') ?>" class="admin-nav-link <?= $am === 'reports_stocks' ? 'active' : '' ?>">Laporan Stok</a>
                    <a href="<?= site_url('admin/reports/customers') ?>" class="admin-nav-link <?= $am === 'reports_customers' ? 'active' : '' ?>">Laporan Pelanggan</a>
                </div>
            </div>
            <?php endif; ?>

            <!-- PENGATURAN (27-32) -->
            <?php if (admin_can('settings') || admin_can('admins') || admin_can('logs')): ?>
            <div class="adm-group-label">Pengaturan</div>
            <?php $setOpen = in_array($am, $settingMenus, true); ?>
            <button class="adm-group-btn <?= $setOpen ? 'active-group' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#grpSettings" aria-expanded="<?= $setOpen ? 'true' : 'false' ?>" title="Pengaturan">
                <span class="d-flex align-items-center">
                    <i class="bi bi-gear adm-nav-icon"></i>
                    <span class="adm-hide-collapsed">Sistem &amp; Akses</span>
                </span>
                <i class="bi bi-chevron-down adm-chevron adm-hide-collapsed"></i>
            </button>
            <div class="collapse <?= $setOpen ? 'show' : '' ?>" id="grpSettings">
                <div class="adm-submenu">
                    <?php if (admin_can('settings')): ?>
                        <a href="<?= site_url('admin/settings') ?>" class="admin-nav-link <?= $am === 'settings' ? 'active' : '' ?>">Pengaturan Toko</a>
                        <a href="<?= site_url('admin/settings/midtrans') ?>" class="admin-nav-link <?= $am === 'midtrans' ? 'active' : '' ?>">Pengaturan Pembayaran</a>
                        <a href="<?= site_url('admin/settings/shipping') ?>" class="admin-nav-link <?= $am === 'settings_shipping' ? 'active' : '' ?>">Pengaturan Pengiriman</a>
                    <?php endif; ?>
                    <?php if (admin_can('admins')): ?>
                        <a href="<?= site_url('admin/admins') ?>" class="admin-nav-link <?= $am === 'admins' ? 'active' : '' ?>">Manajemen Admin</a>
                        <a href="<?= site_url('admin/roles') ?>" class="admin-nav-link <?= $am === 'roles' ? 'active' : '' ?>">Hak Akses</a>
                    <?php endif; ?>
                    <?php if (admin_can('logs')): ?>
                        <a href="<?= site_url('admin/logs') ?>" class="admin-nav-link <?= $am === 'logs' ? 'active' : '' ?>">Log Aktivitas</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        </nav>
    </aside>

    <!-- =================================================================
         MAIN WORKSPACE & MODERN HEADER
         ================================================================= -->
    <div class="admin-main">
        <header class="admin-topbar">
            <!-- Left: Collapse Toggle & Breadcrumb -->
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button type="button" class="adm-icon-action" id="btnToggleSidebar" title="Collapse / Buka Navigasi">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>
                <div class="min-w-0">
                    <nav aria-label="breadcrumb" class="d-none d-md-block">
                        <ol class="breadcrumb mb-0" style="font-size:0.74rem;">
                            <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>" class="text-muted text-decoration-none">Admin Console</a></li>
                            <li class="breadcrumb-item text-muted"><?= esc($currentSection) ?></li>
                            <li class="breadcrumb-item active fw-semibold text-dark text-truncate"><?= esc($pageTitle ?? 'Dashboard') ?></li>
                        </ol>
                    </nav>
                    <div class="fw-bold text-truncate d-md-none"><?= esc($pageTitle ?? 'Dashboard') ?></div>
                </div>
            </div>

            <!-- Right: Global Search, Storefront Link, Fullscreen, Notification Center, Profile -->
            <div class="d-flex align-items-center gap-2">
                <!-- Global Search -->
                <div class="adm-global-search d-none d-sm-block">
                    <i class="bi bi-search search-ico"></i>
                    <input type="search" id="admGlobalSearchInput" placeholder="Cari produk, invoice, pelanggan..." autocomplete="off">
                    <div id="admGlobalSearchResults" class="adm-search-results"></div>
                </div>

                <a href="<?= site_url('/') ?>" target="_blank" class="adm-icon-action text-decoration-none" title="Lihat Storefront Toko">
                    <i class="bi bi-shop"></i>
                </a>

                <button type="button" class="adm-icon-action js-theme-toggle" title="Ganti Mode Gelap / Terang" aria-label="Ganti Mode Gelap / Terang">
                    <i class="bi bi-moon-stars"></i>
                </button>

                <button type="button" class="adm-icon-action d-none d-md-inline-flex" id="btnFullscreen" title="Layar Penuh">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>

                <!-- Notification Center Dropdown -->
                <div class="dropdown">
                    <button type="button" class="adm-icon-action" data-bs-toggle="dropdown" aria-expanded="false" title="Pusat Notifikasi">
                        <i class="bi bi-bell"></i>
                        <span class="adm-notif-dot js-adm-notif-total <?= empty($notifBadgeTotal) ? 'd-none' : '' ?>">
                            <?= (int) ($notifBadgeTotal ?? 0) ?>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-0 overflow-hidden mt-2" style="width: 350px; max-width: 92vw;">
                        <div class="px-3 py-2.5 py-2 border-bottom d-flex justify-content-between align-items-center bg-light">
                            <span class="fw-bold small">Pusat Notifikasi Aktual</span>
                            <a href="<?= site_url('admin/orders?preset=new') ?>" class="small text-decoration-none" style="font-size:0.75rem;">Pesanan Baru</a>
                        </div>
                        <div id="admNotificationList" style="max-height: 340px; overflow-y: auto;">
                            <?php if (empty($notifications)): ?>
                                <div class="p-4 text-center text-muted small">Belum ada notifikasi baru.</div>
                            <?php else: ?>
                                <?php foreach ($notifications as $n): ?>
                                    <a href="<?= esc($n['url']) ?>" class="d-flex align-items-start gap-2 px-3 py-2 border-bottom text-decoration-none">
                                        <span class="kpi-icon <?= esc($n['tone']) ?>" style="width:34px;height:34px;font-size:0.95rem;">
                                            <i class="bi <?= esc($n['icon']) ?>"></i>
                                        </span>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="small fw-semibold text-dark"><?= esc($n['title']) ?></div>
                                            <div class="text-muted" style="font-size:0.75rem;"><?= esc($n['subtitle']) ?></div>
                                            <div class="text-muted" style="font-size:0.68rem;"><?= esc($n['time']) ?></div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="p-2 text-center bg-light border-top">
                            <a href="<?= site_url('admin/logs') ?>" class="small fw-semibold text-decoration-none">Lihat Seluruh Log Aktivitas &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Admin Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-sm border rounded-pill px-2.5 px-2 py-1 bg-white d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <?php if (! empty($adminUser['avatar'])): ?>
                            <img src="<?= product_image_url($adminUser['avatar']) ?>" alt="Avatar" class="adm-avatar" style="width:28px;height:28px;">
                        <?php else: ?>
                            <span class="adm-avatar" style="width:28px;height:28px;font-size:0.75rem;"><?= strtoupper(substr($adminUser['name'] ?? 'A', 0, 1)) ?></span>
                        <?php endif; ?>
                        <div class="d-none d-lg-block text-start lh-sm">
                            <div class="fw-semibold text-dark text-truncate" style="font-size:0.78rem; max-width:115px;"><?= esc($adminUser['name'] ?? 'Admin') ?></div>
                            <div class="text-muted" style="font-size:0.66rem;"><?= esc($adminUser['role_name'] ?? 'Admin') ?></div>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 p-2 mt-2" style="min-width: 215px;">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold small"><?= esc($adminUser['name'] ?? '') ?></div>
                            <div class="text-muted" style="font-size:0.73rem;"><?= esc($adminUser['email'] ?? '') ?></div>
                            <span class="badge rounded-pill mt-1" style="background:var(--adm-soft-pink);color:var(--adm-dark-rose);"><?= esc($adminUser['role_name'] ?? '') ?></span>
                        </li>
                        <?php if (admin_can('settings')): ?>
                            <li><a class="dropdown-item rounded-3 py-1.5 small" href="<?= site_url('admin/settings') ?>"><i class="bi bi-sliders me-2 text-muted"></i>Pengaturan Toko</a></li>
                        <?php endif; ?>
                        <?php if (admin_can('logs')): ?>
                            <li><a class="dropdown-item rounded-3 py-1.5 small" href="<?= site_url('admin/logs') ?>"><i class="bi bi-clock-history me-2 text-muted"></i>Log Aktivitas</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item rounded-3 py-1.5 small" href="<?= site_url('/') ?>" target="_blank"><i class="bi bi-box-arrow-up-right me-2 text-muted"></i>Buka Halaman Toko</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="<?= site_url('logout') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item rounded-3 py-1.5 small text-danger fw-semibold">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($msg = session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm small"><i class="bi bi-check-circle-fill me-2"></i><?= esc($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($msg = session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm small"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($msg = session()->getFlashdata('warning')): ?>
                <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm small"><i class="bi bi-info-circle-fill me-2"></i><?= esc($msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($errs = session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm small">
                    <ul class="mb-0"><?php foreach ((array) $errs as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<!-- Reusable Confirmation Modal -->
<div class="modal fade" id="admConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-body p-4 text-center">
                <div class="kpi-icon kpi-icon-red mx-auto mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                <h6 class="fw-bold mb-2">Konfirmasi Tindakan</h6>
                <p class="small text-muted mb-4" id="admConfirmMessage">Apakah Anda yakin ingin melanjutkan?</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-4" id="admConfirmOkBtn">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/admin-console.js?v=2.1') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
