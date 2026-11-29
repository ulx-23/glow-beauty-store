<?php

namespace App\Libraries;

class RbacService
{
    public const ADMIN_ROLES = [
        'superadmin',
        'admin',
        'staff_produk',
        'staff_pesanan',
        'staff_keuangan',
    ];

    public const MODULES = [
        'dashboard' => 'Dashboard Overview & Statistik',
        'catalog'   => 'Katalog (Produk, Kategori, Brand, Varian)',
        'inventory' => 'Inventori (Stok Masuk, Stok Keluar, Penyesuaian)',
        'orders'    => 'Manajemen Pesanan, COD & Pengiriman',
        'payments'  => 'Manajemen Pembayaran & Midtrans Log',
        'refunds'   => 'Pengembalian & Refund',
        'customers' => 'Data Pelanggan, Ulasan & Pertanyaan',
        'marketing' => 'Pemasaran (Promo, Voucher, Banner, Newsletter)',
        'reports'   => 'Analitik & Laporan (Penjualan, Produk, Stok, Pelanggan)',
        'settings'  => 'Pengaturan Toko, Pembayaran & Pengiriman',
        'admins'    => 'Manajemen Admin & Hak Akses RBAC',
        'logs'      => 'Audit Log Aktivitas Sistem',
    ];

    public static function defaultRolePermissions(): array
    {
        return [
            'superadmin'     => array_keys(self::MODULES),
            'admin'          => ['dashboard', 'catalog', 'inventory', 'orders', 'payments', 'refunds', 'customers', 'marketing', 'reports', 'settings', 'logs'],
            'staff_produk'   => ['dashboard', 'catalog', 'inventory', 'reports'],
            'staff_pesanan'  => ['dashboard', 'orders', 'refunds', 'customers'],
            'staff_keuangan' => ['dashboard', 'payments', 'refunds', 'reports'],
        ];
    }

    public static function isStaffRole(?string $roleSlug): bool
    {
        return in_array((string) $roleSlug, self::ADMIN_ROLES, true);
    }

    public static function getPermissionsForRole(string $roleSlug): array
    {
        if ($roleSlug === 'superadmin') {
            return array_keys(self::MODULES);
        }

        static $roleCache = null;
        if ($roleCache === null) {
            $roleCache = [];
            try {
                $db   = \Config\Database::connect();
                $rows = $db->table('roles')->get()->getResultArray();
                foreach ($rows as $r) {
                    $decoded = ! empty($r['permissions']) ? json_decode((string) $r['permissions'], true) : null;
                    $roleCache[$r['slug']] = is_array($decoded)
                        ? $decoded
                        : (self::defaultRolePermissions()[$r['slug']] ?? []);
                }
            } catch (\Throwable $e) {
                $roleCache = self::defaultRolePermissions();
            }
        }

        return $roleCache[$roleSlug] ?? (self::defaultRolePermissions()[$roleSlug] ?? []);
    }

    public static function can(?array $user, string $module): bool
    {
        if (! $user || empty($user['role_slug'])) {
            return false;
        }
        $slug = (string) $user['role_slug'];
        if (! self::isStaffRole($slug)) {
            return false;
        }
        if ($slug === 'superadmin') {
            return true;
        }
        $perms = self::getPermissionsForRole($slug);
        return in_array($module, $perms, true);
    }
}
