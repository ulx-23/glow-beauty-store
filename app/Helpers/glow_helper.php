<?php

use App\Models\SettingModel;

if (! function_exists('format_rupiah')) {
    function format_rupiah($amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('glow_setting')) {
    function glow_setting(string $key, $default = '')
    {
        static $cache = null;

        if ($cache === null) {
            try {
                $model = new SettingModel();
                $cache = $model->getAllAssoc();
            } catch (\Throwable $e) {
                $cache = [];
            }
        }

        return $cache[$key] ?? $default;
    }
}

if (! function_exists('product_image_url')) {
    function product_image_url(?string $path): string
    {
        if (empty($path)) {
            return base_url('assets/images/products/prod-serum.jpg');
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return base_url(ltrim($path, '/'));
    }
}

if (! function_exists('order_status_label')) {
    function order_status_label(string $status): string
    {
        $map = [
            'pending_confirmation' => 'Menunggu Konfirmasi',
            'pending_payment'      => 'Menunggu Pembayaran',
            'payment_success'      => 'Pembayaran Berhasil',
            'processing'           => 'Pesanan Diproses',
            'packed'               => 'Dikemas',
            'shipped'              => 'Dikirim',
            'completed'            => 'Selesai',
            'cancelled'            => 'Dibatalkan',
        ];
        return $map[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}

if (! function_exists('order_status_badge')) {
    function order_status_badge(string $status): string
    {
        $map = [
            'pending_confirmation' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'pending_payment'      => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'payment_success'      => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'processing'           => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            'packed'               => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            'shipped'              => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'completed'            => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            'cancelled'            => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        ];
        return $map[$status] ?? 'bg-light text-dark';
    }
}

if (! function_exists('payment_status_label')) {
    function payment_status_label(string $status): string
    {
        $map = [
            'unpaid'         => 'Belum Dibayar',
            'pending'        => 'Menunggu Pembayaran',
            'paid'           => 'Lunas / Dibayar',
            'failed'         => 'Gagal / Ditolak',
            'expired'        => 'Kedaluwarsa',
            'cancelled'      => 'Dibatalkan',
            'refunded'       => 'Dana Dikembalikan',
            'partial_refund' => 'Pengembalian Sebagian',
        ];
        return $map[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}

if (! function_exists('payment_status_badge')) {
    function payment_status_badge(string $status): string
    {
        $map = [
            'unpaid'         => 'bg-secondary-subtle text-secondary-emphasis',
            'pending'        => 'bg-warning-subtle text-warning-emphasis',
            'paid'           => 'bg-success-subtle text-success-emphasis',
            'failed'         => 'bg-danger-subtle text-danger-emphasis',
            'expired'        => 'bg-dark-subtle text-dark-emphasis',
            'cancelled'      => 'bg-danger-subtle text-danger-emphasis',
            'refunded'       => 'bg-info-subtle text-info-emphasis',
            'partial_refund' => 'bg-info-subtle text-info-emphasis',
        ];
        return $map[$status] ?? 'bg-light text-dark';
    }
}

if (! function_exists('render_stars')) {
    function render_stars(float $rating): string
    {
        $html = '<span class="glow-stars" aria-label="Rating ' . number_format($rating, 1) . ' dari 5">';
        for ($i = 1; $i <= 5; $i++) {
            if ($rating >= $i) {
                $html .= '<i class="bi bi-star-fill text-gold"></i>';
            } elseif ($rating >= ($i - 0.5)) {
                $html .= '<i class="bi bi-star-half text-gold"></i>';
            } else {
                $html .= '<i class="bi bi-star text-muted opacity-50"></i>';
            }
        }
        $html .= '</span>';
        return $html;
    }
}

if (! function_exists('discount_percent')) {
    function discount_percent(float $normal, ?float $discount): int
    {
        if ($discount === null || $discount <= 0 || $normal <= 0 || $discount >= $normal) {
            return 0;
        }
        return (int) round((($normal - $discount) / $normal) * 100);
    }
}

if (! function_exists('effective_price')) {
    function effective_price(float $normal, ?float $discount): float
    {
        if ($discount !== null && $discount > 0 && $discount < $normal) {
            return $discount;
        }
        return $normal;
    }
}

if (! function_exists('current_user')) {
    function current_user(): ?array
    {
        $user = session()->get('auth_user');
        return is_array($user) ? $user : null;
    }
}

if (! function_exists('is_admin_user')) {
    function is_admin_user(): bool
    {
        $user = current_user();
        return $user !== null && \App\Libraries\RbacService::isStaffRole($user['role_slug'] ?? null);
    }
}

if (! function_exists('admin_can')) {
    function admin_can(string $module): bool
    {
        return \App\Libraries\RbacService::can(current_user(), $module);
    }
}

if (! function_exists('mask_secret')) {
    function mask_secret(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $len = strlen($value);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }
        return substr($value, 0, 6) . str_repeat('•', min(16, $len - 10)) . substr($value, -4);
    }
}
