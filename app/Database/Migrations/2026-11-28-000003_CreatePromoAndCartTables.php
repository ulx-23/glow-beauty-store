<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePromoAndCartTables extends Migration
{
    public function up()
    {
        // 9. vouchers
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 140],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'discount_type'  => ['type' => 'ENUM', 'constraint' => ['percentage', 'fixed'], 'default' => 'percentage'],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'min_purchase'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'max_discount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'scope_type'     => ['type' => 'ENUM', 'constraint' => ['all', 'category', 'product'], 'default' => 'all'],
            'category_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'product_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'usage_limit'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'per_user_limit' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'used_count'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'start_date'     => ['type' => 'DATETIME'],
            'end_date'       => ['type' => 'DATETIME'],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['is_active', 'start_date', 'end_date']);
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('vouchers', true, ['ENGINE' => 'InnoDB']);

        // 10. coupons (public promotional campaigns / flash promo coupons)
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'               => ['type' => 'VARCHAR', 'constraint' => 50],
            'title'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'        => ['type' => 'TEXT', 'null' => true],
            'discount_type'      => ['type' => 'ENUM', 'constraint' => ['percentage', 'fixed'], 'default' => 'percentage'],
            'discount_value'     => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'min_purchase'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'max_discount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'target_category_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'target_product_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'quota'              => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'used_count'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'valid_from'         => ['type' => 'DATETIME'],
            'valid_until'        => ['type' => 'DATETIME'],
            'is_public'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['is_active', 'valid_from', 'valid_until']);
        $this->forge->addForeignKey('target_category_id', 'categories', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('target_product_id', 'products', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('coupons', true, ['ENGINE' => 'InnoDB']);

        // 11. carts
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'session_id' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'voucher_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'coupon_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('session_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('voucher_id', 'vouchers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('coupon_id', 'coupons', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('carts', true, ['ENGINE' => 'InnoDB']);

        // 12. cart_items
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cart_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'quantity'    => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'is_selected' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('cart_id');
        $this->forge->addKey(['cart_id', 'product_id', 'variant_id']);
        $this->forge->addForeignKey('cart_id', 'carts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('cart_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('cart_items', true);
        $this->forge->dropTable('carts', true);
        $this->forge->dropTable('coupons', true);
        $this->forge->dropTable('vouchers', true);
    }
}
