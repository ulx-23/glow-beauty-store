<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

// =========================================================================
// PUBLIC STOREFRONT ROUTES
// =========================================================================
$routes->get('/', 'HomeController::index');
$routes->get('categories', 'HomeController::categories');
$routes->get('promo', 'HomeController::promo');
$routes->post('newsletter/subscribe', 'HomeController::subscribeNewsletter', ['filter' => 'throttle:10,60']);

// Catalog & Product Detail
$routes->get('products', 'ProductController::index');
$routes->get('product/(:segment)', 'ProductController::show/$1');
$routes->get('api/products/search', 'ProductController::quickSearch', ['filter' => 'throttle:60,60']);

// Shopping Cart (Guest + Authenticated)
$routes->get('cart', 'CartController::index');
$routes->post('cart/add', 'CartController::add', ['filter' => 'throttle:40,60']);
$routes->post('cart/update', 'CartController::update', ['filter' => 'throttle:60,60']);
$routes->post('cart/toggle', 'CartController::toggle', ['filter' => 'throttle:60,60']);
$routes->post('cart/remove', 'CartController::remove', ['filter' => 'throttle:40,60']);
$routes->post('cart/apply-promo', 'CartController::applyPromo', ['filter' => 'throttle:15,60']);
$routes->get('cart/summary', 'CartController::summary');

// Midtrans Server-to-Server Webhook (CSRF excluded in Filters.php; verified via SHA-512 signature)
$routes->post('webhook/midtrans', 'CheckoutController::midtransWebhook', ['filter' => 'throttle:120,60']);
$routes->post('api/midtrans/notification', 'CheckoutController::midtransWebhook', ['filter' => 'throttle:120,60']);

// =========================================================================
// AUTHENTICATION ROUTES
// =========================================================================
$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes) {
    $routes->get('login', 'AuthController::loginForm');
    $routes->post('login', 'AuthController::attemptLogin', ['filter' => 'throttle:10,60']);
    $routes->get('register', 'AuthController::registerForm');
    $routes->post('register', 'AuthController::attemptRegister', ['filter' => 'throttle:8,60']);
    $routes->get('forgot-password', 'AuthController::forgotPasswordForm');
    $routes->post('forgot-password', 'AuthController::sendResetLink', ['filter' => 'throttle:5,60']);
    $routes->get('reset-password/(:segment)', 'AuthController::resetPasswordForm/$1');
    $routes->post('reset-password', 'AuthController::processResetPassword', ['filter' => 'throttle:5,60']);
    $routes->get('admin/login', 'AuthController::adminLoginForm');
    $routes->post('admin/login', 'AuthController::attemptAdminLogin', ['filter' => 'throttle:8,60']);
});

$routes->get('verify-pending', 'AuthController::verifyPending');
$routes->post('resend-verification', 'AuthController::resendVerification', ['filter' => 'throttle:5,60']);
$routes->get('verify-email/(:segment)', 'AuthController::verifyEmail/$1');
$routes->get('logout', 'AuthController::logout');
$routes->post('logout', 'AuthController::logout');

// =========================================================================
// AUTHENTICATED CUSTOMER ROUTES (Checkout & Account)
// =========================================================================
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    // Checkout & Payment
    $routes->get('checkout', 'CheckoutController::index');
    $routes->post('checkout/shipping-rate', 'CheckoutController::shippingRate');
    $routes->post('checkout/place-order', 'CheckoutController::placeOrder', ['filter' => 'throttle:10,60']);
    $routes->get('checkout/success/(:segment)', 'CheckoutController::success/$1');
    $routes->post('payment/midtrans/snap/(:segment)', 'CheckoutController::requestSnapToken/$1', ['filter' => 'throttle:15,60']);
    $routes->post('payment/midtrans/check/(:segment)', 'CheckoutController::checkMidtransStatus/$1', ['filter' => 'throttle:20,60']);

    // Customer Account Area
    $routes->get('account', 'AccountController::profile');
    $routes->get('account/profile', 'AccountController::profile');
    $routes->post('account/profile', 'AccountController::updateProfile');
    $routes->post('account/password', 'AccountController::updatePassword', ['filter' => 'throttle:8,60']);

    $routes->get('account/addresses', 'AccountController::addresses');
    $routes->post('account/addresses/save', 'AccountController::saveAddress');
    $routes->post('account/addresses/(:num)/delete', 'AccountController::deleteAddress/$1');

    $routes->get('account/orders', 'AccountController::orders');
    $routes->get('account/orders/(:segment)', 'AccountController::orderDetail/$1');
    $routes->get('account/orders/(:segment)/invoice', 'AccountController::invoice/$1');
    $routes->post('account/orders/(:segment)/cancel', 'AccountController::cancelOrder/$1');

    $routes->post('account/reviews/store', 'AccountController::submitReview', ['filter' => 'throttle:10,60']);
    $routes->get('account/notifications', 'AccountController::notifications');
});

// =========================================================================
// ADMIN CONSOLE ROUTES (32 Menus + Live APIs + Granular RBAC)
// =========================================================================
$routes->group('admin', ['filter' => 'admin', 'namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes) {
    // 1. Overview & Live Header APIs
    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('api/notifications', 'DashboardController::apiNotifications');
    $routes->get('api/search', 'DashboardController::apiGlobalSearch');

    // 2–5. Katalog (Produk, Kategori, Brand, Varian)
    $routes->group('', ['filter' => 'admin:catalog'], static function (RouteCollection $routes) {
        $routes->get('products', 'ProductController::index');
        $routes->get('products/create', 'ProductController::create');
        $routes->post('products/store', 'ProductController::store');
        $routes->get('products/export', 'ProductController::exportExcel');
        $routes->get('products/import-template', 'ProductController::downloadImportTemplate');
        $routes->post('products/import', 'ProductController::importExcel');
        $routes->post('products/bulk', 'ProductController::bulkAction');
        $routes->get('products/(:num)', 'ProductController::show/$1');
        $routes->get('products/(:num)/edit', 'ProductController::edit/$1');
        $routes->post('products/(:num)/update', 'ProductController::update/$1');
        $routes->post('products/(:num)/delete', 'ProductController::delete/$1');
        $routes->post('products/images/(:num)/delete', 'ProductController::deleteImage/$1');
        $routes->post('products/images/(:num)/primary', 'ProductController::setPrimaryImage/$1');

        $routes->get('categories', 'CategoryController::index');
        $routes->post('categories/store', 'CategoryController::store');
        $routes->post('categories/(:num)/update', 'CategoryController::update/$1');
        $routes->post('categories/(:num)/delete', 'CategoryController::delete/$1');

        $routes->get('brands', 'BrandController::index');
        $routes->post('brands/store', 'BrandController::store');
        $routes->post('brands/(:num)/update', 'BrandController::update/$1');
        $routes->post('brands/(:num)/delete', 'BrandController::delete/$1');

        $routes->get('variants', 'ProductController::variants');
        $routes->post('variants/save', 'ProductController::saveVariant');
        $routes->post('variants/(:num)/delete', 'ProductController::deleteVariant/$1');
    });

    // 6–8. Inventori & Pergerakan Stok
    $routes->group('', ['filter' => 'admin:inventory'], static function (RouteCollection $routes) {
        $routes->get('stocks', 'ProductController::stocks');
        $routes->get('stocks/in', 'ProductController::stocksIn');
        $routes->get('stocks/out', 'ProductController::stocksOut');
        $routes->post('stocks/movement', 'ProductController::recordStockMovement');
        $routes->post('stocks/(:num)/update', 'ProductController::updateStock/$1');
    });

    // 9–12 & 14. Pesanan, Pengiriman, COD
    $routes->group('', ['filter' => 'admin:orders'], static function (RouteCollection $routes) {
        $routes->get('orders', 'OrderController::index');
        $routes->get('orders/export', 'OrderController::exportExcel');
        $routes->get('orders/cod', 'OrderController::codOrders');
        $routes->get('orders/(:num)', 'OrderController::show/$1');
        $routes->get('orders/(:num)/invoice', 'OrderController::invoice/$1');
        $routes->post('orders/(:num)/confirm-cod', 'OrderController::confirmCodOrder/$1');
        $routes->post('orders/(:num)/confirm-cod-paid', 'OrderController::confirmCodPaid/$1');
        $routes->post('orders/(:num)/update-status', 'OrderController::updateStatus/$1');
        $routes->post('orders/(:num)/sync-midtrans', 'OrderController::syncMidtrans/$1');

        $routes->get('shipping', 'OrderController::shipping');
        $routes->post('shipping/(:num)/update', 'OrderController::updateShipping/$1');
    });

    // 13. Pembayaran
    $routes->get('payments', 'OrderController::payments', ['filter' => 'admin:payments']);

    // 15. Pengembalian & Refund
    $routes->group('refunds', ['filter' => 'admin:refunds'], static function (RouteCollection $routes) {
        $routes->get('/', 'OrderController::refunds');
        $routes->post('store', 'OrderController::storeRefund');
        $routes->post('(:num)/process', 'OrderController::processRefund/$1');
    });

    // 16–18. Pelanggan, Ulasan & Pertanyaan
    $routes->group('', ['filter' => 'admin:customers'], static function (RouteCollection $routes) {
        $routes->get('customers', 'CustomerController::index');
        $routes->get('customers/export', 'CustomerController::exportExcel');
        $routes->get('customers/(:num)', 'CustomerController::show/$1');
        $routes->post('customers/(:num)/toggle', 'CustomerController::toggleActive/$1');

        $routes->get('reviews', 'ReviewController::index');
        $routes->post('reviews/(:num)/moderate', 'ReviewController::moderate/$1');
        $routes->post('reviews/(:num)/delete', 'ReviewController::delete/$1');

        $routes->get('inquiries', 'CustomerController::inquiries');
        $routes->post('inquiries/(:num)/reply', 'CustomerController::replyInquiry/$1');
    });

    // 19–22. Pemasaran (Promo, Voucher, Banner, Newsletter)
    $routes->group('', ['filter' => 'admin:marketing'], static function (RouteCollection $routes) {
        $routes->get('promos', 'PromoController::index');
        $routes->post('promos/category-discount', 'PromoController::applyCategoryDiscount');
        $routes->post('promos/product-flags/(:num)', 'PromoController::updateProductFlags/$1');
        $routes->post('promos/vouchers/store', 'PromoController::storeVoucher');
        $routes->post('promos/vouchers/(:num)/toggle', 'PromoController::toggleVoucher/$1');
        $routes->post('promos/vouchers/(:num)/delete', 'PromoController::deleteVoucher/$1');
        $routes->post('promos/coupons/store', 'PromoController::storeCoupon');
        $routes->post('promos/coupons/(:num)/delete', 'PromoController::deleteCoupon/$1');

        $routes->get('vouchers', 'PromoController::vouchers');

        $routes->get('banners', 'PromoController::banners');
        $routes->post('banners/store', 'PromoController::storeBanner');
        $routes->post('banners/(:num)/toggle', 'PromoController::toggleBanner/$1');
        $routes->post('banners/(:num)/delete', 'PromoController::deleteBanner/$1');

        $routes->get('newsletters', 'PromoController::newsletters');
        $routes->get('newsletters/export', 'PromoController::exportNewsletters');
        $routes->post('newsletters/broadcast', 'PromoController::broadcastNewsletter');
    });

    // 23–26. Analitik & Laporan
    $routes->group('reports', ['filter' => 'admin:reports'], static function (RouteCollection $routes) {
        $routes->get('/', 'ReportController::sales');
        $routes->get('sales', 'ReportController::sales');
        $routes->get('export-csv', 'ReportController::exportCsv');
        $routes->get('products', 'ReportController::products');
        $routes->get('stocks', 'ReportController::stocks');
        $routes->get('customers', 'ReportController::customers');
    });

    // 27–29. Pengaturan Toko, Pembayaran, Pengiriman
    $routes->group('settings', ['filter' => 'admin:settings'], static function (RouteCollection $routes) {
        $routes->get('/', 'SettingController::website');
        $routes->post('update', 'SettingController::updateWebsite');
        $routes->post('banners/store', 'SettingController::storeBanner');
        $routes->post('banners/(:num)/delete', 'SettingController::deleteBanner/$1');

        $routes->get('midtrans', 'SettingController::midtrans');
        $routes->get('payment', 'SettingController::midtrans');
        $routes->post('midtrans/update', 'SettingController::updateMidtrans');

        $routes->get('shipping', 'SettingController::shipping');
        $routes->post('shipping/update', 'SettingController::updateShippingSettings');
    });

    // 30–31. Manajemen Admin & Hak Akses RBAC
    $routes->group('', ['filter' => 'admin:admins'], static function (RouteCollection $routes) {
        $routes->get('admins', 'AdminUserController::index');
        $routes->post('admins/store', 'AdminUserController::store', ['filter' => 'superadmin']);
        $routes->post('admins/(:num)/role', 'AdminUserController::updateRole/$1', ['filter' => 'superadmin']);
        $routes->post('admins/(:num)/toggle', 'AdminUserController::toggleActive/$1', ['filter' => 'superadmin']);

        $routes->get('roles', 'AdminUserController::roles');
        $routes->post('roles/update', 'AdminUserController::updatePermissions', ['filter' => 'superadmin']);
    });

    // 32. Log Aktivitas
    $routes->get('logs', 'AdminUserController::logs', ['filter' => 'admin:logs']);
});
