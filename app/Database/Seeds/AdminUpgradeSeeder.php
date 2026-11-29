<?php

namespace App\Database\Seeds;

use App\Libraries\RbacService;
use CodeIgniter\Database\Seeder;

class AdminUpgradeSeeder extends Seeder
{
    public function run()
    {
        $now      = date('Y-m-d H:i:s');
        $defaults = RbacService::defaultRolePermissions();

        // 1. Ensure all 5 Admin/Staff roles + Customer exist with permissions JSON
        $rolesToEnsure = [
            ['name' => 'Super Admin',    'slug' => 'superadmin',     'description' => 'Akses penuh seluruh sistem, pengaturan, dan manajemen hak akses'],
            ['name' => 'Admin',          'slug' => 'admin',          'description' => 'Mengelola operasional toko, produk, pesanan, pelanggan, dan laporan'],
            ['name' => 'Staff Produk',   'slug' => 'staff_produk',   'description' => 'Mengelola katalog produk, varian, kategori, brand, dan stok inventori'],
            ['name' => 'Staff Pesanan',  'slug' => 'staff_pesanan',  'description' => 'Mengelola pesanan masuk, pengiriman, COD, pengembalian, dan layanan pelanggan'],
            ['name' => 'Staff Keuangan', 'slug' => 'staff_keuangan', 'description' => 'Memantau pembayaran Midtrans/COD, refund, serta laporan penjualan & keuangan'],
        ];

        foreach ($rolesToEnsure as $r) {
            $existing = $this->db->table('roles')->where('slug', $r['slug'])->get()->getRowArray();
            $permJson = json_encode($defaults[$r['slug']] ?? []);
            if ($existing) {
                if (empty($existing['permissions'])) {
                    $this->db->table('roles')->where('id', $existing['id'])->update([
                        'permissions' => $permJson,
                        'updated_at'  => $now,
                    ]);
                }
            } else {
                $this->db->table('roles')->insert([
                    'name'        => $r['name'],
                    'slug'        => $r['slug'],
                    'description' => $r['description'],
                    'permissions' => $permJson,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }

        // Seed sample staff accounts if not yet present so every RBAC role can be tested immediately
        $roleMap = [];
        foreach ($this->db->table('roles')->get()->getResultArray() as $row) {
            $roleMap[$row['slug']] = (int) $row['id'];
        }

        $staffUsers = [
            [
                'role_id'           => $roleMap['staff_produk'],
                'name'              => 'Rania Kusuma (Staff Produk)',
                'email'             => 'produk@glowbeautystore.id',
                'phone'             => '081234567892',
                'password_hash'     => password_hash('AdminGlow123!', PASSWORD_BCRYPT),
                'email_verified_at' => $now,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'role_id'           => $roleMap['staff_pesanan'],
                'name'              => 'Bella Pratama (Staff Pesanan)',
                'email'             => 'pesanan@glowbeautystore.id',
                'phone'             => '081234567893',
                'password_hash'     => password_hash('AdminGlow123!', PASSWORD_BCRYPT),
                'email_verified_at' => $now,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
            [
                'role_id'           => $roleMap['staff_keuangan'],
                'name'              => 'Tiara Halim (Staff Keuangan)',
                'email'             => 'keuangan@glowbeautystore.id',
                'phone'             => '081234567894',
                'password_hash'     => password_hash('AdminGlow123!', PASSWORD_BCRYPT),
                'email_verified_at' => $now,
                'is_active'         => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ],
        ];
        foreach ($staffUsers as $su) {
            if (! $this->db->table('users')->where('email', $su['email'])->countAllResults()) {
                $this->db->table('users')->insert($su);
            }
        }

        // 2. Populate barcodes on existing products if null & seed initial stock_movements ledger
        $products = $this->db->table('products')->get()->getResultArray();
        foreach ($products as $idx => $p) {
            if (empty($p['barcode'])) {
                $barcode = '8997026' . str_pad((string) $p['id'], 6, '0', STR_PAD_LEFT);
                $this->db->table('products')->where('id', $p['id'])->update(['barcode' => $barcode]);
            }
        }

        if ($this->db->table('stock_movements')->countAllResults() === 0) {
            foreach ($products as $p) {
                $currentStock = (int) $p['stock'];
                $this->db->table('stock_movements')->insert([
                    'product_id'     => (int) $p['id'],
                    'variant_id'     => null,
                    'movement_type'  => 'in',
                    'quantity'       => $currentStock + 5,
                    'stock_before'   => 0,
                    'stock_after'    => $currentStock + 5,
                    'reference_type' => 'restock',
                    'reference_id'   => null,
                    'reason'         => 'Stok Awal Gudang & Batch Distribusi Resmi BPOM',
                    'notes'          => 'Penerimaan batch awal produk original ' . $p['name'],
                    'created_by'     => 1,
                    'created_at'     => date('Y-m-d 09:00:00', strtotime('-25 days')),
                ]);
            }

            // Record actual order stock-out movements from existing valid orders
            $orderItems = $this->db->table('order_items oi')
                ->select('oi.*, o.invoice_number, o.created_at as order_date, o.order_status, p.stock as cur_stock')
                ->join('orders o', 'o.id = oi.order_id')
                ->join('products p', 'p.id = oi.product_id')
                ->where('o.order_status !=', 'cancelled')
                ->get()
                ->getResultArray();

            foreach ($orderItems as $oi) {
                $cur = (int) $oi['cur_stock'];
                $qty = (int) $oi['quantity'];
                $this->db->table('stock_movements')->insert([
                    'product_id'     => (int) $oi['product_id'],
                    'variant_id'     => $oi['variant_id'] ? (int) $oi['variant_id'] : null,
                    'movement_type'  => 'out',
                    'quantity'       => $qty,
                    'stock_before'   => $cur + $qty,
                    'stock_after'    => $cur,
                    'reference_type' => 'order',
                    'reference_id'   => (int) $oi['order_id'],
                    'reason'         => 'Penjualan Pesanan ' . $oi['invoice_number'],
                    'notes'          => 'Pemotongan stok otomatis sistem transaksi',
                    'created_by'     => null,
                    'created_at'     => $oi['order_date'],
                ]);
            }
        }

        // 3. Seed realistic Customer Inquiries (Pertanyaan Pelanggan) if empty
        if ($this->db->table('customer_inquiries')->countAllResults() === 0 && ! empty($products)) {
            $alya = $this->db->table('users')->where('email', 'alya@example.com')->get()->getRowArray();
            $salsa = $this->db->table('users')->where('email', 'salsa@example.com')->get()->getRowArray();
            $this->db->table('customer_inquiries')->insertBatch([
                [
                    'user_id'    => $alya['id'] ?? null,
                    'product_id' => (int) $products[0]['id'],
                    'name'       => 'Alya Rahmawati',
                    'email'      => 'alya@example.com',
                    'subject'    => 'Konsultasi Urutan Layering Serum & Retinol',
                    'question'   => 'Halo Kak, apakah Rose Glow Hydrating Peptide Serum aman digabungkan dengan pemakaian moisturizer ceramide pada malam hari untuk kulit kombinasi?',
                    'reply'      => 'Halo Kak Alya! Sangat aman dan justru sangat direkomendasikan. Kandungan Peptide & Hyaluronic Acid pada Rose Glow Serum bekerja sinergis dengan 5X Ceramide untuk mengunci hidrasi skin barrier sepanjang malam.',
                    'status'     => 'replied',
                    'replied_by' => 1,
                    'replied_at' => date('Y-m-d 11:20:00', strtotime('-2 days')),
                    'created_at' => date('Y-m-d 10:05:00', strtotime('-2 days')),
                    'updated_at' => date('Y-m-d 11:20:00', strtotime('-2 days')),
                ],
                [
                    'user_id'    => $salsa['id'] ?? null,
                    'product_id' => isset($products[6]) ? (int) $products[6]['id'] : (int) $products[0]['id'],
                    'name'       => 'Salsabila Kusuma',
                    'email'      => 'salsa@example.com',
                    'subject'    => 'Rekomendasi Shade Lipstick untuk Warm Undertone',
                    'question'   => 'Kak, untuk kulit medium warm undertone lebih cocok shade 01 Dusty Rose atau 02 Peony Nude ya untuk dipakai ke kantor sehari-hari?',
                    'reply'      => null,
                    'status'     => 'open',
                    'replied_by' => null,
                    'replied_at' => null,
                    'created_at' => date('Y-m-d 15:40:00', strtotime('-1 day')),
                    'updated_at' => date('Y-m-d 15:40:00', strtotime('-1 day')),
                ],
            ]);
        }

        // 4. Seed extended SEO, Tax, Logo & Notification settings if not exists
        $extraSettings = [
            ['general',      'store_logo',           '',                                                         'text',    'Path logo kustom toko'],
            ['general',      'store_favicon',        '',                                                         'text',    'Path favicon toko'],
            ['seo',          'seo_meta_title',       'GLOW BEAUTY STORE — Toko Kosmetik & Skincare Original BPOM','text',    'SEO Meta Title'],
            ['seo',          'seo_meta_description', 'Belanja skincare, serum, moisturizer, sunscreen, makeup, dan parfum 100% original BPOM dengan pembayaran Midtrans & COD.', 'textarea', 'SEO Meta Description'],
            ['seo',          'seo_meta_keywords',    'toko kosmetik, skincare bpom, serum wajah, glow beauty store, makeup original', 'text', 'SEO Keywords'],
            ['tax',          'tax_enabled',          '0',                                                        'boolean', 'Aktifkan pajak PPN pada pelaporan'],
            ['tax',          'tax_rate',             '11',                                                       'number',  'Persentase PPN (%)'],
            ['notification', 'notif_new_order',      '1',                                                        'boolean', 'Notifikasi pesanan baru di dashboard'],
            ['notification', 'notif_low_stock',      '1',                                                        'boolean', 'Notifikasi peringatan stok menipis'],
            ['shipping',     'active_couriers',      'JNE,SiCepat,J&T Express,AnterAja',                         'text',    'Daftar ekspedisi pengiriman aktif'],
        ];
        foreach ($extraSettings as $es) {
            if (! $this->db->table('settings')->where('setting_key', $es[1])->countAllResults()) {
                $this->db->table('settings')->insert([
                    'setting_group' => $es[0],
                    'setting_key'   => $es[1],
                    'setting_value' => $es[2],
                    'value_type'    => $es[3],
                    'description'   => $es[4],
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}
