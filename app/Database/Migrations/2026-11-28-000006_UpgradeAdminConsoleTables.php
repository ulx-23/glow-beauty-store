<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpgradeAdminConsoleTables extends Migration
{
    public function up()
    {
        // 1. Add permissions column to roles if not exists
        if (! $this->db->fieldExists('permissions', 'roles')) {
            $this->forge->addColumn('roles', [
                'permissions' => [
                    'type'  => 'LONGTEXT',
                    'null'  => true,
                    'after' => 'description',
                ],
            ]);
        }

        // 2. Add barcode & is_new columns to products if not exists
        if (! $this->db->fieldExists('barcode', 'products')) {
            $this->forge->addColumn('products', [
                'barcode' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                    'null'       => true,
                    'after'      => 'sku',
                ],
            ]);
        }
        if (! $this->db->fieldExists('is_new', 'products')) {
            $this->forge->addColumn('products', [
                'is_new' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'after'      => 'is_recommended',
                ],
            ]);
        }

        // 3. Create stock_movements table (Inventory Ledger: In, Out, Adjustment)
        if (! $this->db->tableExists('stock_movements')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'product_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'variant_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'movement_type'  => ['type' => 'ENUM', 'constraint' => ['in', 'out', 'adjustment'], 'default' => 'in'],
                'quantity'       => ['type' => 'INT', 'constraint' => 11],
                'stock_before'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'stock_after'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'reference_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'manual'],
                'reference_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reason'         => ['type' => 'VARCHAR', 'constraint' => 190],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('product_id');
            $this->forge->addKey('movement_type');
            $this->forge->addKey('created_at');
            $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('stock_movements', true, ['ENGINE' => 'InnoDB']);
        }

        // 4. Create order_refunds table (Returns & Refunds Management)
        if (! $this->db->tableExists('order_refunds')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'refund_code'    => ['type' => 'VARCHAR', 'constraint' => 50],
                'order_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'refund_type'    => ['type' => 'ENUM', 'constraint' => ['full', 'partial'], 'default' => 'full'],
                'reason'         => ['type' => 'VARCHAR', 'constraint' => 220],
                'customer_notes' => ['type' => 'TEXT', 'null' => true],
                'admin_notes'    => ['type' => 'TEXT', 'null' => true],
                'status'         => ['type' => 'ENUM', 'constraint' => ['requested', 'approved', 'rejected', 'completed'], 'default' => 'requested'],
                'restock_items'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'restocked'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'processed_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'processed_at'   => ['type' => 'DATETIME', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('refund_code');
            $this->forge->addKey('order_id');
            $this->forge->addKey('status');
            $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('order_refunds', true, ['ENGINE' => 'InnoDB']);
        }

        // 5. Create customer_inquiries table (Customer Questions / Beauty Consultation)
        if (! $this->db->tableExists('customer_inquiries')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
                'subject'    => ['type' => 'VARCHAR', 'constraint' => 180],
                'question'   => ['type' => 'TEXT'],
                'reply'      => ['type' => 'TEXT', 'null' => true],
                'status'     => ['type' => 'ENUM', 'constraint' => ['open', 'replied', 'closed'], 'default' => 'open'],
                'replied_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'replied_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('status');
            $this->forge->addKey('product_id');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('product_id', 'products', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('customer_inquiries', true, ['ENGINE' => 'InnoDB']);
        }
    }

    public function down()
    {
        $this->forge->dropTable('customer_inquiries', true);
        $this->forge->dropTable('order_refunds', true);
        $this->forge->dropTable('stock_movements', true);
    }
}
